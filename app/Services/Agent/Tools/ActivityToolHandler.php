<?php

namespace App\Services\Agent\Tools;

use App\Models\ActiveSchedule;
use App\Models\GymRecommendation;
use App\Models\User;
use App\Models\WorkTask;
use App\Services\ActiveScheduleManager;
use App\Services\FatigueScoreService;
use App\Services\WeeklySchedule;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ActivityToolHandler
{
    public function __construct(
        private ActiveScheduleManager $activeScheduleManager,
        private FatigueScoreService $fatigueScoreService,
        private ScheduleValidationHelper $scheduleValidation,
    ) {}

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function requestFileUpload(array $arguments): array
    {
        $validated = Validator::make($arguments, [
            'file_type' => ['nullable', 'in:pdf,image,any'],
            'purpose' => ['nullable', 'string', 'max:300'],
        ])->validate();

        return [
            'status' => 'awaiting_file',
            'open_file_dropzone' => true,
            'file_type' => $validated['file_type'] ?? 'any',
            'purpose' => $validated['purpose'] ?? null,
            'message' => 'Kotak unggah file sudah dibuka di dalam modal VITA Assistant. Silakan lepas file atau foto di kotak tersebut.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatActiveScheduleForAi(ActiveSchedule $schedule, CarbonInterface $now): array
    {
        $tz = config('app.timezone');
        $occurrence = $schedule->plannedOccurrence()->timezone($tz);
        $diffMinutes = $now->diffInMinutes($occurrence, false);

        $hasStartTime = $schedule->start_time !== null && trim($schedule->start_time) !== '';
        $startHm = $hasStartTime ? $occurrence->format('H:i') : null;
        $endHm = ($hasStartTime && $schedule->duration_minutes)
            ? $occurrence->addMinutes($schedule->duration_minutes)->format('H:i')
            : null;
        $timeRange = $schedule->formattedTimeRange();

        return [
            ...$schedule->toArray(),
            'scheduled_at' => $schedule->scheduled_at?->timezone($tz)->format('Y-m-d H:i'),
            'schedule_date' => $occurrence->toDateString(),
            'jam_lokal' => $startHm,
            'jam_selesai' => $endHm,
            'rentang_waktu' => $timeRange,
            'durasi_terbaca' => $this->scheduleValidation->formatIndonesianDuration($schedule->duration_minutes),
            'waktu_indonesian' => $startHm !== null ? $this->scheduleValidation->formatIndonesianTimeLabel($startHm) : 'belum ada jam',
            'status_waktu' => ! $hasStartTime || $diffMinutes >= 0 ? 'akan_datang' : 'sudah_lewat',
            'selisih_menit' => $diffMinutes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getAllUserSchedules(User $user): array
    {
        $now = now(config('app.timezone'));

        return [
            'pending_recommendations' => $user->gymRecommendations()->where('status', 'pending')
                ->get(['id', 'replaces_active_schedule_id', 'day_of_week', 'start_time', 'duration_minutes', 'workout_type', 'activity_category', 'focus_area', 'location', 'ai_reasoning'])
                ->map(fn (GymRecommendation $rec): array => [
                    ...$rec->toArray(),
                    'rentang_waktu' => $rec->formattedTimeRange(),
                    'durasi_terbaca' => $this->scheduleValidation->formatIndonesianDuration($rec->duration_minutes),
                ])
                ->all(),
            'active_schedules' => $user->activeSchedules()
                ->unfinished()
                ->get(['id', 'gym_recommendation_id', 'title', 'day_of_week', 'scheduled_at', 'start_time', 'duration_minutes', 'category', 'focus_area', 'location', 'is_completed'])
                ->map(fn (ActiveSchedule $schedule): array => $this->formatActiveScheduleForAi($schedule, $now))
                ->all(),
        ];
    }

    /**
     * @return array{
     *     tasks: list<array{id: int, title: string, estimated_hours: float, priority: string, deadline_date: ?string, deadline_time: ?string}>,
     *     total_pending_tasks: int,
     *     total_estimated_hours: float
     * }
     */
    public function getPendingWorkTasks(User $user): array
    {
        $tasks = $user->workTasks()
            ->where('status', 'pending')
            ->orderByDeadline()
            ->orderByRaw("CASE priority WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->get([
                'id',
                'title',
                'estimated_hours',
                'priority',
                'deadline_date',
                'deadline_time',
            ]);

        return [
            'tasks' => $tasks->map(fn (WorkTask $task): array => $this->workTaskContext($task))->all(),
            'total_pending_tasks' => $tasks->count(),
            'total_estimated_hours' => round(
                $tasks->sum(fn (WorkTask $task): float => (float) $task->estimated_hours),
                1,
            ),
        ];
    }

    /**
     * @return array{id: int, title: string, estimated_hours: float, priority: string, deadline_date: ?string, deadline_time: ?string}
     */
    public function workTaskContext(WorkTask $task): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'estimated_hours' => (float) $task->estimated_hours,
            'priority' => $task->priority,
            'deadline_date' => $task->deadline_date?->toDateString(),
            'deadline_time' => $task->deadline_time === null ? null : substr((string) $task->deadline_time, 0, 5),
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function completeActiveSchedule(User $user, array $arguments): array
    {
        $validated = Validator::make($arguments, [
            'schedule_id' => ['required', 'integer', 'min:1'],
        ])->validate();
        $schedule = $user->activeSchedules()->find($validated['schedule_id']);
        if ($schedule === null) {
            throw ValidationException::withMessages(['schedule_id' => 'Jadwal aktif tidak ditemukan.']);
        }

        $completed = $this->activeScheduleManager->complete($user, $schedule);

        return [
            'status' => 'completed',
            'schedule_id' => $completed->id,
            'title' => $completed->title,
            'message' => $completed->title.' ditandai selesai.',
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function deletePendingWorkTasks(User $user, array $arguments): array
    {
        $validated = Validator::make($arguments, [
            'delete_all' => ['sometimes', 'boolean'],
            'work_task_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'task_title' => ['sometimes', 'nullable', 'string', 'max:255'],
        ])->validate();

        $query = $user->workTasks()->where('status', 'pending')->orderBy('id');
        if (! empty($validated['work_task_id'])) {
            $tasks = $query->whereKey((int) $validated['work_task_id'])->get();
        } elseif (! empty($validated['task_title'])) {
            $title = mb_strtolower(trim((string) $validated['task_title']));
            $tasks = $query->whereRaw('LOWER(title) LIKE ?', ['%'.$title.'%'])->get();
        } else {
            $tasks = $query->get();
            if ($tasks->count() > 1 && empty($validated['delete_all'])) {
                return [
                    'status' => 'clarification_needed',
                    'pending_count' => $tasks->count(),
                    'pending_items' => $tasks->map(fn (WorkTask $task): array => [
                        'id' => $task->id,
                        'title' => $task->title,
                        'estimated_hours' => (float) $task->estimated_hours,
                    ])->all(),
                    'message' => 'Ada beberapa tugas di Jadwal Kerja Pending. Sebutkan tugas mana yang ingin dihapus atau konfirmasi untuk menghapus semuanya.',
                ];
            }
        }

        if ($tasks->isEmpty()) {
            return [
                'status' => 'empty',
                'deleted_count' => 0,
                'message' => 'Tidak ada tugas yang menunggu di Jadwal Kerja Pending.',
            ];
        }

        $deletedTitles = [];
        foreach ($tasks as $task) {
            $deletedTitles[] = $task->title;
            $task->delete();
        }

        Cache::forget('vita:agent-context:'.$user->getKey());

        return [
            'status' => 'deleted',
            'deleted_count' => count($deletedTitles),
            'deleted_titles' => $deletedTitles,
            'message' => count($deletedTitles).' tugas di Jadwal Kerja Pending berhasil dihapus.',
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function rescheduleActiveSchedule(User $user, array $arguments): array
    {
        $validated = Validator::make($arguments, [
            'schedule_id' => ['required', 'integer', 'min:1'],
            'new_day' => ['nullable', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'new_date' => ['nullable', 'date', 'after_or_equal:today'],
            'new_start_time' => ['nullable', 'date_format:H:i'],
            'recurring_weekly' => ['nullable', 'boolean'],
        ])->validate();
        $schedule = $user->activeSchedules()->find($validated['schedule_id']);
        if ($schedule === null) {
            throw ValidationException::withMessages(['schedule_id' => 'Jadwal aktif tidak ditemukan.']);
        }

        $recurringWeekly = (bool) ($validated['recurring_weekly'] ?? false);
        $newDate = $validated['new_date'] ?? null;
        $startTime = $validated['new_start_time'] ?? ($schedule->start_time !== null ? substr($schedule->start_time, 0, 5) : null);
        $dayOfWeek = $validated['new_day'] ?? ($newDate === null ? $schedule->day_of_week : null);

        $rescheduled = $this->activeScheduleManager->reschedule(
            $user,
            $schedule,
            $dayOfWeek,
            $newDate,
            $startTime,
            $recurringWeekly,
        );

        Cache::forget("vita:agent-context:{$user->id}");

        $rescheduledStart = $rescheduled->start_time !== null ? substr($rescheduled->start_time, 0, 5) : null;
        $dayLabel = $rescheduled->plannedOccurrence()->locale('id')->isoFormat('dddd');
        $message = $recurringWeekly
            ? "Jadwal '{$rescheduled->title}' berhasil diubah menjadi rutin setiap minggu ({$dayLabel}".($rescheduledStart !== null ? " pukul {$rescheduledStart}" : '').').'
            : $rescheduled->title.' dipindahkan ke '.$rescheduled->plannedOccurrence()->locale('id')->isoFormat('dddd, D MMMM HH:mm').'.';

        return [
            'status' => 'active',
            'schedule_id' => $rescheduled->id,
            'title' => $rescheduled->title,
            'day_of_week' => $rescheduled->day_of_week,
            'schedule_date' => $rescheduled->scheduled_at?->toDateString(),
            'start_time' => $rescheduledStart,
            'recurring_weekly' => $rescheduled->scheduled_at === null,
            'schedule_updated' => true,
            'message' => $message,
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function cancelActiveSchedule(User $user, array $arguments): array
    {
        $validated = Validator::make($arguments, [
            'schedule_id' => ['required', 'integer', 'min:1'],
        ])->validate();
        $schedule = $user->activeSchedules()->find($validated['schedule_id']);
        if ($schedule === null) {
            throw ValidationException::withMessages(['schedule_id' => 'Jadwal aktif tidak ditemukan.']);
        }
        $title = $schedule->title;
        $this->activeScheduleManager->cancel($user, $schedule);

        return [
            'status' => 'cancelled',
            'schedule_id' => $schedule->id,
            'title' => $title,
            'message' => $title.' dibatalkan dan dihapus dari jadwal aktif.',
        ];
    }

    /**
     * @param  array{day_of_week: string, start_time?: ?string, duration_minutes?: ?int}  $input
     */
    public function scheduleWorkTaskDirectly(User $user, WorkTask $task, array $input): ActiveSchedule
    {
        return DB::transaction(function () use ($user, $task, $input): ActiveSchedule {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            $startTime = isset($input['start_time']) && trim((string) $input['start_time']) !== ''
                ? $input['start_time']
                : null;
            $durationMinutes = isset($input['duration_minutes']) && $input['duration_minutes'] !== ''
                ? (int) $input['duration_minutes']
                : null;

            if ($startTime !== null) {
                $this->scheduleValidation->assertAvailableScheduleSlot(
                    $user,
                    $input['day_of_week'],
                    $startTime,
                    $durationMinutes ?? 60,
                    category: 'deep_work',
                    forceOverride: true,
                );
            }

            $recommendation = $user->gymRecommendations()->create([
                'work_task_id' => $task->id,
                'activity_category' => 'deep_work',
                'workout_type' => $task->title,
                'day_of_week' => $input['day_of_week'],
                'start_time' => $startTime,
                'duration_minutes' => $durationMinutes,
                'ai_reasoning' => 'Dijadwalkan langsung oleh pengguna dari Tugas & Aktivitas Pending.',
                'status' => 'approved',
                'reviewed_at' => now(),
            ]);

            $active = $recommendation->activeSchedule()->create([
                'user_id' => $user->id,
                'title' => $task->title,
                'day_of_week' => $input['day_of_week'],
                'start_time' => $startTime,
                'duration_minutes' => $durationMinutes,
                'category' => 'deep_work',
                'is_completed' => false,
                'completed_at' => null,
                'scheduled_at' => WeeklySchedule::nextOccurrence($input['day_of_week'], $startTime),
            ]);

            $user->workTasks()->whereKey($task->id)->update(['status' => 'scheduled']);
            Cache::forget('vita:agent-context:'.$user->getKey());

            return $active;
        });
    }

    /**
     * @param  array{day_of_week: string, start_time: string, duration_minutes: int, force_override?: bool}  $input
     * @return array<string, mixed>
     */
    public function draftWorkScheduleForTask(User $user, WorkTask $task, array $input): array
    {
        $arguments = [
            'work_task_id' => $task->id,
            'priority' => $task->priority ?: 'medium',
            'days' => [$input['day_of_week']],
            'start_time' => $input['start_time'],
            'duration_minutes' => (int) $input['duration_minutes'],
            'ai_reasoning' => 'Dijadwalkan langsung dari Daftar Tugas Kerja untuk tugas "'.$task->title.'".',
            'force_override' => (bool) ($input['force_override'] ?? false),
        ];

        $statements = ! empty($input['force_override']) ? ['tetap buat'] : [];
        $result = $this->draftSchedule($user, $arguments, 'deep_work', $statements);
        Cache::forget('vita:agent-context:'.$user->getKey());

        return $result;
    }

    /**
     * @param  array<string, mixed>  $schedule
     * @return array<string, mixed>
     */
    public function resolveBurnoutShield(User $user, array $schedule, string $mode, bool $skipRecoveryBreak = false): array
    {
        $isSuggested = $mode === 'suggested';
        $day = $isSuggested ? $schedule['suggested_day'] : $schedule['day_of_week'];
        $startTime = $isSuggested ? $schedule['suggested_time'] : $schedule['start_time'];

        $originalTime = substr((string) ($schedule['start_time'] ?? ''), 0, 5);
        $resolvedReason = $isSuggested
            ? "Dipindahkan dari pukul {$originalTime} ke {$startTime} agar durasi tidur malam tetap terjaga dan performa fokus esok hari terhindar dari risiko burnout."
            : ($skipRecoveryBreak
                ? 'Dipertahankan di luar jam aktivitas atas konfirmasi pengguna tanpa jeda pemulihan; pastikan istirahat cukup setelahnya agar skor kelelahan tetap terkendali.'
                : 'Dipertahankan di luar jam aktivitas karena mendesak; disisipkan jeda pemulihan 15 menit untuk meredam lonjakan kelelahan digital dan menjaga kualitas tidur.');

        return $this->draftSchedule(
            $user,
            [
                'title' => $schedule['title'],
                'days' => [$day],
                'start_time' => $startTime,
                'duration_minutes' => $schedule['duration_minutes'],
                'priority' => 'high',
                'ai_reasoning' => $resolvedReason,
                'force_override' => true,
            ],
            'deep_work',
            ['Lanjutkan karena jadwal ini mendesak.'],
            bypassBurnoutShieldWarning: $isSuggested,
            skipRecoveryBreak: $skipRecoveryBreak,
        );
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @param  list<string>  $userStatements
     * @return array<string, mixed>
     */
    public function draftSchedule(
        User $user,
        array $arguments,
        string $category,
        array $userStatements = [],
        bool $isInitialPersonalization = false,
        bool $bypassBurnoutShieldWarning = false,
        bool $skipRecoveryBreak = false,
    ): array {
        $arguments = $this->scheduleValidation->normalizeScheduleArguments($arguments);
        $defaultDuration = $category === 'deep_work' && ! isset($arguments['duration_minutes']);
        $defaultPriority = $category === 'deep_work' && ! isset($arguments['priority']);
        $dayNames = [
            'mon' => 'Monday', 'monday' => 'Monday', 'senin' => 'Monday',
            'tue' => 'Tuesday', 'tuesday' => 'Tuesday', 'selasa' => 'Tuesday',
            'wed' => 'Wednesday', 'wednesday' => 'Wednesday', 'rabu' => 'Wednesday',
            'thu' => 'Thursday', 'thursday' => 'Thursday', 'kamis' => 'Thursday',
            'fri' => 'Friday', 'friday' => 'Friday', 'jumat' => 'Friday', "jum'at" => 'Friday',
            'sat' => 'Saturday', 'saturday' => 'Saturday', 'sabtu' => 'Saturday',
            'sun' => 'Sunday', 'sunday' => 'Sunday', 'minggu' => 'Sunday',
        ];
        if (! isset($arguments['days']) && is_string($arguments['day_of_week'] ?? null)) {
            $arguments['days'] = [$arguments['day_of_week']];
        }
        if (isset($arguments['days']) && is_array($arguments['days'])) {
            $arguments['days'] = array_values(array_map(
                fn (mixed $day): mixed => is_string($day)
                    ? ($dayNames[mb_strtolower(trim($day))] ?? trim($day))
                    : $day,
                $arguments['days'],
            ));
        }
        if ($category === 'deep_work') {
            $arguments['priority'] ??= 'high';
            if (empty($arguments['work_task_id']) && ! empty($arguments['title']) && is_string($arguments['title'])) {
                $matchedTask = $user->workTasks()
                    ->where('status', 'pending')
                    ->whereRaw('LOWER(title) = ?', [mb_strtolower(trim($arguments['title']))])
                    ->first();
                if ($matchedTask !== null) {
                    $arguments['work_task_id'] = $matchedTask->id;
                }
            }
        }

        $validated = Validator::make($arguments, [
            'activity_category' => ['sometimes', 'in:'.$category],
            'work_task_id' => $category === 'deep_work' ? ['sometimes', 'required', 'integer', 'min:1'] : ['prohibited'],
            'title' => [$category === 'deep_work' ? 'required_without:work_task_id' : 'prohibited', 'string', 'max:120'],
            'priority' => [$category === 'deep_work' ? 'required' : 'prohibited', 'in:low,medium,high'],
            'focus_area' => [$category === 'gym' ? 'sometimes' : 'prohibited', 'nullable', 'string', 'max:255'],
            'location' => [in_array($category, ['gym', 'leisure'], true) ? 'sometimes' : 'prohibited', 'nullable', 'string', 'max:255'],
            'days' => ['required', 'array', 'min:1', 'max:7'],
            'days.*' => ['required', 'string', 'distinct', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', 'between:15,180'],
            'workout_type' => [$category === 'deep_work' ? 'sometimes' : 'required', 'required', 'string', 'max:120'],
            'ai_reasoning' => ['required', 'string', 'max:2000'],
            'force_override' => ['sometimes', 'boolean'],
        ])->validate();
        if ($category === 'gym' && $this->scheduleValidation->looksLikeAcademicOrWorkActivity($validated['workout_type'])) {
            throw ValidationException::withMessages([
                'workout_type' => 'Aktivitas akademik atau pekerjaan tidak boleh dibuat sebagai olahraga. Gunakan draft_work_schedule dengan judul tugas yang sesuai.',
            ]);
        }
        $latestStatement = $userStatements === [] ? '' : $userStatements[array_key_last($userStatements)];
        $requestsEveryDay = preg_match('/\b(setiap|tiap)\s+hari\b/iu', $latestStatement) === 1;
        if ($requestsEveryDay) {
            $allDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            if (array_diff($allDays, $validated['days']) !== [] || count($validated['days']) !== 7) {
                throw ValidationException::withMessages([
                    'days' => 'Permintaan setiap hari harus menggunakan ketujuh hari Mon sampai Sun dalam satu draf rangkaian.',
                ]);
            }
        } elseif (
            preg_match('/\bbesok\b/iu', $latestStatement) === 1
            && preg_match('/\b(lusa|senin|selasa|rabu|kamis|jumat|jum\'at|sabtu|minggu|monday|tuesday|wednesday|thursday|friday|saturday|sunday)\b/iu', $latestStatement) !== 1
        ) {
            $validated['days'] = [now(config('app.timezone'))->addDay()->format('l')];
        }
        $explicitOverrideConfirmation = preg_match(
            '/\b(gpp|gapapa|gak\s*masalah|ga\s+masalah|nggak\s+masalah|tidak\s+masalah|ga\s*papa|nggak\s*papa|tidak\s+apa(?:-|\s+)apa|tetap\s+buat|tetep\s+buat|buat\s+(?:saja|aja)|lembur\s+hari\s+ini|lanjut(?:in|kan)?|setuju|tidak\s+bisa\s+digeser|tidak\s+dapat\s+digeser|jadwal\s+wajib|wajib|(?:kuliah|meeting)\s+(?:bersifat\s+)?tetap)\b/iu',
            $latestStatement,
        ) === 1;
        $hasPendingOverride = Cache::has('vita:pending_override:'.$user->getKey());
        $shortPendingConfirmation = $hasPendingOverride
            && preg_match('/^(?:iya|ya|oke|ok|gas)[.!?\s]*$/iu', trim($latestStatement)) === 1;
        $confirmedOverride = $explicitOverrideConfirmation || $shortPendingConfirmation;
        $forceOverrideRequested = (bool) ($validated['force_override'] ?? false);
        if ($forceOverrideRequested && ! $confirmedOverride) {
            throw ValidationException::withMessages([
                'force_override' => 'Force override hanya boleh digunakan setelah pengguna mengonfirmasi tetap memakai jam yang bentrok.',
            ]);
        }
        $forceOverride = $forceOverrideRequested || ($hasPendingOverride && $confirmedOverride);

        $currentTime = now(config('app.timezone'));
        $validatedStartTime = $validated['start_time'] ?? null;
        $validatedDuration = isset($validated['duration_minutes']) ? (int) $validated['duration_minutes'] : null;
        if ($isInitialPersonalization && $validatedStartTime !== null && in_array($currentTime->format('l'), $validated['days'], true)
            && $validatedStartTime <= $currentTime->format('H:i')) {
            throw ValidationException::withMessages([
                'start_time' => 'Waktu hari ini sudah lewat. Pilih jam yang masih akan datang atau hari lain, lalu coba lagi.',
            ]);
        }

        $this->scheduleValidation->assertSportDetailsWereProvided($validated, $userStatements);

        return DB::transaction(function () use ($user, $validated, $validatedStartTime, $validatedDuration, $category, $defaultDuration, $defaultPriority, $forceOverride, $bypassBurnoutShieldWarning, $skipRecoveryBreak): array {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $profile = $user->healthProfile()->first();
            if ($profile === null) {
                throw ValidationException::withMessages([
                    'profile' => 'Lengkapi profil kesehatan agar waktu makan dan istirahat dapat diperiksa.',
                ]);
            }
            $effectiveDuration = $validatedDuration ?? 60;
            $burnoutWarnings = ($category === 'deep_work' && $validatedStartTime !== null)
                ? $this->scheduleValidation->evaluateBurnoutShield(
                    $profile,
                    $this->fatigueScoreService->calculateForUser($user)['score'],
                    $validated['days'],
                    $validatedStartTime,
                    $effectiveDuration,
                )
                : [];
            if ($bypassBurnoutShieldWarning) {
                $burnoutWarnings = [];
            }
            if ($burnoutWarnings !== [] && ! $forceOverride) {
                $suggestedSlot = $this->scheduleValidation->suggestWorkSlot($user, $profile, $validated['days'], $effectiveDuration);
                $fullDaysByCode = [
                    'Mon' => 'Monday',
                    'Tue' => 'Tuesday',
                    'Wed' => 'Wednesday',
                    'Thu' => 'Thursday',
                    'Fri' => 'Friday',
                    'Sat' => 'Saturday',
                    'Sun' => 'Sunday',
                ];
                $warningDayCode = collect($burnoutWarnings)->firstWhere('type', 'outside_screen_time')
                    ?? collect($burnoutWarnings)->firstWhere('type', 'day_off');
                $warningDay = $fullDaysByCode[$warningDayCode['day'] ?? null] ?? ($validated['days'][0] ?? 'Monday');
                $requestedTitle = $validated['title'] ?? $validated['workout_type'] ?? null;
                if ($requestedTitle === null && isset($validated['work_task_id'])) {
                    $requestedTitle = $user->workTasks()->whereKey($validated['work_task_id'])->value('title');
                }
                $warningType = match (true) {
                    collect($burnoutWarnings)->contains('type', 'outside_screen_time') => 'Peringatan Burnout Shield: Di Luar Jam Kerja',
                    collect($burnoutWarnings)->contains('type', 'day_off') => 'Peringatan Burnout Shield: Hari Libur',
                    default => 'Peringatan Burnout Shield: Kelelahan Digital Tinggi',
                };
                $warningMessage = collect($burnoutWarnings)->pluck('message')->implode(' ')
                    .' Jika dilanjutkan, VITA otomatis menyisipkan jeda pemulihan 15 menit setelah blok kerja.';
                $burnoutShieldPrompt = [
                    'title' => $requestedTitle ?? 'Blok Kerja',
                    'day_of_week' => $warningDay,
                    'start_time' => $validated['start_time'],
                    'duration_minutes' => $effectiveDuration,
                    'category' => 'deep_work',
                    'warning_title' => $warningType,
                    'warning_message' => $warningMessage,
                    'suggested_day' => $suggestedSlot['day'],
                    'suggested_time' => $suggestedSlot['start_time'],
                ];

                return [
                    'status' => 'burnout_shield_warning',
                    'warnings' => $burnoutWarnings,
                    'suggested_slot' => $suggestedSlot,
                    'burnout_shield_prompt' => $burnoutShieldPrompt,
                    'force_override' => false,
                    'message' => 'Burnout Shield mendeteksi risiko: '.collect($burnoutWarnings)->pluck('message')->implode(' ').' Draf belum dibuat. Pindahkan ke slot kerja normal atau konfirmasi jika jadwal ini benar-benar mendesak.',
                ];
            }
            $conflicts = [];
            if ($validatedStartTime !== null) {
                foreach ($validated['days'] as $dayOfWeek) {
                    $this->scheduleValidation->assertScheduleWithinRoutineWindow(
                        $profile,
                        $validatedStartTime,
                        $effectiveDuration,
                    );
                    foreach ($this->scheduleValidation->scheduleConflicts(
                        $user,
                        $dayOfWeek,
                        $validatedStartTime,
                        $effectiveDuration,
                        includePending: true,
                        category: $category,
                    ) as $conflict) {
                        $conflicts[] = ['day_of_week' => $dayOfWeek, ...$conflict];
                    }
                }
            }
            if ($conflicts !== [] && ! $forceOverride) {
                $conflictMessages = collect($conflicts)
                    ->map(fn (array $conflict): string => $this->scheduleValidation->formatScheduleConflict($conflict))
                    ->unique()
                    ->implode(' ');

                return [
                    'status' => 'conflict',
                    'conflicts' => $conflicts,
                    'force_override' => false,
                    'message' => $conflictMessages.' Draf belum dibuat. Konfirmasi jika slot tetap diperlukan sebagai jadwal wajib, atau pilih waktu lain dan geser agenda fleksibel.',
                ];
            }

            $task = null;
            $taskCreated = false;
            if ($category === 'deep_work') {
                if (isset($validated['work_task_id'])) {
                    $task = $user->workTasks()->where('status', 'pending')
                        ->lockForUpdate()->find($validated['work_task_id']);
                    if ($task === null) {
                        throw ValidationException::withMessages([
                            'work_task_id' => 'Tugas pending tidak ditemukan.',
                        ]);
                    }
                } else {
                    $matches = $user->workTasks()->where('status', 'pending')
                        ->where('title', $validated['title'])->lockForUpdate()->limit(2)->get();
                    if ($matches->count() > 1) {
                        throw ValidationException::withMessages([
                            'title' => 'Ada beberapa tugas pending dengan judul ini. Minta pengguna menentukan tugas yang dimaksud.',
                        ]);
                    }
                    $task = $matches->first();
                    if ($task === null) {
                        $task = $user->workTasks()->create([
                            'title' => $validated['title'],
                            'estimated_hours' => round(($validatedDuration ?? 60) / 60, 1),
                            'priority' => $validated['priority'],
                            'status' => 'pending',
                        ]);
                        $taskCreated = true;
                    }
                }
            }
            $workoutType = $category === 'deep_work'
                ? ($validated['title'] ?? $validated['workout_type'] ?? $task->title)
                : $validated['workout_type'];
            Validator::make(['workout_type' => $workoutType], [
                'workout_type' => ['required', 'string', 'max:120'],
            ])->validate();
            $aiReasoning = $validated['ai_reasoning'];
            if ($forceOverride && $conflicts !== []) {
                $conflictSummary = collect($conflicts)
                    ->map(fn (array $conflict): string => $conflict['title'].' '.$conflict['start_time'].'–'.$conflict['end_time'])
                    ->unique()
                    ->implode(', ');
                $aiReasoning .= ' Tetap dijadwalkan sesuai konfirmasi pengguna meski beririsan dengan '.$conflictSummary
                    .'; geser kebiasaan atau agenda fleksibel bila memungkinkan.';
            }
            if ($burnoutWarnings !== []) {
                $aiReasoning = '[Burnout Shield] '.collect($burnoutWarnings)->pluck('message')->implode(' ')
                    .' Jadwal dipertahankan atas konfirmasi pengguna. '.$aiReasoning;
            }

            $recommendations = collect();
            foreach ($validated['days'] as $dayOfWeek) {
                $scheduleData = [
                    'activity_category' => $category,
                    'status' => 'pending',
                    'day_of_week' => $dayOfWeek,
                    'start_time' => $validatedStartTime !== null ? ($category === 'deep_work' ? $validatedStartTime.':00' : $validatedStartTime) : null,
                    'duration_minutes' => $validatedDuration,
                    'workout_type' => $workoutType,
                    'ai_reasoning' => $aiReasoning,
                ];
                if ($category === 'deep_work') {
                    $scheduleData['work_task_id'] = $task->id;
                } else {
                    $scheduleData['focus_area'] = $category === 'gym' ? ($validated['focus_area'] ?? null) : null;
                    $scheduleData['location'] = $validated['location'] ?? null;
                }
                $recommendations->push($user->gymRecommendations()->create($scheduleData));
            }
            $recoveryRecommendations = collect();
            if ($category === 'deep_work' && $forceOverride && $burnoutWarnings !== [] && ! $skipRecoveryBreak && $validatedStartTime !== null) {
                $endMinutes = $this->scheduleValidation->minutesAfterMidnight($validatedStartTime) + $effectiveDuration;
                if ($endMinutes + 15 <= 24 * 60) {
                    $recoveryStartTime = $this->scheduleValidation->formatMinutesAsTime($endMinutes);
                    foreach ($validated['days'] as $dayOfWeek) {
                        $recoveryRecommendations->push($user->gymRecommendations()->create([
                            'activity_category' => 'eye_break',
                            'status' => 'pending',
                            'day_of_week' => $dayOfWeek,
                            'start_time' => $recoveryStartTime,
                            'duration_minutes' => 15,
                            'workout_type' => 'Jeda Pemulihan Burnout Shield (15 Menit)',
                            'ai_reasoning' => '[Burnout Shield] Jeda 15 menit disisipkan otomatis setelah blok kerja untuk mencegah kelelahan mata dan stres akibat kerja di luar pola normal.',
                        ]));
                    }
                }
            }
            $recommendation = $recommendations->first();

            return [
                'recommendation_id' => $recommendation->id,
                'recommendation_ids' => $recommendations->pluck('id')->all(),
                'recovery_recommendation_ids' => $recoveryRecommendations->pluck('id')->all(),
                'status' => 'pending',
                'activity_category' => $category,
                'next_occurrence' => $recommendation->nextOccurrence()->format('Y-m-d H:i'),
                'days' => $validated['days'],
                'conflicts' => $conflicts,
                'force_override' => $forceOverride,
                'defaults_used' => $category === 'deep_work' ? array_values(array_filter([
                    $defaultDuration ? 'durasi 60 menit' : null,
                    $taskCreated && $defaultPriority ? 'prioritas tinggi' : null,
                ])) : [],
                'message' => $category === 'deep_work'
                    ? $recommendations->count().' draf kerja dan '.$recoveryRecommendations->count().' draf pemulihan menunggu persetujuan manusia dan belum menjadi jadwal aktif.'
                    : $recommendations->count().' draf menunggu persetujuan manusia dan belum menjadi jadwal aktif.',
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @param  list<string>  $userStatements
     * @return array<string, mixed>
     */
    public function updatePendingSchedule(User $user, array $arguments, array $userStatements): array
    {
        $validated = Validator::make($this->scheduleValidation->normalizeScheduleArguments($arguments), [
            'recommendation_id' => ['required_without:active_schedule_id', 'prohibits:active_schedule_id', 'integer', 'min:1'],
            'active_schedule_id' => ['required_without:recommendation_id', 'prohibits:recommendation_id', 'integer', 'min:1'],
            'day_of_week' => ['sometimes', 'required', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'start_time' => ['sometimes', 'required', 'date_format:H:i'],
            'duration_minutes' => ['sometimes', 'required', 'integer', 'between:1,180'],
            'workout_type' => ['sometimes', 'required', 'string', 'max:120'],
            'focus_area' => ['sometimes', 'nullable', 'string', 'max:255'],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
            'ai_reasoning' => ['sometimes', 'required', 'string', 'max:2000'],
        ])->validate();
        $this->scheduleValidation->assertSportDetailsWereProvided($validated, $userStatements);
        $updates = array_filter(
            array_intersect_key($validated, array_flip(['day_of_week', 'start_time', 'duration_minutes', 'workout_type', 'focus_area', 'location', 'ai_reasoning'])),
            fn ($value): bool => $value !== null,
        );

        if ($updates === []) {
            throw ValidationException::withMessages([
                'recommendation' => 'Berikan detail jadwal yang ingin diperbarui.',
            ]);
        }

        return DB::transaction(function () use ($user, $validated, $updates): array {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            if (isset($validated['recommendation_id'])) {
                $recommendation = $user->gymRecommendations()->where('status', 'pending')
                    ->lockForUpdate()->find($validated['recommendation_id']);
                if ($recommendation === null) {
                    throw ValidationException::withMessages(['recommendation_id' => 'Draf pending tidak ditemukan.']);
                }
                if ($recommendation->is_revision) {
                    throw ValidationException::withMessages(['recommendation_id' => 'Tolak draf perubahan lama di Pusat Persetujuan, lalu ubah jadwal aktif secara langsung.']);
                }
                $this->scheduleValidation->validateScheduleChanges($user, $recommendation, $updates);
                $recommendation->update($updates);
            } else {
                $active = $user->activeSchedules()->unfinished()->lockForUpdate()->find($validated['active_schedule_id']);
                if ($active === null) {
                    throw ValidationException::withMessages(['active_schedule_id' => 'Jadwal aktif tidak ditemukan.']);
                }
                if ($user->gymRecommendations()->where('status', 'pending')->where('replaces_active_schedule_id', $active->id)->exists()) {
                    throw ValidationException::withMessages(['active_schedule_id' => 'Tolak draf perubahan lama di Pusat Persetujuan sebelum mengubah jadwal aktif.']);
                }
                $recommendation = new GymRecommendation([
                    'user_id' => $user->id,
                    'replaces_active_schedule_id' => $active->id,
                    'activity_category' => $active->category,
                    'day_of_week' => $active->day_of_week,
                    'start_time' => $active->start_time,
                    'duration_minutes' => $active->duration_minutes,
                    'workout_type' => $active->title,
                    'focus_area' => $active->focus_area,
                    'location' => $active->location,
                ]);
                $this->scheduleValidation->validateScheduleChanges($user, $recommendation, $updates);

                $scheduleUpdates = array_intersect_key($updates, array_flip([
                    'day_of_week', 'start_time', 'duration_minutes', 'focus_area', 'location',
                ]));
                if (isset($updates['workout_type'])) {
                    $scheduleUpdates['title'] = $updates['workout_type'];
                }
                if ($scheduleUpdates === []) {
                    throw ValidationException::withMessages(['recommendation' => 'Berikan detail jadwal aktif yang ingin diperbarui.']);
                }
                $newStartTime = $updates['start_time'] ?? $active->start_time;
                $timeChanged = ($updates['day_of_week'] ?? $active->day_of_week) !== $active->day_of_week
                    || ($newStartTime !== null ? substr($newStartTime, 0, 5) : null) !== ($active->start_time !== null ? substr($active->start_time, 0, 5) : null)
                    || (int) ($updates['duration_minutes'] ?? $active->duration_minutes) !== $active->duration_minutes;
                if ($timeChanged) {
                    $scheduleUpdates['is_completed'] = false;
                    $scheduleUpdates['completed_at'] = null;
                    if (in_array($active->category, ['gym', 'deep_work', 'leisure'], true)) {
                        $scheduleUpdates['scheduled_at'] = WeeklySchedule::nextOccurrence(
                            $scheduleUpdates['day_of_week'] ?? $active->day_of_week,
                            $scheduleUpdates['start_time'] ?? $active->start_time,
                        );
                    }
                }
                $active->update($scheduleUpdates);

                return [
                    'active_schedule_id' => $active->id,
                    'status' => 'active',
                    'day_of_week' => $active->day_of_week,
                    'start_time' => $active->start_time !== null ? substr($active->start_time, 0, 5) : null,
                    'waktu_indonesian' => $this->scheduleValidation->formatIndonesianTimeLabel($active->start_time),
                    'activity_category' => $active->category,
                    'focus_area' => $active->focus_area,
                    'location' => $active->location,
                    'message' => 'Jadwal aktif langsung diperbarui ke '.$active->day_of_week.' pukul '.$this->scheduleValidation->formatIndonesianTimeLabel($active->start_time).' tanpa persetujuan.',
                ];
            }

            return [
                'recommendation_id' => $recommendation->id,
                'status' => 'pending',
                'day_of_week' => $recommendation->day_of_week,
                'start_time' => $recommendation->start_time !== null ? substr($recommendation->start_time, 0, 5) : null,
                'waktu_indonesian' => $this->scheduleValidation->formatIndonesianTimeLabel($recommendation->start_time),
                'activity_category' => $recommendation->activity_category,
                'focus_area' => $recommendation->focus_area,
                'location' => $recommendation->location,
                'message' => 'Draf diperbarui ke '.$recommendation->day_of_week.' pukul '.$this->scheduleValidation->formatIndonesianTimeLabel($recommendation->start_time).' dan menunggu persetujuan manusia.',
            ];
        });
    }
}
