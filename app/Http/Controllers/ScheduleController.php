<?php

namespace App\Http\Controllers;

use App\Models\ActiveSchedule;
use App\Services\WorkBalanceMetrics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function work(Request $request, WorkBalanceMetrics $metrics): View
    {
        $user = $request->user();
        $tasks = $user->workTasks()->orderByDeadline()->orderByDesc('id')->get();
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

    public function complete(Request $request, ActiveSchedule $schedule): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $owned = $user->activeSchedules()->whereIn('category', ['gym', 'deep_work'])->findOrFail($schedule->getKey());
        $validated = $request->validate([
            'health_note' => [$owned->category === 'gym' ? 'nullable' : 'prohibited', 'string', 'max:1000'],
        ]);
        $schedule = DB::transaction(function () use ($user, $owned, $validated): ActiveSchedule {
            $user->newQuery()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $current = $user->activeSchedules()->lockForUpdate()->findOrFail($owned->getKey());
            if ($current->is_completed || $current->completed_at !== null) {
                throw ValidationException::withMessages(['schedule' => 'Jadwal ini sudah selesai dan tersimpan di riwayat.']);
            }
            if ($current->missed_at !== null) {
                throw ValidationException::withMessages(['schedule' => 'Jadwal ini sudah terlewat dan tersimpan di riwayat.']);
            }
            if ($current->isMissedToday()) {
                throw ValidationException::withMessages(['schedule' => 'Jadwal hari ini sudah terlewat dan tidak dapat ditandai selesai.']);
            }
            $current->update([
                'is_completed' => true,
                'completed_at' => now(),
                'health_note' => $validated['health_note'] ?? null,
            ]);

            return $current;
        });

        $message = $schedule->category === 'gym'
            ? 'Sesi olahraga selesai dan tersimpan di riwayat.'
            : 'Blok kerja selesai dan tersimpan di riwayat.';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return back()->with('status', $message);
    }
}
