<?php

namespace App\Http\Controllers;

use App\Services\VitaAgentException;
use App\Services\VitaAgentService;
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
        $historyKey = 'vita_agent_conversation.'.$user->getKey();
        $history = $request->session()->get($historyKey, []);
        $prompt = trim($validated['prompt']);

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
            ], 502);
        }

        $request->session()->put($historyKey, array_slice([
            ...$history,
            ['role' => 'user', 'content' => $prompt],
            ['role' => 'assistant', 'content' => mb_substr($result['response'], 0, 6000)],
        ], -12));

        return response()->json([
            ...$result,
            'reply' => $result['response'],
        ]);
    }
}
