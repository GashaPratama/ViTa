<?php

namespace App\Http\Controllers;

use App\Services\WorkBalanceMetrics;
use Illuminate\Http\RedirectResponse;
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
            ->whereIn('category', ['deep_work', 'leisure', 'eye_break'])
            ->unfinished()
            ->orderByRaw("CASE day_of_week WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 ELSE 7 END")
            ->orderBy('start_time')
            ->get();
        $todayKey = now(config('app.timezone'))->format('l');

        return view('work-schedules', [
            'workTasks' => $tasks,
            'workSchedules' => $schedules,
            'todayFocusMinutes' => (int) $schedules->where('category', 'deep_work')->where('day_of_week', $todayKey)->sum('duration_minutes'),
            'weeklyLeisureMinutes' => (int) $schedules->where('category', 'leisure')->sum('duration_minutes'),
            'activeRecoveryCount' => $user->activeSchedules()->where('category', 'gym')->unfinished()->count(),
            'workHistory' => $user->activeSchedules()->whereIn('category', ['deep_work', 'leisure', 'eye_break'])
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

    public function leisure(Request $request): RedirectResponse
    {
        return redirect()->route('schedules.work', ['category' => 'leisure']);
    }
}
