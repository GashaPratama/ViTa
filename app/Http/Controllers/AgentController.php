<?php

namespace App\Http\Controllers;

use App\Services\AiQuotaService;
use App\Services\ApprovalRecommendationGrouper;
use App\Services\VitaAgentException;
use App\Services\VitaAgentService;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response as ClientResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AgentController extends Controller
{
    public function speak(Request $request): StreamedResponse|JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:600'],
        ]);
        $text = $this->normalizeTextForIndonesianTts($validated['text']);
        if ($text === '') {
            throw ValidationException::withMessages(['text' => 'Teks suara tidak boleh kosong.']);
        }

        $audio = $this->requestSpeech($text, 20, true);
        if ($audio === null) {
            return response()->json(['message' => 'Layanan suara belum tersedia.'], 502);
        }

        $stream = $audio->toPsrResponse()->getBody();
        try {
            $firstChunk = $stream->read(8192);
        } catch (RuntimeException) {
            $stream->close();
            Log::warning('Audio OpenAI tidak dapat dibaca.');

            return response()->json(['message' => 'Layanan suara belum tersedia.'], 502);
        }
        if ($firstChunk === '') {
            $stream->close();
            Log::warning('Audio OpenAI kosong.');

            return response()->json(['message' => 'Layanan suara belum tersedia.'], 502);
        }

        return response()->stream(function () use ($stream, $firstChunk): void {
            try {
                echo $firstChunk;
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
                while (! $stream->eof() && ! connection_aborted()) {
                    $chunk = $stream->read(8192);
                    if ($chunk === '' && ! $stream->eof()) {
                        Log::warning('Streaming audio OpenAI terputus.');
                        break;
                    }
                    echo $chunk;
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                }
            } catch (RuntimeException) {
                Log::warning('Streaming audio OpenAI terputus.');
            } finally {
                $stream->close();
            }
        }, 200, [
            'Content-Type' => 'audio/mpeg',
            'Cache-Control' => 'no-store',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function cleanSpeechText(string $text): string
    {
        return trim(str_replace(['*', '#', '`', '_', '~', '>', '-'], ' ', $text));
    }

    private function normalizeTextForIndonesianTts(string $text): string
    {
        $text = preg_replace_callback(
            '/(?<![\p{L}\d.,:])(?:rp\.?\s*(?<currency>\d+(?:\.\d{3})*)(?:\s*(?<currency_unit>rb|ribu|k))?|(?<grouped>\d{1,3}(?:\.\d{3})+)|(?<short>\d+)\s*(?<short_unit>rb|ribu|k))(?:\s*rupiah)?(?![\p{L}\d.,:])/iu',
            function (array $matches): string {
                $number = $matches['currency'] ?: ($matches['grouped'] ?: $matches['short']);
                $digits = ltrim(str_replace('.', '', $number), '0');
                if ($digits === '') {
                    return 'nol rupiah';
                }
                if (($matches['currency_unit'] ?? '') !== '' || ($matches['short'] ?? '') !== '') {
                    $digits .= '000';
                }
                $groups = str_split(str_pad($digits, (int) (ceil(strlen($digits) / 3) * 3), '0', STR_PAD_LEFT), 3);
                $scales = ['', 'ribu', 'juta', 'miliar', 'triliun'];
                if (count($groups) > count($scales)) {
                    return $digits.' rupiah';
                }
                $words = [];
                foreach ($groups as $index => $group) {
                    $value = (int) $group;
                    if ($value > 0) {
                        $scale = $scales[count($groups) - $index - 1];
                        $words[] = $value === 1 && $scale === 'ribu'
                            ? 'seribu'
                            : $this->spellIndonesianNumber($value).($scale === '' ? '' : ' '.$scale);
                    }
                }

                return implode(' ', $words).' rupiah';
            },
            $text,
        );
        $text = preg_replace_callback(
            '/(?<![\d:])(?:(?:jam|pukul)\s+)?([01]?\d|2[0-3]):([0-5]\d)(?![\d:])/iu',
            fn (array $matches): string => 'jam '.$this->spellIndonesianNumber((int) $matches[1])
                .((int) $matches[2] === 0 ? '' : ' lewat '.$this->spellIndonesianNumber((int) $matches[2])),
            $text,
        );

        return trim(preg_replace('/\s+/u', ' ', str_replace(
            ['*', '#', '_', '`', '~', '>', '-', '•', '·', '/'],
            [' ', ' ', ' ', ' ', ' ', ' ', ' ', ' ', ' ', ' atau '],
            $text,
        )));
    }

    private function spellIndonesianNumber(int $number): string
    {
        $units = ['nol', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        if ($number < 12) {
            return $units[$number];
        }
        if ($number < 20) {
            return $units[$number - 10].' belas';
        }
        if ($number < 100) {
            return $units[intdiv($number, 10)].' puluh'
                .($number % 10 === 0 ? '' : ' '.$units[$number % 10]);
        }

        $hundreds = intdiv($number, 100);
        $remainder = $number % 100;

        return ($hundreds === 1 ? 'seratus' : $units[$hundreds].' ratus')
            .($remainder === 0 ? '' : ' '.$this->spellIndonesianNumber($remainder));
    }

    private function requestSpeech(string $text, int $timeout, bool $stream = false): ?ClientResponse
    {
        $apiKey = config('services.openai.api_key');
        if (blank($apiKey)) {
            Log::warning('Layanan suara OpenAI belum dikonfigurasi.');

            return null;
        }

        $model = config('services.openai.tts_model');
        $payload = [
            'model' => $model,
            'voice' => config('services.openai.tts_voice'),
            'input' => $text,
            'response_format' => 'mp3',
        ];
        if (str_starts_with($model, 'gpt-4o-mini-tts')) {
            $payload['instructions'] = 'Berbicaralah dengan tempo normal yang jelas, tidak terburu-buru, dan suara pria muda yang modern, tenang, cerdas, serta berkelas seperti asisten AI ala JARVIS. Gunakan pelafalan Bahasa Indonesia sehari-hari yang 100% natural, jelas artikulasinya, tidak kaku, dan tidak terdengar tua. Lafalkan VITA sebagai "Vi-ta".';
        }

        try {
            $audio = Http::withToken($apiKey)
                ->withOptions(['stream' => $stream])
                ->connectTimeout(min(3, $timeout))
                ->timeout($timeout)
                ->post(rtrim(config('services.openai.base_url'), '/').'/audio/speech', $payload);
        } catch (ConnectionException) {
            Log::warning('Koneksi layanan suara OpenAI gagal.');

            return null;
        }

        if ($audio->failed()) {
            Log::warning('OpenAI TTS failed', ['status' => $audio->status(), 'body' => $audio->body()]);
            $audio->close();

            return null;
        }

        $contentType = strtolower(trim(explode(';', $audio->header('Content-Type'), 2)[0]));
        if (! $audio->successful() || (! str_starts_with($contentType, 'audio/') && $contentType !== 'application/octet-stream')) {
            Log::warning('Layanan suara OpenAI mengembalikan respons tidak valid.', ['status' => $audio->status()]);
            $audio->close();

            return null;
        }

        return $audio;
    }

    private function synthesizeSpeechBase64(string $text): ?string
    {
        $cleanText = $this->cleanSpeechText($text);
        if ($cleanText === '' || mb_strlen($cleanText) > 600) {
            return null;
        }
        $text = $this->normalizeTextForIndonesianTts($text);
        if ($text === '') {
            return null;
        }
        $cacheKey = 'vita:tts_b64:'.md5($text.'|'.config('services.openai.tts_model').'|'.config('services.openai.tts_voice'));
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }
        $audio = $this->requestSpeech($text, 10);
        if ($audio === null) {
            return null;
        }
        $body = $audio->body();
        $audio->close();
        if ($body === '') {
            Log::warning('Audio OpenAI kosong.');

            return null;
        }

        $encoded = base64_encode($body);
        Cache::put($cacheKey, $encoded, now()->addHours(12));

        return $encoded;
    }

    public function recordUsage(Request $request, AiQuotaService $quota): JsonResponse
    {
        $validated = $request->validate([
            'total_tokens' => ['required', 'integer', 'min:1', 'max:500000'],
        ]);

        $quota->recordVoiceTokens($request->user(), (int) $validated['total_tokens']);

        return response()->json([
            'success' => true,
            'usage' => $quota->getUsageToday($request->user()),
        ]);
    }

    public function dailyMealPlan(Request $request, VitaAgentService $agent): JsonResponse
    {
        try {
            $status = $agent->generateDailyMealPlan($request->user());
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'Menu otomatis belum berhasil dibuat. Muat ulang halaman untuk mencoba lagi.'], 502);
        }

        return response()->json(['status' => $status]);
    }

    public function personalize(Request $request, VitaAgentService $agent): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $profile = $user->healthProfile()->first();
        if (! $profile) {
            return $this->personalizationResponse($request, 'profile.edit', 'warning', 'Lengkapi profil kesehatan sebelum menjalankan personalisasi VITA.');
        }

        $assessmentCount = $user->healthAssessments()->count();

        try {
            $result = $agent->personalize($user);
        } catch (VitaAgentException $exception) {
            report($exception);

            return $this->personalizationResponse($request, 'dashboard', 'warning', 'Personalisasi belum berhasil dijalankan. Silakan coba lagi.');
        }

        $requiredTools = [
            'get_user_biometrics_and_habits',
            'get_pending_work_tasks',
            'calculate_health_and_fatigue_metrics',
            'generate_budget_meal_plan',
        ];
        $allToolsCalled = array_diff($requiredTools, $result['tools_called']) === [];
        $assessmentCreated = $user->healthAssessments()->count() > $assessmentCount;
        $todayMealCount = $user->mealPlans()->whereDate('plan_date', today())->count();

        if (! $allToolsCalled || ! $assessmentCreated || $todayMealCount !== 3) {
            return $this->personalizationResponse($request, 'dashboard', 'warning', 'Personalisasi belum lengkap. Periksa kembali profil atau coba jalankan lagi.');
        }

        Cache::forget('vita:agent-context:'.$user->getKey());

        $user->healthProfile()
            ->whereKey($profile->id)
            ->where('profile_version', $profile->profile_version)
            ->update(['personalized_profile_version' => $profile->profile_version]);

        if (! $user->healthProfile()->whereKey($profile->id)->where('profile_version', $profile->profile_version)->exists()) {
            return $this->personalizationResponse($request, 'dashboard', 'warning', 'Profil berubah saat personalisasi berjalan. Jalankan personalisasi ulang untuk data terbaru.');
        }

        return $this->personalizationResponse($request, 'dashboard', 'status', 'Personalisasi berhasil. Memori profil VITA, skor kelelahan, dan menu makan harian telah disinkronkan.');
    }

    private function personalizationResponse(Request $request, string $route, string $level, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            $request->session()->flash($level, $message);

            return response()->json(['redirect' => route($route)]);
        }

        return redirect()->route($route)->with($level, $message);
    }

    public function interact(Request $request, VitaAgentService $agent, AiQuotaService $quota): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'min:1', 'max:4000'],
            'trigger_source' => ['sometimes', 'in:voice,chat'],
            'synthesize_audio' => ['sometimes', 'boolean'],
            'history' => ['sometimes', 'array', 'max:10'],
            'history.*.role' => ['required_with:history', 'in:user,assistant'],
            'history.*.content' => ['required_with:history', 'string', 'max:4000'],
        ]);
        $user = $request->user();
        $triggerSource = $validated['trigger_source'] ?? 'chat';
        $allowed = $triggerSource === 'voice'
            ? $quota->canUseVoice($user)
            : $quota->canUseVibot($user);

        if (! $allowed) {
            $paused = $quota->isAiPaused();

            return response()->json([
                'quota_exceeded' => ! $paused,
                'ai_paused' => $paused,
                'message' => $paused
                    ? $quota->pausedMessage()
                    : 'Kuota kredit AI bulan ini sudah habis. Kamu tetap bisa menambah jadwal manual di Aktivitas Harian / Olahraga, atau upgrade paket untuk kapasitas hingga 10× lipat.',
                'tools_called' => [],
                'refresh' => false,
            ], $paused ? 503 : 429);
        }
        $prompt = trim($validated['prompt']);
        $dailyAgentTitle = 'VITA Agent · '.Carbon::now(config('app.timezone'))
            ->locale('id')
            ->translatedFormat('d M');
        $conversation = $user->vibotConversations()
            ->firstOrCreate(['title' => $dailyAgentTitle]);
        $conversationCreated = $conversation->wasRecentlyCreated;
        $cacheKey = 'vita:widget_history:'.$user->id;
        $cachedHistory = Cache::get($cacheKey);
        if (! is_array($cachedHistory) || $cachedHistory === []) {
            $cachedHistory = $conversation->messages()
                ->latest('id')
                ->limit(6)
                ->get()
                ->reverse()
                ->map(fn ($message): array => [
                    'role' => $message->role,
                    'content' => $message->content,
                ])
                ->values()
                ->all();
        }
        $mergedHistory = $cachedHistory;
        foreach ($validated['history'] ?? [] as $clientMessage) {
            $last = $mergedHistory === [] ? null : $mergedHistory[array_key_last($mergedHistory)];
            if ($last !== null && $last['role'] === $clientMessage['role'] && $last['content'] === $clientMessage['content']) {
                continue;
            }
            $mergedHistory[] = [
                'role' => $clientMessage['role'],
                'content' => $clientMessage['content'],
            ];
        }
        $history = array_slice($mergedHistory, -6);
        $userMessage = $conversation->messages()->create([
            'role' => 'user',
            'content' => $prompt,
        ]);

        try {
            $result = $agent->interact(
                $user,
                $prompt,
                $validated['trigger_source'] ?? 'chat',
                $history,
            );
        } catch (VitaAgentException $exception) {
            report($exception);

            return response()->json([
                'message' => $exception->getMessage(),
                'tools_called' => [],
                'refresh' => false,
                'conversation_id' => $conversation->id,
                'user_message_id' => $userMessage->id,
            ], 502);
        }

        $tokensUsed = array_key_exists('tokens_used', $result)
            ? (int) $result['tokens_used']
            : $quota->estimateTokens($prompt, (string) $result['response']);
        $apiTokensUsed = array_key_exists('api_tokens_used', $result)
            ? (int) $result['api_tokens_used']
            : $tokensUsed;
        if ($triggerSource === 'voice') {
            $quota->recordVoiceTokens($user, $tokensUsed);
        } else {
            $quota->recordVibotTokens($user, $tokensUsed, $apiTokensUsed);
        }

        $assistantMessage = $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $result['response'],
            'tool_action_summary' => [
                'tools_called' => $result['tools_called'],
                'refresh' => $result['refresh'],
                'sport_draft_interaction' => $result['sport_draft_interaction'],
                'active_schedule_updated' => $result['active_schedule_updated'],
            ],
        ]);
        $conversation->touch();

        $assistantMemoryContent = $result['response'];
        if ($result['tools_called'] !== []) {
            $assistantMemoryContent .= ' [Aksi sistem: '.implode(', ', $result['tools_called']).']';
        }
        $updatedCacheHistory = array_slice([
            ...$history,
            ['role' => 'user', 'content' => $prompt],
            ['role' => 'assistant', 'content' => $assistantMemoryContent],
        ], -6);
        Cache::put($cacheKey, $updatedCacheHistory, now()->addMinutes(30));

        return response()->json([
            ...$result,
            'reply' => $result['response'],
            'audio_base64' => ($validated['synthesize_audio'] ?? true) && empty($result['burnout_shield_prompt'])
                ? $this->synthesizeSpeechBase64($result['response'])
                : null,
            'conversation_id' => $conversation->id,
            'conversation_created' => $conversationCreated,
            'conversation' => [
                'id' => $conversation->id,
                'title' => $conversation->title,
                'is_pinned' => $conversation->is_pinned,
            ],
            'user_message' => [
                'id' => $userMessage->id,
                'role' => 'user',
                'content' => $userMessage->content,
            ],
            'assistant_message' => [
                'id' => $assistantMessage->id,
                'role' => 'assistant',
                'content' => $assistantMessage->content,
                'tool_action_summary' => $assistantMessage->tool_action_summary,
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function burnoutOverride(
        Request $request,
        VitaAgentService $agent,
        ApprovalRecommendationGrouper $approvalGrouper,
    ): JsonResponse {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'day_of_week' => ['required', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'between:15,180'],
            'mode' => ['required', 'in:force,suggested'],
            'suggested_day' => ['required_if:mode,suggested', 'nullable', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'suggested_time' => ['required_if:mode,suggested', 'nullable', 'date_format:H:i'],
            'category' => ['sometimes', 'in:deep_work'],
            'skip_recovery_break' => ['sometimes', 'boolean'],
        ]);
        $skipRecoveryBreak = (bool) ($validated['skip_recovery_break'] ?? false);
        $result = $agent->resolveBurnoutShield(
            $request->user(),
            $validated,
            $validated['mode'],
            $skipRecoveryBreak,
        );

        return response()->json([
            'success' => true,
            'message' => $validated['mode'] === 'force'
                ? ($skipRecoveryBreak ? 'Draf kerja berhasil dibuat tanpa jeda pemulihan.' : 'Draf kerja dan jeda pemulihan 15 menit berhasil dibuat.')
                : 'Draf dipindahkan ke jam kerja aman dan menunggu persetujuan.',
            'result' => $result,
            'pending_count' => $approvalGrouper->pendingCount($request->user()),
            'fresh_instructions' => $agent->realtimeSessionConfig($request->user())['instructions'],
        ]);
    }

    public function createRealtimeSession(Request $request, VitaAgentService $agent, AiQuotaService $quota): JsonResponse
    {
        if (! $quota->canUseVoice($request->user())) {
            $paused = $quota->isAiPaused();

            return response()->json([
                'quota_exceeded' => ! $paused,
                'ai_paused' => $paused,
                'message' => $paused
                    ? $quota->pausedMessage()
                    : 'Kuota kredit AI bulan ini sudah habis. Tambah jadwal manual di halaman jadwal atau upgrade paket untuk kapasitas hingga 10× lipat.',
            ], $paused ? 503 : 429);
        }

        $apiKey = config('services.openai.api_key');
        if (blank($apiKey)) {
            return response()->json(['message' => 'Integrasi OpenAI belum dikonfigurasi.'], 502);
        }

        $config = $agent->realtimeSessionConfig($request->user());
        $model = (string) config('services.openai.realtime_model', 'gpt-realtime-mini');
        $voice = (string) config('services.openai.tts_voice', 'echo');
        $baseUrl = rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/');

        try {
            $response = Http::acceptJson()
                ->withToken($apiKey)
                ->connectTimeout(5)
                ->timeout(20)
                ->post($baseUrl.'/realtime/client_secrets', [
                    'session' => [
                        'type' => 'realtime',
                        'model' => $model,
                        'instructions' => $config['instructions'],
                        'tools' => $config['tools'],
                        'tool_choice' => 'auto',
                        'audio' => [
                            'input' => [
                                'transcription' => [
                                    'model' => 'gpt-4o-mini-transcribe',
                                ],
                                'turn_detection' => [
                                    'type' => 'server_vad',
                                    'threshold' => 0.65,
                                    'prefix_padding_ms' => 400,
                                    'silence_duration_ms' => 1000,
                                ],
                            ],
                            'output' => [
                                'voice' => $voice,
                            ],
                        ],
                    ],
                ]);
        } catch (ConnectionException $exception) {
            report($exception);

            return response()->json(['message' => 'Tidak dapat terhubung ke layanan Realtime OpenAI.'], 502);
        }

        if ($response->failed()) {
            Log::error('VITA Realtime Session Error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            $detail = $response->json('error.message') ?: trim($response->body());

            return response()->json([
                'error' => true,
                'message' => $detail !== ''
                    ? 'Akses API/model OpenAI Realtime gagal ('.$response->status().'): '.$detail
                    : 'Sesi VITA Live belum dapat dimulai (HTTP '.$response->status().').',
                'status' => $response->status(),
                'detail' => $detail !== '' ? $detail : null,
            ], 502);
        }

        $sessionPayload = $response->json();
        if (is_array($sessionPayload)) {
            if (empty($sessionPayload['model'])) {
                $sessionPayload['model'] = $model;
            }
            if (empty($sessionPayload['client_secret']['value']) && ! empty($sessionPayload['value'])) {
                $sessionPayload['client_secret'] = [
                    'value' => $sessionPayload['value'],
                    'expires_at' => $sessionPayload['expires_at'] ?? null,
                ];
            }
        }

        return response()->json($sessionPayload)->header('Cache-Control', 'no-store');
    }

    public function executeRealtimeTool(Request $request, VitaAgentService $agent): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'arguments' => ['nullable'],
            'user_statements' => ['sometimes', 'array', 'max:10'],
            'user_statements.*' => ['string', 'max:1000'],
        ]);

        $rawArguments = $validated['arguments'] ?? [];
        if (is_string($rawArguments)) {
            $decoded = json_decode($rawArguments, true);
            $arguments = is_array($decoded) ? $decoded : [];
        } elseif (is_array($rawArguments)) {
            $arguments = $rawArguments;
        } else {
            $arguments = [];
        }

        $payload = $agent->executeRealtimeTool(
            $request->user(),
            $validated['name'],
            $arguments,
            $validated['user_statements'] ?? [],
        );
        if (! empty($payload['refresh']) || ! empty($payload['profile_updated']) || ! empty($payload['schedule_updated'])) {
            $payload['fresh_instructions'] = $agent->realtimeSessionConfig($request->user())['instructions'];
        }

        return response()->json($payload)->header('Cache-Control', 'no-store');
    }

    public function analyzeFile(Request $request, VitaAgentService $agent): JsonResponse
    {
        if (! $request->user()->canUseVisionUpload()) {
            return response()->json([
                'success' => false,
                'feature_locked' => true,
                'upgrade_url' => route('plans.index'),
                'message' => 'Fitur analisis foto jadwal tersedia di paket Pro & Ultra. Upgrade sekarang untuk mengaktifkannya.',
            ], 403);
        }

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf,txt,csv,ics'],
            'purpose' => ['nullable', 'string', 'max:500'],
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $storedPath = Storage::disk('public')->putFile('vita-voice-uploads', $file);
        $attachment = [
            'name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'extension' => $ext,
            'size' => (int) $file->getSize(),
            'storage_path' => $storedPath,
            'url' => Storage::disk('public')->url($storedPath),
            'is_image' => in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true),
        ];

        $purpose = trim((string) ($validated['purpose'] ?? ''));
        $prompt = $purpose !== ''
            ? "Tujuan pengguna: {$purpose}. Analisis file/foto terlampir dengan cermat. Jika berisi daftar jadwal, ekstrak semua item (non-olahraga ke Aktivitas Harian, olahraga ke Jadwal Olahraga; biarkan jam/durasi null jika tidak tertera). Berikan ringkasan singkat 2–3 kalimat yang siap dibacakan."
            : 'Analisis file atau foto terlampir dengan cermat. Jika berisi daftar jadwal, ekstrak semua item (non-olahraga ke Aktivitas Harian, olahraga ke Jadwal Olahraga; biarkan jam/durasi null jika tidak tertera). Berikan ringkasan singkat 2–3 kalimat yang siap dibacakan.';

        try {
            $result = $agent->interact(
                $request->user(),
                $prompt,
                'voice',
                [],
                'chat_page',
                [$attachment],
            );
        } catch (VitaAgentException $exception) {
            Storage::disk('public')->delete($storedPath);

            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 502);
        }

        Storage::disk('public')->delete($storedPath);

        return response()->json([
            'success' => true,
            'file_name' => $attachment['name'],
            'summary' => $result['response'],
            'tools_called' => $result['tools_called'],
            'refresh' => $result['refresh'],
            'profile_updated' => $result['profile_updated'] ?? false,
            'burnout_shield_prompt' => $result['burnout_shield_prompt'] ?? null,
            'fresh_instructions' => ($result['refresh'] || ($result['profile_updated'] ?? false))
                ? $agent->realtimeSessionConfig($request->user())['instructions']
                : null,
        ]);
    }
}
