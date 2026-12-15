<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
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
        $workTasks = $user->workTasks()->latest()->orderByDesc('id')->get();
        $openWorkTasks = $workTasks->whereIn('status', ['pending', 'scheduled']);
        $activeSchedules = $user->activeSchedules()
            ->where('day_of_week', $today)
            ->orderBy('start_time')
            ->get();

        return view('dashboard', [
            'assessment' => $assessment,
            'profile' => $profile,
            'activeSchedules' => $activeSchedules,
            'workTasks' => $workTasks,
            'totalWorkHours' => (float) $openWorkTasks->sum('estimated_hours'),
            'totalEconomicValue' => (int) $openWorkTasks->sum('economic_value'),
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
