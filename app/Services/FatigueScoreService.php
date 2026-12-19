<?php

namespace App\Services;

use App\Models\ActiveSchedule;
use App\Models\HealthProfile;
use App\Models\User;

class FatigueScoreService
{
    /**
     * @return array{
     *     has_assessment: bool,
     *     base_score: int,
     *     work_load_delta: int,
     *     off_hours_delta: int,
     *     sport_recovery_delta: int,
     *     leisure_recovery_delta: int,
     *     score: int,
     *     status: string,
     *     color: string,
     *     text_class: string,
     *     micro_insight: string,
     *     breakdown: list<array{icon: string, label: string, delta: string, badge: string, detail: string}>
     * }
     */
    public function calculateForUser(User $user): array
    {
        $currentTime = now(config('app.timezone'));
        $today = $currentTime->format('l');
        $dayRange = [$currentTime->copy()->startOfDay(), $currentTime->copy()->endOfDay()];

        $profile = $user->relationLoaded('healthProfile')
            ? $user->healthProfile
            : $user->healthProfile()->first();

        $assessment = $user->relationLoaded('healthAssessments')
            ? $user->healthAssessments->sortByDesc('id')->first()
            : $user->healthAssessments()->latest()->first();

        $hasAssessment = $assessment !== null;
        $baseScore = $hasAssessment ? (int) $assessment->fatigue_score : 35;

        $dayCodes = [
            'Monday' => 'Mon',
            'Tuesday' => 'Tue',
            'Wednesday' => 'Wed',
            'Thursday' => 'Thu',
            'Friday' => 'Fri',
            'Saturday' => 'Sat',
            'Sunday' => 'Sun',
        ];
        $isWorkDay = true;
        if ($profile !== null) {
            $workDays = $profile->effectiveWorkDays();
            $todayCode = $dayCodes[$today] ?? $today;
            $isWorkDay = in_array($todayCode, $workDays, true);
        }

        $activeToday = $user->activeSchedules()
            ->unfinished()
            ->where('is_completed', false)
            ->where('day_of_week', $today)
            ->get()
            ->filter(fn (ActiveSchedule $schedule): bool => ! in_array($schedule->category, ['gym', 'deep_work', 'leisure'], true)
                || $schedule->plannedOccurrence()->isSameDay($currentTime));

        $completedToday = $user->activeSchedules()
            ->whereIn('category', ['gym', 'deep_work', 'leisure'])
            ->finished()
            ->whereBetween('completed_at', $dayRange)
            ->get();

        $workToday = $activeToday->where('category', 'deep_work')
            ->concat($completedToday->where('category', 'deep_work'))
            ->unique('id')
            ->values();

        $workMinutes = (int) $workToday->sum('duration_minutes');
        $workLoadDelta = (int) round(($workMinutes / 60) * 4);

        $offHoursCount = 0;
        if ($profile !== null) {
            $screenStart = $this->minutesAfterMidnight($profile->screen_start);
            $screenEnd = $this->minutesAfterMidnight($profile->screen_end);

            foreach ($workToday as $schedule) {
                if (! $isWorkDay) {
                    $offHoursCount++;
                    continue;
                }
                if ($schedule->start_time === null) {
                    continue;
                }

                $startMinutes = $this->minutesAfterMidnight($schedule->start_time);
                $endMinutes = $startMinutes + ($schedule->duration_minutes ?? 60);
                if ($this->isOutsideScreenWindow($startMinutes, $endMinutes, $screenStart, $screenEnd)) {
                    $offHoursCount++;
                }
            }
        }
        $offHoursDelta = $offHoursCount * 10;

        $sleepHours = $assessment?->sleep_hours !== null
            ? (float) $assessment->sleep_hours
            : ($profile !== null ? round($this->durationHours($profile->sleep_time, $profile->wake_time), 1) : null);
        $rawScreenHours = $assessment?->screen_hours !== null
            ? (float) $assessment->screen_hours
            : ($profile !== null ? round($this->durationHours($profile->screen_start, $profile->screen_end), 1) : null);

        if (! $isWorkDay) {
            if ($hasAssessment && $rawScreenHours !== null && $rawScreenHours > 8) {
                $baseScore = max(0, $baseScore - (int) round(($rawScreenHours - 8) * 4));
            }
            $screenHours = 0.0;
        } else {
            $screenHours = $rawScreenHours;
        }

        $completedSportCount = $completedToday->where('category', 'gym')->count();
        $completedLeisureCount = $completedToday->where('category', 'leisure')->count();
        $sportRecoveryDelta = -($completedSportCount * 8);
        $leisureRecoveryDelta = -($completedLeisureCount * 5);

        $score = (int) max(0, min(100, $baseScore + $workLoadDelta + $offHoursDelta + $sportRecoveryDelta + $leisureRecoveryDelta));

        [$status, $color, $textClass] = match (true) {
            $score < 50 => ['Aman · Energi Optimal', '#16A34A', 'text-success'],
            $score < 70 => ['Waspada · Mulai Lelah', '#D97706', 'text-warning'],
            default => ['Tinggi · Burnout Shield Aktif', '#E42313', 'text-danger'],
        };

        $microParts = [];
        if ($sleepHours !== null) {
            $microParts[] = 'Tidur '.$this->formatDecimal($sleepHours).' jam';
        }
        if ($screenHours !== null) {
            $microParts[] = $isWorkDay
                ? 'Aktivitas harian '.$this->formatDecimal($screenHours).' jam'
                : 'Aktivitas harian 0 jam (Hari libur)';
        }
        $microParts[] = ($completedSportCount + $completedLeisureCount).' pemulihan selesai';

        $baseDetail = ! $isWorkDay
            ? 'Hari libur (tidur '.$this->formatDecimal($sleepHours ?? 0).'j, aktivitas harian 0j).'
            : ($hasAssessment
                ? 'Health Assessment terbaru (tidur '.$this->formatDecimal($sleepHours ?? 0).'j, aktivitas harian '.$this->formatDecimal($screenHours ?? 0).'j).'
                : 'Skor awal default (belum ada Health Assessment).');

        $breakdown = [
            [
                'icon' => 'bi-clipboard2-pulse',
                'label' => 'Base Score Profil',
                'delta' => (string) $baseScore,
                'badge' => 'text-bg-light text-dark',
                'detail' => $baseDetail,
            ],
            [
                'icon' => 'bi-laptop',
                'label' => 'Beban Kerja Hari Ini',
                'delta' => $this->formatDelta($workLoadDelta),
                'badge' => $workLoadDelta > 0 ? 'text-bg-warning' : 'text-bg-light text-secondary',
                'detail' => $workToday->count().' sesi ('.intdiv($workMinutes, 60).'j '.($workMinutes % 60).'m · +4/jam).',
            ],
            [
                'icon' => 'bi-shield-exclamation',
                'label' => 'Luar Jam / Hari Libur',
                'delta' => $this->formatDelta($offHoursDelta),
                'badge' => $offHoursDelta > 0 ? 'text-bg-danger' : 'text-bg-light text-secondary',
                'detail' => $offHoursCount > 0
                    ? $offHoursCount.' sesi di luar jam kerja layar / hari kerja (+10/sesi).'
                    : 'Semua blok kerja berada di jam kerja normal.',
            ],
            [
                'icon' => 'bi-heart-pulse',
                'label' => 'Pemulihan Olahraga',
                'delta' => $this->formatDelta($sportRecoveryDelta),
                'badge' => $sportRecoveryDelta < 0 ? 'text-bg-success' : 'text-bg-light text-secondary',
                'detail' => $completedSportCount.' sesi olahraga selesai hari ini (-8/sesi).',
            ],
            [
                'icon' => 'bi-cup-hot',
                'label' => 'Pemulihan Santai',
                'delta' => $this->formatDelta($leisureRecoveryDelta),
                'badge' => $leisureRecoveryDelta < 0 ? 'text-bg-success' : 'text-bg-light text-secondary',
                'detail' => $completedLeisureCount.' sesi jadwal santai selesai hari ini (-5/sesi).',
            ],
        ];

        return [
            'has_assessment' => $hasAssessment,
            'base_score' => $baseScore,
            'work_load_delta' => $workLoadDelta,
            'off_hours_delta' => $offHoursDelta,
            'sport_recovery_delta' => $sportRecoveryDelta,
            'leisure_recovery_delta' => $leisureRecoveryDelta,
            'score' => $score,
            'status' => $status,
            'color' => $color,
            'text_class' => $textClass,
            'micro_insight' => implode(' · ', $microParts),
            'breakdown' => $breakdown,
        ];
    }

    private function formatDelta(int $delta): string
    {
        return $delta > 0 ? '+'.$delta : (string) $delta;
    }

    private function formatDecimal(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    }

    private function minutesAfterMidnight(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', substr($time, 0, 5)));

        return ($hour * 60) + $minute;
    }

    private function durationHours(string $start, string $end): float
    {
        $startMinutes = $this->minutesAfterMidnight($start);
        $endMinutes = $this->minutesAfterMidnight($end);
        if ($endMinutes < $startMinutes) {
            $endMinutes += 24 * 60;
        }

        return ($endMinutes - $startMinutes) / 60;
    }

    private function isOutsideScreenWindow(int $startMinutes, int $endMinutes, int $screenStart, int $screenEnd): bool
    {
        if ($screenEnd >= $screenStart) {
            return $startMinutes < $screenStart || $endMinutes > $screenEnd;
        }

        // Overnight screen-work window
        $normalizedEnd = $screenEnd + 1440;
        $normalizedStart = $startMinutes < $screenStart ? $startMinutes + 1440 : $startMinutes;
        $normalizedScheduleEnd = $normalizedStart + ($endMinutes - $startMinutes);

        return $normalizedStart < $screenStart || $normalizedScheduleEnd > $normalizedEnd;
    }
}
