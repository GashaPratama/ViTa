<?php

namespace App\Http\Controllers;

use App\Models\ActiveSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function work(Request $request): View
    {
        $user = $request->user();
        $tasks = $user->workTasks()->latest()->orderByDesc('id')->get();
        $schedules = $user->activeSchedules()
            ->where('category', 'deep_work')
            ->with('gymRecommendation.workTask')
            ->orderByRaw("CASE day_of_week WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 ELSE 7 END")
            ->orderBy('start_time')
            ->get();
        $linkedTaskIds = $schedules
            ->pluck('gymRecommendation')
            ->filter(fn ($recommendation): bool => $recommendation !== null && $recommendation->user_id === $user->id)
            ->pluck('work_task_id')
            ->filter()
            ->unique();
        $totalValue = (int) $tasks->sum('economic_value');
        $totalHours = (float) $tasks->sum('estimated_hours');

        return view('work-schedules', [
            'workTasks' => $tasks,
            'workSchedules' => $schedules,
            'totalProjectValue' => $totalValue,
            'protectedIncome' => (int) $tasks->whereIn('status', ['pending', 'scheduled'])
                ->whereIn('id', $linkedTaskIds)
                ->sum('economic_value'),
            'productivityRate' => $totalHours > 0 ? (int) round($totalValue / $totalHours) : null,
        ]);
    }

    public function sport(Request $request): View
    {
        return view('sport-schedules', [
            'sportSchedules' => $request->user()->activeSchedules()
                ->where('category', 'gym')
                ->orderByRaw("CASE day_of_week WHEN 'Monday' THEN 1 WHEN 'Tuesday' THEN 2 WHEN 'Wednesday' THEN 3 WHEN 'Thursday' THEN 4 WHEN 'Friday' THEN 5 WHEN 'Saturday' THEN 6 ELSE 7 END")
                ->orderBy('start_time')
                ->get(),
            'assessment' => $request->user()->healthAssessments()->latest()->first(),
        ]);
    }

    public function complete(Request $request, ActiveSchedule $schedule): RedirectResponse
    {
        $schedule = $request->user()->activeSchedules()
            ->whereIn('category', ['gym', 'deep_work'])
            ->findOrFail($schedule->getKey());

        $schedule->update([
            'is_completed' => true,
            'completed_at' => now(),
        ]);

        return back()->with('status', $schedule->category === 'gym'
            ? 'Sesi olahraga ditandai selesai untuk minggu ini.'
            : 'Blok kerja ditandai selesai untuk minggu ini.');
    }
}
