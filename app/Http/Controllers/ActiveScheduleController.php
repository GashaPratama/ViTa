<?php

namespace App\Http\Controllers;

use App\Models\ActiveSchedule;
use App\Services\ActiveScheduleManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ActiveScheduleController extends Controller
{
    public function complete(
        Request $request,
        ActiveSchedule $schedule,
        ActiveScheduleManager $manager,
    ): JsonResponse|RedirectResponse {
        $owned = $request->user()->activeSchedules()->findOrFail($schedule->getKey());
        $validated = $request->validate([
            'health_note' => [$owned->category === 'gym' ? 'nullable' : 'prohibited', 'string', 'max:1000'],
        ]);
        $completed = $manager->complete($request->user(), $owned, $validated['health_note'] ?? null);
        $message = $completed->category === 'gym'
            ? 'Sesi olahraga selesai dan tersimpan di riwayat.'
            : 'Jadwal selesai dan tersimpan di riwayat.';

        return $this->response($request, $message);
    }

    public function reschedule(
        Request $request,
        ActiveSchedule $schedule,
        ActiveScheduleManager $manager,
    ): JsonResponse|RedirectResponse {
        $request->user()->activeSchedules()->findOrFail($schedule->getKey());
        $validated = $request->validate([
            'day_of_week' => ['required_without:schedule_date', 'nullable', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'schedule_date' => ['nullable', 'date', 'after_or_equal:today'],
            'start_time' => ['nullable', 'date_format:H:i'],
        ]);
        $rescheduled = $manager->reschedule(
            $request->user(),
            $schedule,
            $validated['day_of_week'] ?? null,
            $validated['schedule_date'] ?? null,
            $validated['start_time'] ?? null,
        );

        $dateText = $rescheduled->plannedOccurrence()->locale('id')->isoFormat('dddd, D MMMM');
        $timeText = $rescheduled->formattedTimeRange();

        return $this->response(
            $request,
            'Jadwal '.$rescheduled->title.' dipindahkan ke '.$dateText.($timeText ? ' • '.$timeText : '').'.',
        );
    }

    public function cancel(
        Request $request,
        ActiveSchedule $schedule,
        ActiveScheduleManager $manager,
    ): JsonResponse|RedirectResponse {
        $request->user()->activeSchedules()->findOrFail($schedule->getKey());
        $manager->cancel($request->user(), $schedule);

        return $this->response($request, 'Jadwal dibatalkan dan dihapus dari jadwal aktif.');
    }

    private function response(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return back()->with('status', $message);
    }
}
