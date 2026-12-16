<?php

namespace App\Http\Controllers;

use App\Services\ApprovalRecommendationGrouper;
use App\Services\WorkBalanceMetrics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const MEAL_SLOT_MINUTES = 15;

    public function index(
        Request $request,
        WorkBalanceMetrics $metrics,
        ApprovalRecommendationGrouper $approvalGrouper,
    ): View {
        $user = $request->user();
        $currentTime = now(config('app.timezone'));
        $today = $currentTime->format('l');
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
            ->orderByDeadline()
            ->orderByDesc('id')
            ->limit(3)->get();
        $activeSchedules = $user->activeSchedules()
            ->unfinished()
            ->where('is_completed', false)
            ->where('day_of_week', $today)
            ->orderBy('start_time')
            ->get()
            ->filter(fn ($schedule) => ! in_array($schedule->category, ['gym', 'deep_work'], true)
                || $schedule->plannedOccurrence()->isSameDay($currentTime))
            ->values();
        $completedToday = $user->activeSchedules()
            ->whereIn('category', ['gym', 'deep_work'])
            ->archived()
            ->where('day_of_week', $today)
            ->where(function ($query) use ($currentTime): void {
                $range = [$currentTime->copy()->startOfDay(), $currentTime->copy()->endOfDay()];
                $query->whereBetween('completed_at', $range)->orWhereBetween('missed_at', $range);
            })
            ->get();
        $timeline = $activeSchedules->concat($completedToday)->map(fn ($schedule) => [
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
        $timeline = $timeline->map(function (array $item) use ($currentTime): array {
            $start = $currentTime->copy()->startOfDay()->setTimeFromTimeString($item['start_time']);
            $schedule = $item['schedule'];
            $isManual = $schedule !== null && in_array($schedule->category, ['gym', 'deep_work'], true);

            return [
                ...$item,
                'starts_at' => $start,
                'is_past' => $start->lessThan($currentTime),
                'is_manual' => $isManual,
                'is_completed' => $isManual && ($schedule->is_completed || $schedule->completed_at !== null),
                'is_missed' => $isManual && $schedule->missed_at !== null,
            ];
        })->sortBy('start_time')->values();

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
        if ($profile !== null) {
            foreach (['breakfast_time', 'lunch_time', 'dinner_time'] as $mealTimeField) {
                [$hour, $minute] = array_map('intval', explode(':', substr($profile->{$mealTimeField}, 0, 5)));
                $start = ($hour * 60) + $minute;
                for ($i = $start; $i < min(1440, $start + self::MEAL_SLOT_MINUTES); $i++) {
                    $minutes[$i] ??= 'meal';
                }
            }

            [$sleepHour, $sleepMinute] = array_map('intval', explode(':', substr($profile->sleep_time, 0, 5)));
            [$wakeHour, $wakeMinute] = array_map('intval', explode(':', substr($profile->wake_time, 0, 5)));
            $sleepStart = ($sleepHour * 60) + $sleepMinute;
            $wakeStart = ($wakeHour * 60) + $wakeMinute;
            if ($sleepStart < $wakeStart) {
                for ($i = $sleepStart; $i < $wakeStart; $i++) {
                    $minutes[$i] ??= 'sleep';
                }
            } elseif ($sleepStart > $wakeStart) {
                for ($i = $sleepStart; $i < 1440; $i++) {
                    $minutes[$i] ??= 'sleep';
                }
                for ($i = 0; $i < $wakeStart; $i++) {
                    $minutes[$i] ??= 'sleep';
                }
            }

            $isProfileWorkDay = in_array($currentTime->format('D'), $profile->effectiveWorkDays(), true);
            if ($isProfileWorkDay) {
                [$screenStartHour, $screenStartMinute] = array_map('intval', explode(':', substr($profile->screen_start, 0, 5)));
                [$screenEndHour, $screenEndMinute] = array_map('intval', explode(':', substr($profile->screen_end, 0, 5)));
                $screenStart = ($screenStartHour * 60) + $screenStartMinute;
                $screenEnd = ($screenEndHour * 60) + $screenEndMinute;
                if ($screenStart < $screenEnd) {
                    for ($i = $screenStart; $i < $screenEnd; $i++) {
                        $minutes[$i] ??= 'profile_work';
                    }
                } elseif ($screenStart > $screenEnd) {
                    for ($i = $screenStart; $i < 1440; $i++) {
                        $minutes[$i] ??= 'profile_work';
                    }
                    for ($i = 0; $i < $screenEnd; $i++) {
                        $minutes[$i] ??= 'profile_work';
                    }
                }
            }
        }
        $chartMinutes = ['work' => 0, 'profile_work' => 0, 'sport' => 0, 'rest' => 0, 'unallocated' => 0];
        foreach ($minutes as $category) {
            if (in_array($category, ['sleep', 'meal'], true)) {
                $chartMinutes['rest']++;
            } else {
                $chartMinutes[$category ?? 'unallocated']++;
            }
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
            'timelineNow' => $currentTime,
            'completedToday' => $completedToday,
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
            'pendingGymCount' => $approvalGrouper->pendingCount($user),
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
