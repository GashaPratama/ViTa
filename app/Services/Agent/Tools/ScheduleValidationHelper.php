<?php

namespace App\Services\Agent\Tools;

use App\Models\GymRecommendation;
use App\Models\HealthProfile;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ScheduleValidationHelper
{
    private const MEAL_SLOT_DURATION_MINUTES = 15;

    public function normalizeTimeString(?string $time): ?string
    {
        if (! is_string($time) || trim($time) === '') {
            return null;
        }
        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)/', trim($time), $matches) === 1) {
            return sprintf('%02d:%02d', (int) $matches[1], (int) $matches[2]);
        }

        return null;
    }

    public function formatIndonesianTimeLabel(?string $time): string
    {
        $normalized = $this->normalizeTimeString($time);
        if ($normalized === null) {
            return '';
        }
        $hour = (int) substr($normalized, 0, 2);
        $minute = (int) substr($normalized, 0, 2) === 0 && substr($normalized, 3, 2) === '00' ? 0 : (int) substr($normalized, 3, 2);
        $period = match (true) {
            $hour < 11 => 'pagi',
            $hour < 15 => 'siang',
            $hour < 18 => 'sore',
            default => 'malam',
        };
        $hour12 = $hour % 12 === 0 ? 12 : $hour % 12;
        $spokenNumbers = [
            1 => 'satu', 2 => 'dua', 3 => 'tiga', 4 => 'empat', 5 => 'lima', 6 => 'enam',
            7 => 'tujuh', 8 => 'delapan', 9 => 'sembilan', 10 => 'sepuluh', 11 => 'sebelas', 12 => 'dua belas',
        ];
        $spokenHour = $spokenNumbers[$hour12] ?? (string) $hour12;
        $spokenMinute = $minute === 0 ? '' : ' lewat '.($minute === 30 ? 'tiga puluh' : ($minute === 15 ? 'lima belas' : $minute));

        return "{$normalized} {$period} (jam {$spokenHour}{$spokenMinute} {$period})";
    }

    public function formatIndonesianDuration(?int $minutes): string
    {
        if ($minutes === null || $minutes <= 0) {
            return '';
        }

        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;

        if ($hours > 0 && $remaining > 0) {
            return "{$hours} jam {$remaining} menit";
        }
        if ($hours > 0) {
            return "{$hours} jam";
        }

        return "{$remaining} menit";
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function normalizeScheduleArguments(array $arguments): array
    {
        foreach (['day_of_week' => 'new_day_of_week', 'start_time' => 'new_start_time', 'duration_minutes' => 'new_duration_minutes', 'ai_reasoning' => 'updated_reasoning'] as $field => $alias) {
            if (! isset($arguments[$field]) && isset($arguments[$alias])) {
                $arguments[$field] = $arguments[$alias];
            }
        }

        return $arguments;
    }

    /**
     * @param  array<string, mixed>  $updates
     */
    public function validateScheduleChanges(User $user, GymRecommendation $recommendation, array $updates): void
    {
        $day = $updates['day_of_week'] ?? $recommendation->day_of_week;
        $time = $updates['start_time'] ?? $recommendation->start_time;
        $duration = $updates['duration_minutes'] ?? $recommendation->duration_minutes;
        if (isset($updates['duration_minutes']) && in_array($recommendation->activity_category, ['gym', 'deep_work', 'leisure'], true) && $duration < 15) {
            throw ValidationException::withMessages(['duration_minutes' => 'Durasi olahraga atau kerja minimal 15 menit.']);
        }
        $normalizedNewTime = $time !== null ? substr($time, 0, 5) : null;
        $normalizedOldTime = $recommendation->start_time !== null ? substr($recommendation->start_time, 0, 5) : null;
        if ($time !== null && ($day !== $recommendation->day_of_week || $normalizedNewTime !== $normalizedOldTime
            || (int) $duration !== $recommendation->duration_minutes)) {
            $this->assertAvailableScheduleSlot(
                $user,
                $day,
                $time,
                (int) ($duration ?? 60),
                includePending: true,
                excludeActiveScheduleId: $recommendation->replaces_active_schedule_id,
                excludeRecommendationId: $recommendation->id,
                category: $recommendation->activity_category,
            );
        }
    }

    /**
     * @param  array<string, mixed>  $details
     * @param  list<string>  $userStatements
     */
    public function assertSportDetailsWereProvided(array $details, array $userStatements): void
    {
        foreach (['focus_area', 'location'] as $field) {
            $value = $details[$field] ?? null;
            if ($value === null) {
                continue;
            }

            $value = trim($value);
            $normalizedValue = (string) preg_replace('/\s+/', '', mb_strtolower($value));
            $wasProvided = $value !== '' && collect($userStatements)
                ->contains(function (string $statement) use ($value, $normalizedValue): bool {
                    if (mb_stripos($statement, $value) !== false) {
                        return true;
                    }

                    $normalizedStatement = (string) preg_replace('/\s+/', '', mb_strtolower($statement));

                    return $normalizedValue !== '' && str_contains($normalizedStatement, $normalizedValue);
                });
            if (! $wasProvided) {
                throw ValidationException::withMessages([
                    $field => 'Gunakan hanya detail yang disebut pengguna secara langsung; jika belum jelas, tanyakan dahulu.',
                ]);
            }
        }
    }

    /**
     * @param  list<string>  $days
     * @return list<array{type: string, day: string, message: string}>
     */
    public function evaluateBurnoutShield(
        HealthProfile $profile,
        ?int $fatigueScore,
        array $days,
        string $startTime,
        int $durationMinutes,
    ): array {
        $dayCodes = [
            'Monday' => 'Mon',
            'Tuesday' => 'Tue',
            'Wednesday' => 'Wed',
            'Thursday' => 'Thu',
            'Friday' => 'Fri',
            'Saturday' => 'Sat',
            'Sunday' => 'Sun',
        ];
        $dayLabels = [
            'Mon' => 'Senin',
            'Tue' => 'Selasa',
            'Wed' => 'Rabu',
            'Thu' => 'Kamis',
            'Fri' => 'Jumat',
            'Sat' => 'Sabtu',
            'Sun' => 'Minggu',
        ];
        $workDays = $profile->effectiveWorkDays();
        $startMinutes = $this->minutesAfterMidnight($startTime);
        $endMinutes = $startMinutes + $durationMinutes;
        $screenStart = $this->minutesAfterMidnight($profile->screen_start);
        $screenEnd = $this->minutesAfterMidnight($profile->screen_end);
        $warnings = [];

        foreach ($days as $day) {
            $dayCode = $dayCodes[$day] ?? $day;
            if (! in_array($dayCode, $workDays, true)) {
                $warnings[] = [
                    'type' => 'day_off',
                    'day' => $dayCode,
                    'message' => ($dayLabels[$dayCode] ?? $dayCode).' berada di luar hari kerja aktif profil.',
                ];
            }
            if ($startMinutes < $screenStart || $endMinutes > $screenEnd) {
                $warnings[] = [
                    'type' => 'outside_screen_time',
                    'day' => $dayCode,
                    'message' => sprintf(
                        'Slot %s–%s pada %s berada di luar jam kerja layar %s–%s.',
                        $startTime,
                        $this->formatMinutesAsTime($endMinutes),
                        $dayLabels[$dayCode] ?? $dayCode,
                        substr($profile->screen_start, 0, 5),
                        substr($profile->screen_end, 0, 5),
                    ),
                ];
            }
        }
        if ($fatigueScore !== null && $fatigueScore >= 70) {
            $warnings[] = [
                'type' => 'high_fatigue',
                'day' => '*',
                'message' => 'Skor kelelahan digital terbaru '.$fatigueScore.'/100 sudah tinggi.',
            ];
        }

        return $warnings;
    }

    /**
     * @param  list<string>  $requestedDays
     * @return array{day: string, start_time: string, duration_minutes: int}
     */
    public function suggestWorkSlot(User $user, HealthProfile $profile, array $requestedDays, int $durationMinutes): array
    {
        $orderedDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $dayCodes = [
            'Monday' => 'Mon',
            'Tuesday' => 'Tue',
            'Wednesday' => 'Wed',
            'Thursday' => 'Thu',
            'Friday' => 'Fri',
            'Saturday' => 'Sat',
            'Sunday' => 'Sun',
        ];
        $startIndex = array_search($requestedDays[0] ?? 'Monday', $orderedDays, true);
        $startIndex = $startIndex === false ? 0 : $startIndex;
        $workDays = $profile->effectiveWorkDays();
        $screenStart = $this->minutesAfterMidnight($profile->screen_start);
        $screenEnd = $this->minutesAfterMidnight($profile->screen_end);
        $windowEnd = $screenEnd > $screenStart ? $screenEnd : (24 * 60);
        $nowLocal = now(config('app.timezone'));
        $todayName = $nowLocal->format('l');
        $nowMinutes = ($nowLocal->hour * 60) + $nowLocal->minute;

        $fallbackDay = $orderedDays[$startIndex];
        for ($offset = 0; $offset < 7; $offset++) {
            $candidateDay = $orderedDays[($startIndex + $offset) % 7];
            if (! in_array($dayCodes[$candidateDay], $workDays, true)) {
                continue;
            }
            if ($fallbackDay === $orderedDays[$startIndex] && ! in_array($dayCodes[$fallbackDay], $workDays, true)) {
                $fallbackDay = $candidateDay;
            }

            $minStart = $candidateDay === $todayName
                ? max($screenStart, (int) (ceil(($nowMinutes + 15) / 15) * 15))
                : $screenStart;

            for ($candidateStart = $minStart; $candidateStart + $durationMinutes <= $windowEnd; $candidateStart += 15) {
                $candidateTime = $this->formatMinutesAsTime($candidateStart);
                if ($this->scheduleConflicts(
                    $user,
                    $candidateDay,
                    $candidateTime,
                    $durationMinutes,
                    includePending: true,
                    category: 'deep_work',
                ) === []) {
                    return [
                        'day' => $candidateDay,
                        'start_time' => $candidateTime,
                        'duration_minutes' => $durationMinutes,
                    ];
                }
            }
        }

        return [
            'day' => $fallbackDay,
            'start_time' => $this->formatMinutesAsTime($screenStart),
            'duration_minutes' => $durationMinutes,
        ];
    }

    public function hasBurnoutShieldWarning(User $user, GymRecommendation $recommendation): bool
    {
        if (str_contains($recommendation->ai_reasoning ?? '', '[Burnout Shield]')) {
            return true;
        }
        if ($recommendation->activity_category !== 'deep_work' || $recommendation->start_time === null) {
            return false;
        }
        $profile = $user->healthProfile;
        if ($profile === null) {
            return false;
        }

        return $this->evaluateBurnoutShield(
            $profile,
            null,
            [$recommendation->day_of_week],
            substr($recommendation->start_time, 0, 5),
            $recommendation->duration_minutes ?? 60,
        ) !== [];
    }

    public function looksLikeAcademicOrWorkActivity(string $title): bool
    {
        return preg_match(
            '/\b(alpro|algoritma|pemrograman|coding|ngoding|kuliah|matkul|mata\s+kuliah|tugas|pekerjaan|proyek|project|meeting|rapat|presentasi|ujian|live\s+coding|deep\s+work|belajar\s+(?:alpro|coding|pemrograman|algoritma|matkul))\b/iu',
            $title,
        ) === 1;
    }

    public function missingSportDetailsQuestion(GymRecommendation $recommendation): ?string
    {
        $isRunningOrWalking = preg_match('/\b(lari|running|jogging|jalan|walking)\b/iu', $recommendation->workout_type) === 1;
        $needsFocus = ! $isRunningOrWalking && blank($recommendation->focus_area);
        $needsLocation = blank($recommendation->location);

        if ($needsFocus && $needsLocation) {
            return 'Fokus latihan atau otot yang ingin dilatih apa, dan di mana lokasi latihannya?';
        }
        if ($needsFocus) {
            return 'Fokus latihan atau otot yang ingin dilatih apa?';
        }
        if ($needsLocation) {
            return $isRunningOrWalking
                ? 'Di mana lokasi atau rute yang ingin kamu gunakan?'
                : 'Di mana lokasi latihannya?';
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function conflictMessagesForRecommendation(User $user, GymRecommendation $recommendation): array
    {
        if ($recommendation->start_time === null) {
            return [];
        }

        return collect($this->scheduleConflicts(
            $user,
            $recommendation->day_of_week,
            $recommendation->start_time,
            $recommendation->duration_minutes ?? 60,
            includePending: true,
            excludeRecommendationId: $recommendation->id,
            category: $recommendation->activity_category,
        ))->map(fn (array $conflict): string => $this->formatScheduleConflict($conflict))
            ->unique()
            ->values()
            ->all();
    }

    public function assertAvailableScheduleSlot(
        User $user,
        string $dayOfWeek,
        string $startTime,
        int $durationMinutes,
        bool $includePending = false,
        ?int $excludeActiveScheduleId = null,
        ?int $excludeRecommendationId = null,
        ?string $category = null,
        bool $forceOverride = false,
    ): void {
        $profile = $user->healthProfile()->first();
        if ($profile !== null) {
            $this->assertScheduleWithinRoutineWindow($profile, $startTime, $durationMinutes);
        } else {
            $endMinutes = $this->minutesAfterMidnight($startTime) + $durationMinutes;
            if ($endMinutes > 24 * 60) {
                throw ValidationException::withMessages([
                    'start_time' => 'Jadwal tidak boleh melewati tengah malam.',
                ]);
            }
        }

        if ($forceOverride) {
            return;
        }

        $conflicts = $this->scheduleConflicts(
            $user,
            $dayOfWeek,
            $startTime,
            $durationMinutes,
            $includePending,
            $excludeActiveScheduleId,
            $excludeRecommendationId,
            $category,
        );
        if ($conflicts !== []) {
            throw ValidationException::withMessages([
                'start_time' => collect($conflicts)
                    ->map(fn (array $conflict): string => $this->formatScheduleConflict($conflict))
                    ->implode(' '),
            ]);
        }
    }

    public function assertScheduleWithinRoutineWindow(
        HealthProfile $profile,
        string $startTime,
        int $durationMinutes,
    ): void {
        $startMinutes = $this->minutesAfterMidnight($startTime);
        $endMinutes = $startMinutes + $durationMinutes;

        if ($endMinutes > 24 * 60) {
            throw ValidationException::withMessages([
                'start_time' => 'Jadwal tidak boleh melewati tengah malam.',
            ]);
        }

        $wakeMinutes = $this->minutesAfterMidnight($profile->wake_time);
        $sleepMinutes = $this->minutesAfterMidnight($profile->sleep_time);
        $routineEndMinutes = $sleepMinutes <= $wakeMinutes
            ? $sleepMinutes + (24 * 60)
            : $sleepMinutes;
        $normalizedStartMinutes = $startMinutes < $wakeMinutes
            ? $startMinutes + (24 * 60)
            : $startMinutes;

        if (
            $normalizedStartMinutes < $wakeMinutes
            || $normalizedStartMinutes + $durationMinutes > $routineEndMinutes
        ) {
            throw ValidationException::withMessages([
                'start_time' => 'Jadwal harus berada di antara waktu bangun dan tidur pengguna.',
            ]);
        }
    }

    /**
     * @return list<array{type: string, title: string, start_time: string, end_time: string}>
     */
    public function scheduleConflicts(
        User $user,
        string $dayOfWeek,
        string $startTime,
        int $durationMinutes,
        bool $includePending = false,
        ?int $excludeActiveScheduleId = null,
        ?int $excludeRecommendationId = null,
        ?string $category = null,
    ): array {
        $startMinutes = $this->minutesAfterMidnight($startTime);
        $endMinutes = $startMinutes + $durationMinutes;
        $conflicts = [];
        $profile = $user->healthProfile()->first();

        if ($profile !== null && $category !== 'meal_reminder') {
            $mealLabels = [
                'breakfast_time' => 'Sarapan',
                'lunch_time' => 'Makan siang',
                'dinner_time' => 'Makan malam',
            ];
            foreach ($mealLabels as $mealTimeField => $label) {
                $mealStart = $this->minutesAfterMidnight($profile->{$mealTimeField});
                $mealEnd = min($mealStart + self::MEAL_SLOT_DURATION_MINUTES, 24 * 60);

                if ($this->intervalsOverlap($startMinutes, $endMinutes, $mealStart, $mealEnd)) {
                    $conflicts[] = [
                        'type' => 'meal',
                        'title' => $label,
                        'start_time' => $this->formatMinutesAsTime($mealStart),
                        'end_time' => $this->formatMinutesAsTime($mealEnd),
                    ];
                }
            }
        }

        $activeSchedules = $user->activeSchedules()
            ->unfinished()
            ->where('day_of_week', $dayOfWeek)
            ->when($excludeActiveScheduleId !== null, fn ($query) => $query->where('id', '!=', $excludeActiveScheduleId))
            ->get(['title', 'start_time', 'duration_minutes']);

        foreach ($activeSchedules as $schedule) {
            if ($schedule->start_time === null) {
                continue;
            }
            $scheduleStart = $this->minutesAfterMidnight($schedule->start_time);
            $scheduleEnd = $scheduleStart + ($schedule->duration_minutes ?? 60);

            if ($this->intervalsOverlap($startMinutes, $endMinutes, $scheduleStart, $scheduleEnd)) {
                $conflicts[] = [
                    'type' => 'active_schedule',
                    'title' => $schedule->title,
                    'start_time' => $this->formatMinutesAsTime($scheduleStart),
                    'end_time' => $this->formatMinutesAsTime($scheduleEnd),
                ];
            }
        }

        if ($includePending) {
            $pending = $user->gymRecommendations()->where('status', 'pending')
                ->when($excludeRecommendationId !== null, fn ($query) => $query->where('id', '!=', $excludeRecommendationId))
                ->where('day_of_week', $dayOfWeek)
                ->get(['workout_type', 'start_time', 'duration_minutes']);
            foreach ($pending as $draft) {
                if ($draft->start_time === null) {
                    continue;
                }
                $draftStart = $this->minutesAfterMidnight($draft->start_time);
                if ($this->intervalsOverlap($startMinutes, $endMinutes, $draftStart, $draftStart + ($draft->duration_minutes ?? 60))) {
                    $conflicts[] = [
                        'type' => 'pending_draft',
                        'title' => $draft->workout_type,
                        'start_time' => $this->formatMinutesAsTime($draftStart),
                        'end_time' => $this->formatMinutesAsTime($draftStart + ($draft->duration_minutes ?? 60)),
                    ];
                }
            }
        }

        return $conflicts;
    }

    /**
     * @param  array{type: string, title: string, start_time: string, end_time: string, day_of_week?: string}  $conflict
     */
    public function formatScheduleConflict(array $conflict): string
    {
        $kind = match ($conflict['type']) {
            'meal' => 'kebiasaan makan',
            'pending_draft' => 'draf pending',
            default => 'agenda aktif',
        };

        return sprintf(
            'Beririsan dengan %s "%s" pukul %s–%s.',
            $kind,
            $conflict['title'],
            $conflict['start_time'],
            $conflict['end_time'],
        );
    }

    public function formatMinutesAsTime(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    public function intervalsOverlap(int $firstStart, int $firstEnd, int $secondStart, int $secondEnd): bool
    {
        return $firstStart < $secondEnd && $secondStart < $firstEnd;
    }

    public function minutesAfterMidnight(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return ($hour * 60) + $minute;
    }

    public function minutesBetween(string $start, string $end): int
    {
        $startMinutes = $this->minutesAfterMidnight($start);
        $endMinutes = $this->minutesAfterMidnight($end);
        $diff = $endMinutes - $startMinutes;

        return $diff < 0 ? $diff + 1440 : $diff;
    }
}
