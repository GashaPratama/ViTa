<?php

namespace App\Http\Controllers;

use App\Models\ActiveSchedule;
use App\Services\ActiveScheduleManager;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ActiveScheduleController extends Controller
{
    public function storeManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'activity_type' => ['required', 'in:work,study,leisure,personal,gym'],
            'day_of_week' => ['required', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'focus_area' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $start = CarbonImmutable::createFromFormat('H:i', $validated['start_time'], config('app.timezone'));
        $durationMinutes = 60;
        if (! empty($validated['end_time'])) {
            $end = CarbonImmutable::createFromFormat('H:i', $validated['end_time'], config('app.timezone'));
            $diff = $start->diffInMinutes($end, false);
            if ($diff <= 0) {
                $diff += 1440;
            }
            $durationMinutes = max(15, min(360, (int) $diff));
        }

        $category = match ($validated['activity_type']) {
            'gym' => 'gym',
            'leisure', 'personal' => 'leisure',
            default => 'deep_work',
        };

        $focusArea = trim((string) ($validated['focus_area'] ?? $validated['notes'] ?? ''));
        if ($focusArea === '' && $validated['activity_type'] === 'study') {
            $focusArea = 'Kuliah / Belajar';
        } elseif ($focusArea === '' && $validated['activity_type'] === 'personal') {
            $focusArea = 'Pribadi / Lainnya';
        }

        $user = $request->user();
        $user->activeSchedules()->create([
            'title' => trim($validated['title']),
            'category' => $category,
            'day_of_week' => $validated['day_of_week'],
            'start_time' => $validated['start_time'].':00',
            'duration_minutes' => $durationMinutes,
            'focus_area' => $focusArea !== '' ? $focusArea : null,
            'location' => isset($validated['location']) && trim((string) $validated['location']) !== ''
                ? trim((string) $validated['location'])
                : null,
            'is_completed' => false,
        ]);

        Cache::forget('vita:agent-context:'.$user->getKey());

        $label = $category === 'gym' ? 'Jadwal olahraga' : 'Aktivitas harian';

        return back()->with('status', "{$label} berhasil ditambahkan secara manual.");
    }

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
