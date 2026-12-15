<?php

namespace App\Http\Controllers;

use App\Services\WorkBalanceMetrics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, WorkBalanceMetrics $metrics): View
    {
        $user = $request->user();
        $today = now()->format('l');
        $profile = $user->healthProfile()->first();
        $assessment = $user->healthAssessments()->latest()->first();
        $mealPlans = $user->mealPlans()
            ->whereDate('plan_date', today())
            ->orderByRaw("CASE meal_type WHEN 'breakfast' THEN 1 WHEN 'lunch' THEN 2 ELSE 3 END")
            ->get();
        $hasProfile = $profile !== null;
        $hasAssessment = $assessment !== null && $user->mealPlans()->exists();
        $needsPersonalization = $profile !== null && $profile->profile_version !== $profile->personalized_profile_version;
        $hasApprovedSchedule = $user->activeSchedules()->where('category', 'gym')->exists();
        $completedSetupSteps = collect([
            $hasProfile,
            $hasAssessment && ! $needsPersonalization,
            $hasApprovedSchedule,
        ])->filter()->count();
        $setupComplete = $hasProfile && $hasAssessment && $hasApprovedSchedule;
        $mealTotalCost = (int) $mealPlans->sum('estimated_cost');
        $dailyFoodBudget = (int) ($profile?->daily_food_budget ?? 0);
        $priorityTasks = $user->workTasks()
            ->whereIn('status', ['pending', 'scheduled'])
            ->withCount(['recommendations as pending_recommendations_count' => fn ($query) => $query
                ->where('user_id', $user->id)->where('status', 'pending')])
            ->orderByRaw('CASE WHEN deadline_time IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline_time')
            ->orderByDesc('id')
            ->limit(3)->get();
        $activeSchedules = $user->activeSchedules()
            ->unfinished()
            ->where('is_completed', false)
            ->where('day_of_week', $today)
            ->orderBy('start_time')
            ->get();
        $timeline = $activeSchedules->map(fn ($schedule) => [
            'start_time' => substr($schedule->start_time, 0, 5),
            'category' => $schedule->category,
            'title' => $schedule->title,
            'schedule' => $schedule,
        ]);
        if ($profile) {
            foreach (['breakfast_time' => 'Sarapan', 'lunch_time' => 'Makan siang', 'dinner_time' => 'Makan malam'] as $field => $label) {
                $time = substr($profile->{$field}, 0, 5);
                if (! $timeline->contains(fn ($item) => $item['category'] === 'meal_reminder' && $item['start_time'] === $time)) {
                    $timeline->push(['start_time' => $time, 'category' => 'meal_profile', 'title' => $label, 'schedule' => null]);
                }
            }
        }
        $timeline = $timeline->sortBy('start_time')->values();

        $minutes = array_fill(0, 1440, null);
        foreach ($activeSchedules as $schedule) {
            [$hour, $minute] = array_map('intval', explode(':', substr($schedule->start_time, 0, 5)));
            $start = $hour * 60 + $minute;
            $category = match ($schedule->category) {
                'deep_work' => 'work',
                'gym' => 'sport',
                default => 'rest',
            };
            for ($i = $start; $i < min(1440, $start + $schedule->duration_minutes); $i++) {
                $minutes[$i] ??= $category;
            }
        }
        $chartMinutes = ['work' => 0, 'sport' => 0, 'rest' => 0, 'unallocated' => 0];
        foreach ($minutes as $category) {
            $chartMinutes[$category ?? 'unallocated']++;
        }
        $completedSportCount = $user->activeSchedules()->where('category', 'gym')->finished()
            ->whereBetween('completed_at', [now()->startOfWeek(), now()->endOfWeek()])->count();
        $sportPlanCount = $completedSportCount + $user->activeSchedules()->where('category', 'gym')->unfinished()->count();

        return view('dashboard', [
            'assessment' => $assessment,
            'profile' => $profile,
            'activeSchedules' => $activeSchedules,
            'priorityTasks' => $priorityTasks,
            'timeline' => $timeline,
            'chartMinutes' => $chartMinutes,
            'completedSportCount' => $completedSportCount,
            'sportPlanCount' => $sportPlanCount,
            ...$metrics->forUser($user),
            'approvedFocusMinutes' => (int) $activeSchedules->where('category', 'deep_work')->sum('duration_minutes'),
            'mealPlans' => $mealPlans,
            'mealTotalCalories' => (int) $mealPlans->sum('calories'),
            'mealTotalCost' => $mealTotalCost,
            'dailyFoodBudget' => $dailyFoodBudget,
            'budgetEfficiency' => $dailyFoodBudget > 0
                ? (int) min(100, round(($mealTotalCost / $dailyFoodBudget) * 100))
                : 0,
            'pendingGymCount' => $user->gymRecommendations()
                ->where('status', 'pending')
                ->count(),
            'hasProfile' => $hasProfile,
            'hasAssessment' => $hasAssessment,
            'needsPersonalization' => $needsPersonalization,
            'hasApprovedSchedule' => $hasApprovedSchedule,
            'setupProgress' => [0, 33, 67, 100][$completedSetupSteps],
            'setupComplete' => $setupComplete,
            'today' => $today,
        ]);
    }
}
