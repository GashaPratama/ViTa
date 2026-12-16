<?php

namespace App\Http\Controllers;

use App\Services\ApprovalRecommendationGrouper;
use App\Services\VitaAgentException;
use App\Services\VitaAgentService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class AgentController extends Controller
{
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
        $pendingRecommendationCount = $user->gymRecommendations()
            ->where('status', 'pending')
            ->count();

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
            'draft_gym_schedule',
        ];
        $allToolsCalled = array_diff($requiredTools, $result['tools_called']) === [];
        $assessmentCreated = $user->healthAssessments()->count() > $assessmentCount;
        $todayMealCount = $user->mealPlans()->whereDate('plan_date', today())->count();
        $pendingRecommendationCreated = $user->gymRecommendations()
            ->where('status', 'pending')
            ->count() > $pendingRecommendationCount;

        if (! $allToolsCalled || ! $assessmentCreated || $todayMealCount !== 3 || ! $pendingRecommendationCreated) {
            return $this->personalizationResponse($request, 'dashboard', 'warning', 'Personalisasi belum lengkap. Periksa kembali profil atau coba jalankan lagi.');
        }

        $user->healthProfile()
            ->whereKey($profile->id)
            ->where('profile_version', $profile->profile_version)
            ->update(['personalized_profile_version' => $profile->profile_version]);

        if (! $user->healthProfile()->whereKey($profile->id)->where('profile_version', $profile->profile_version)->exists()) {
            return $this->personalizationResponse($request, 'dashboard', 'warning', 'Profil berubah saat personalisasi berjalan. Jalankan personalisasi ulang untuk data terbaru.');
        }

        return $this->personalizationResponse($request, 'dashboard', 'status', 'Personalisasi berhasil. VITA menyiapkan analisis, menu, dan draf jadwal untuk ditinjau.');
    }

    private function personalizationResponse(Request $request, string $route, string $level, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            $request->session()->flash($level, $message);

            return response()->json(['redirect' => route($route)]);
        }

        return redirect()->route($route)->with($level, $message);
    }

    public function interact(Request $request, VitaAgentService $agent): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'min:1', 'max:4000'],
            'trigger_source' => ['sometimes', 'in:voice,chat'],
        ]);
        $user = $request->user();
        $prompt = trim($validated['prompt']);
        $dailyAgentTitle = 'VITA Agent · '.Carbon::now(config('app.timezone'))
            ->locale('id')
            ->translatedFormat('d M');
        $conversation = $user->vibotConversations()
            ->firstOrCreate(['title' => $dailyAgentTitle]);
        $conversationCreated = $conversation->wasRecentlyCreated;
        $history = $conversation->messages()
            ->latest('id')
            ->limit(20)
            ->get()
            ->reverse()
            ->map(fn ($message): array => [
                'role' => $message->role,
                'content' => $message->content,
            ])
            ->values()
            ->all();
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

        return response()->json([
            ...$result,
            'reply' => $result['response'],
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
        ]);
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
        ]);
        $result = $agent->resolveBurnoutShield(
            $request->user(),
            $validated,
            $validated['mode'],
        );

        return response()->json([
            'success' => true,
            'message' => $validated['mode'] === 'force'
                ? 'Draf kerja dan jeda pemulihan 15 menit berhasil dibuat.'
                : 'Draf dipindahkan ke jam kerja aman dan menunggu persetujuan.',
            'result' => $result,
            'pending_count' => $approvalGrouper->pendingCount($request->user()),
        ]);
    }
}
