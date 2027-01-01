<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\VitaAgentService;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    public function handle(
        Request $request,
        WhatsAppService $whatsapp,
        VitaAgentService $agent,
    ): JsonResponse {
        $secret = (string) config('services.fonnte.webhook_secret', '');
        if ($secret === '') {
            return response()->json(['message' => 'Webhook secret not configured'], 503);
        }

        $token = (string) ($request->header('X-Webhook-Secret')
            ?: $request->header('X-Fonnte-Secret')
            ?: $request->query('token', '')
            ?: $request->input('token', ''));
        if ($token === '' || ! hash_equals($secret, $token)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $isGroup = filter_var($request->input('isGroup', false), FILTER_VALIDATE_BOOLEAN);
        $rawSender = trim((string) $request->input('sender', ''));
        $message = trim((string) $request->input('message', ''));

        if ($isGroup || $rawSender === '' || $message === '') {
            return response()->json(['status' => 'ignored']);
        }

        $normalizedSender = $whatsapp->normalizePhoneNumber($rawSender);
        if ($normalizedSender === '') {
            return response()->json(['status' => 'ignored']);
        }

        $user = User::query()
            ->where('phone_number', $normalizedSender)
            ->whereNotNull('phone_verified_at')
            ->first();

        if ($user === null) {
            $whatsapp->sendMessage(
                $normalizedSender,
                'Nomor WhatsApp ini belum terhubung atau belum diverifikasi di akun VITA. Silakan login ke website VITA → menu Profil untuk menghubungkan dan verifikasi nomor.'
            );

            return response()->json(['status' => 'unverified']);
        }

        if (! $user->canUseWhatsappBot()) {
            $whatsapp->sendMessage(
                $normalizedSender,
                'Fitur Bot & Pengingat otomatis WhatsApp VITA tersedia di paket Pro & Ultra. Silakan buka halaman Paket & Kuota AI di website VITA untuk upgrade.'
            );

            return response()->json(['status' => 'plan_required']);
        }

        $conversation = $user->vibotConversations()->firstOrCreate([
            'title' => 'WhatsApp Bot',
        ]);

        $history = $conversation->messages()
            ->latest('id')
            ->limit(6)
            ->get()
            ->reverse()
            ->map(fn ($storedMessage): array => [
                'role' => $storedMessage->role,
                'content' => $storedMessage->content !== '' ? $storedMessage->content : '[Pesan kosong]',
            ])
            ->values()
            ->all();

        $conversation->messages()->create([
            'role' => 'user',
            'content' => $message,
        ]);

        try {
            $result = $agent->interact($user, $message, 'whatsapp', $history, 'chat_page');
            $rawReply = trim((string) ($result['response'] ?? ''));
            $reply = $this->formatForWhatsApp($rawReply !== '' ? $rawReply : 'Maaf, saya belum bisa memproses pesan itu sekarang.');

            $conversation->messages()->create([
                'role' => 'assistant',
                'content' => $reply,
                'tool_action_summary' => [
                    'tools_called' => $result['tools_called'] ?? [],
                    'refresh' => $result['refresh'] ?? false,
                    'sport_draft_interaction' => $result['sport_draft_interaction'] ?? false,
                    'active_schedule_updated' => $result['active_schedule_updated'] ?? false,
                    'profile_updated' => $result['profile_updated'] ?? false,
                ],
            ]);
            $conversation->touch();
        } catch (\Throwable $exception) {
            Log::warning('WhatsAppWebhookController: gagal memproses pesan via VitaAgentService.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            $reply = 'Maaf, sistem VITA sedang mengalami gangguan sementara. Silakan coba lagi sebentar ya.';
        }

        $whatsapp->sendMessage($normalizedSender, $reply);

        return response()->json(['status' => 'ok']);
    }

    private function formatForWhatsApp(string $text): string
    {
        return (string) preg_replace('/\*\*(.+?)\*\*/s', '*$1*', $text);
    }
}
