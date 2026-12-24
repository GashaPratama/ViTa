<?php

namespace App\Http\Controllers;

use App\Services\ApprovalRecommendationGrouper;
use App\Services\FatigueScoreService;
use App\Services\WorkBalanceMetrics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const MEAL_SLOT_MINUTES = 15;

    public function index(
        Request $request,
        WorkBalanceMetrics $metrics,
        ApprovalRecommendationGrouper $approvalGrouper,
        FatigueScoreService $fatigueScoreService,
    ): View|RedirectResponse {
        $user = $request->user();
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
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
        ])->filter()->count();
        $setupComplete = $hasProfile && $hasAssessment && ! $needsPersonalization;
        $mealTotalCost = (int) $mealPlans->sum('estimated_cost');
        $dailyFoodBudget = (int) ($profile?->daily_food_budget ?? 0);
        $priorityTasks = $user->workTasks()
            ->where('status', 'scheduled')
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
            ->filter(fn ($schedule) => ! in_array($schedule->category, ['gym', 'deep_work', 'leisure'], true)
                || $schedule->plannedOccurrence()->isSameDay($currentTime))
            ->values();
        $completedToday = $user->activeSchedules()
            ->whereIn('category', ['gym', 'deep_work', 'leisure'])
            ->archived()
            ->where('day_of_week', $today)
            ->where(function ($query) use ($currentTime): void {
                $range = [$currentTime->copy()->startOfDay(), $currentTime->copy()->endOfDay()];
                $query->whereBetween('completed_at', $range)->orWhereBetween('missed_at', $range);
            })
            ->get();
        $timeline = $activeSchedules->concat($completedToday)->map(fn ($schedule) => [
            'start_time' => $schedule->start_time ? substr($schedule->start_time, 0, 5) : null,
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
            $hasTime = $item['start_time'] !== null;
            $start = $hasTime
                ? $currentTime->copy()->startOfDay()->setTimeFromTimeString($item['start_time'])
                : $currentTime->copy()->endOfDay();
            $schedule = $item['schedule'];
            $isManual = $schedule !== null && in_array($schedule->category, ['gym', 'deep_work', 'leisure'], true);

            return [
                ...$item,
                'starts_at' => $start,
                'is_past' => $hasTime && $start->lessThan($currentTime),
                'is_manual' => $isManual,
                'is_completed' => $isManual && ($schedule->is_completed || $schedule->completed_at !== null),
                'is_missed' => $isManual && $schedule->missed_at !== null,
            ];
        })->sortBy(fn (array $item): string => $item['start_time'] ?? '99:99')->values();

        $workProfileMask = array_fill(0, 1440, false);
        $deepWorkMask = array_fill(0, 1440, false);
        $outsideWorkMask = array_fill(0, 1440, false);
        $recoveryMask = array_fill(0, 1440, false);
        $leisureMask = array_fill(0, 1440, false);
        $sleepMask = array_fill(0, 1440, false);
        $mealMask = array_fill(0, 1440, false);
        $isProfileWorkDay = $profile !== null
            && in_array($currentTime->format('D'), $profile->effectiveWorkDays(), true);

        if ($isProfileWorkDay) {
            [$screenStartHour, $screenStartMinute] = array_map('intval', explode(':', substr($profile->screen_start, 0, 5)));
            [$screenEndHour, $screenEndMinute] = array_map('intval', explode(':', substr($profile->screen_end, 0, 5)));
            $screenStart = ($screenStartHour * 60) + $screenStartMinute;
            $screenEnd = ($screenEndHour * 60) + $screenEndMinute;
            for ($offset = 0; $offset < ($screenEnd > $screenStart ? $screenEnd - $screenStart : (1440 - $screenStart) + $screenEnd); $offset++) {
                $workProfileMask[($screenStart + $offset) % 1440] = true;
            }
        }

        $allocationSchedules = $activeSchedules->concat($completedToday)->unique('id')->values();
        foreach ($allocationSchedules as $schedule) {
            if ($schedule->start_time === null || ! $schedule->duration_minutes) {
                continue;
            }
            [$hour, $minute] = array_map('intval', explode(':', substr($schedule->start_time, 0, 5)));
            $start = ($hour * 60) + $minute;
            for ($offset = 0; $offset < $schedule->duration_minutes; $offset++) {
                $index = ($start + $offset) % 1440;
                if ($schedule->category === 'deep_work') {
                    if ($workProfileMask[$index]) {
                        $deepWorkMask[$index] = true;
                    } else {
                        $outsideWorkMask[$index] = true;
                    }
                } elseif (in_array($schedule->category, ['gym', 'eye_break'], true)) {
                    $recoveryMask[$index] = true;
                } elseif ($schedule->category === 'leisure') {
                    $leisureMask[$index] = true;
                }
            }
        }

        if ($profile !== null) {
            [$sleepHour, $sleepMinute] = array_map('intval', explode(':', substr($profile->sleep_time, 0, 5)));
            [$wakeHour, $wakeMinute] = array_map('intval', explode(':', substr($profile->wake_time, 0, 5)));
            $sleepStart = ($sleepHour * 60) + $sleepMinute;
            $wakeStart = ($wakeHour * 60) + $wakeMinute;
            $sleepDuration = $sleepStart < $wakeStart ? $wakeStart - $sleepStart : (1440 - $sleepStart) + $wakeStart;
            for ($offset = 0; $offset < $sleepDuration; $offset++) {
                $sleepMask[($sleepStart + $offset) % 1440] = true;
            }
            foreach (['breakfast_time', 'lunch_time', 'dinner_time'] as $mealTimeField) {
                [$mealHour, $mealMinute] = array_map('intval', explode(':', substr($profile->{$mealTimeField}, 0, 5)));
                $mealStart = ($mealHour * 60) + $mealMinute;
                for ($offset = 0; $offset < self::MEAL_SLOT_MINUTES; $offset++) {
                    $mealMask[($mealStart + $offset) % 1440] = true;
                }
            }
        }

        $workHoursTotalMinutes = count(array_filter($workProfileMask));
        $scheduledInWorkMinutes = count(array_filter($deepWorkMask));
        $workHoursRemainingMinutes = max(0, $workHoursTotalMinutes - $scheduledInWorkMinutes);
        $scheduledOutsideWorkMinutes = count(array_filter($outsideWorkMask));
        $recoveryMinutes = count(array_filter($recoveryMask));
        $leisureMinutes = count(array_filter($leisureMask));
        $sleepMinutes = count(array_filter($sleepMask));
        $mealMinutes = count(array_filter($mealMask));

        $unallocatedMinutes = max(0, 1440 - (
            $scheduledInWorkMinutes
            + $workHoursRemainingMinutes
            + $scheduledOutsideWorkMinutes
            + $recoveryMinutes
            + $leisureMinutes
            + $sleepMinutes
            + $mealMinutes
        ));
        $chartMinutes = [
            'scheduled_in' => $scheduledInWorkMinutes,
            'profile_work' => $workHoursRemainingMinutes,
            'outside_work' => $scheduledOutsideWorkMinutes,
            'recovery' => $recoveryMinutes,
            'leisure' => $leisureMinutes,
            'sleep' => $sleepMinutes,
            'meal' => $mealMinutes,
            'unallocated' => $unallocatedMinutes,
        ];
        $completedSportCount = $user->activeSchedules()->where('category', 'gym')->finished()
            ->whereBetween('completed_at', [now()->startOfWeek(), now()->endOfWeek()])->count();
        $sportPlanCount = $completedSportCount + $user->activeSchedules()->where('category', 'gym')->unfinished()->count();
        $burnoutShieldCount = $user->gymRecommendations()
            ->where('workout_type', 'Jeda Pemulihan Burnout Shield (15 Menit)')
            ->where('status', '!=', 'rejected')
            ->whereBetween('created_at', [$currentTime->copy()->subDays(7), $currentTime])
            ->count();
        $fatigueData = $fatigueScoreService->calculateForUser($user);

        return view('dashboard', [
            'assessment' => $assessment,
            'profile' => $profile,
            'activeSchedules' => $activeSchedules,
            'priorityTasks' => $priorityTasks,
            'timeline' => $timeline,
            'timelineNow' => $currentTime,
            'completedToday' => $completedToday,
            'chartMinutes' => $chartMinutes,
            'workHoursTotalMinutes' => $workHoursTotalMinutes,
            'workHoursRemainingMinutes' => $workHoursRemainingMinutes,
            'scheduledInWorkMinutes' => $scheduledInWorkMinutes,
            'scheduledOutsideWorkMinutes' => $scheduledOutsideWorkMinutes,
            'recoveryMinutes' => $recoveryMinutes,
            'leisureMinutes' => $leisureMinutes,
            'sleepMinutes' => $sleepMinutes,
            'mealMinutes' => $mealMinutes,
            'unallocatedMinutes' => $unallocatedMinutes,
            'completedSportCount' => $completedSportCount,
            'sportPlanCount' => $sportPlanCount,
            'burnoutShieldCount' => $burnoutShieldCount,
            'fatigueData' => $fatigueData,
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
