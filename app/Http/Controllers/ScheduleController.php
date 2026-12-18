<?php

namespace App\Http\Controllers;

use App\Services\WorkBalanceMetrics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function work(Request $request, WorkBalanceMetrics $metrics): View
    {
        $user = $request->user();
        $tasks = $user->workTasks()
            ->where('status', 'pending')
            ->whereDoesntHave('recommendations', function ($query): void {
                $query->where('status', 'pending');
            })
            ->orderByDeadline()
            ->orderByDesc('id')
            ->get();
        $schedules = $user->activeSchedules()
            ->where('category', 'deep_work')
            ->unfinished()
            ->orderByRaw("CASE day_of_week WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 ELSE 7 END")
            ->orderBy('start_time')
            ->get();

        return view('work-schedules', [
            'workTasks' => $tasks,
            'workSchedules' => $schedules,
            'todayFocusMinutes' => (int) $schedules->where('day_of_week', now()->format('l'))->sum('duration_minutes'),
            'activeRecoveryCount' => $user->activeSchedules()->where('category', 'gym')->unfinished()->count(),
            'workHistory' => $user->activeSchedules()->where('category', 'deep_work')
                ->archived()->orderByRaw('COALESCE(missed_at, completed_at) DESC')->orderByDesc('id')
                ->paginate(20, ['*'], 'history_page'),
            ...$metrics->forUser($user),
        ]);
    }

    public function sport(Request $request): View
    {
        return view('sport-schedules', [
            'sportSchedules' => $request->user()->activeSchedules()
                ->where('category', 'gym')
                ->unfinished()
                ->orderByRaw("CASE day_of_week WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 ELSE 7 END")
                ->orderBy('start_time')
                ->get(),
            'sportHistory' => $request->user()->activeSchedules()->where('category', 'gym')
                ->archived()->orderByRaw('COALESCE(missed_at, completed_at) DESC')->orderByDesc('id')
                ->paginate(20, ['*'], 'history_page'),
            'assessment' => $request->user()->healthAssessments()->latest()->first(),
            'assessmentHistory' => $request->user()->healthAssessments()->latest()->limit(10)->get(),
            'completedThisWeek' => $request->user()->activeSchedules()->where('category', 'gym')
                ->finished()->whereBetween('completed_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
        ]);
    }

    public function leisure(Request $request): View
    {
        $leisureSchedules = $request->user()->activeSchedules()
            ->where('category', 'leisure')
            ->unfinished()
            ->orderByRaw("CASE day_of_week WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 ELSE 7 END")
            ->orderBy('start_time')
            ->get();

        return view('schedules.leisure', [
            'leisureSchedules' => $leisureSchedules,
            'leisureHistory' => $request->user()->activeSchedules()->where('category', 'leisure')
                ->archived()->orderByRaw('COALESCE(missed_at, completed_at) DESC')->orderByDesc('id')
                ->paginate(20, ['*'], 'history_page'),
            'completedThisWeek' => $request->user()->activeSchedules()->where('category', 'leisure')
                ->finished()->whereBetween('completed_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'weeklyLeisureMinutes' => (int) $leisureSchedules->sum('duration_minutes'),
        ]);
    }
}
