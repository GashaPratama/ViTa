<?php

namespace App\Services;

use App\Models\ActiveSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ActiveScheduleManager
{
    public function complete(User $user, ActiveSchedule $schedule, ?string $healthNote = null): ActiveSchedule
    {
        return DB::transaction(function () use ($user, $schedule, $healthNote): ActiveSchedule {
            $this->lockUser($user);
            $current = $user->activeSchedules()->with('gymRecommendation')->lockForUpdate()->findOrFail($schedule->getKey());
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
                'health_note' => $healthNote,
            ]);

            $workTaskId = $current->category === 'deep_work'
                ? $current->gymRecommendation?->work_task_id
                : null;
            if ($workTaskId !== null) {
                $stillScheduled = $user->activeSchedules()
                    ->where('category', 'deep_work')
                    ->whereHas('gymRecommendation', fn ($query) => $query->where('work_task_id', $workTaskId))
                    ->unfinished()
                    ->exists();
                if (! $stillScheduled) {
                    $user->workTasks()->whereKey($workTaskId)->update(['status' => 'completed']);
                }
            }

            return $current;
        });
    }

    public function reschedule(
        User $user,
        ActiveSchedule $schedule,
        ?string $dayOfWeek,
        ?string $scheduleDate,
        ?string $startTime,
        bool $recurringWeekly = false,
    ): ActiveSchedule {
        return DB::transaction(function () use ($user, $schedule, $dayOfWeek, $scheduleDate, $startTime, $recurringWeekly): ActiveSchedule {
            $this->lockUser($user);
            $current = $user->activeSchedules()->lockForUpdate()->findOrFail($schedule->getKey());
            $resolvedDay = $dayOfWeek ?? $current->day_of_week;
            $resolvedTime = $startTime !== null && trim($startTime) !== '' ? $startTime : null;
            $occurrence = null;

            if (! $recurringWeekly) {
                $occurrenceTime = $resolvedTime ?? '23:59';
                $occurrence = $scheduleDate !== null
                    ? CarbonImmutable::parse($scheduleDate.' '.$occurrenceTime, config('app.timezone'))
                    : WeeklySchedule::nextOccurrence($resolvedDay, $occurrenceTime);

                if ($occurrence->lessThanOrEqualTo(now(config('app.timezone')))) {
                    throw ValidationException::withMessages([
                        'schedule_date' => 'Pilih tanggal dan jam yang masih akan datang.',
                    ]);
                }

                $resolvedDay = $scheduleDate !== null ? $occurrence->format('l') : $resolvedDay;
            }

            $current->update([
                'day_of_week' => $resolvedDay,
                'start_time' => $resolvedTime,
                'scheduled_at' => $occurrence,
                'is_completed' => false,
                'completed_at' => null,
                'missed_at' => null,
            ]);

            return $current->refresh();
        });
    }

    public function cancel(User $user, ActiveSchedule $schedule): ActiveSchedule
    {
        return DB::transaction(function () use ($user, $schedule): ActiveSchedule {
            $this->lockUser($user);
            $current = $user->activeSchedules()->with('gymRecommendation')->lockForUpdate()->findOrFail($schedule->getKey());
            $workTaskId = $current->category === 'deep_work'
                ? $current->gymRecommendation?->work_task_id
                : null;
            $current->delete();

            if ($workTaskId !== null) {
                $stillScheduled = $user->activeSchedules()
                    ->where('category', 'deep_work')
                    ->whereHas('gymRecommendation', fn ($query) => $query->where('work_task_id', $workTaskId))
                    ->unfinished()
                    ->exists();
                if (! $stillScheduled) {
                    $user->workTasks()->whereKey($workTaskId)->where('status', 'scheduled')->update(['status' => 'pending']);
                }
            }

            return $current;
        });
    }

    private function lockUser(User $user): void
    {
        User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
    }
}
