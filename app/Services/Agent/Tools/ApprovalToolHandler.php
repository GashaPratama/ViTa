<?php

namespace App\Services\Agent\Tools;

use App\Models\AgentLog;
use App\Models\GymRecommendation;
use App\Models\User;
use App\Services\WeeklySchedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ApprovalToolHandler
{
    public function __construct(
        private ScheduleValidationHelper $scheduleValidation,
    ) {}

    /**
     * @param  array<string, mixed>|null  $overrides
     */
    public function approveGymRecommendation(
        GymRecommendation $rec,
        ?array $overrides = null,
    ): GymRecommendation {
        $validatedOverrides = Validator::make($overrides ?? [], [
            'day_of_week' => ['sometimes', 'required', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'start_time' => ['sometimes', 'required', 'date_format:H:i'],
            'duration_minutes' => ['sometimes', 'required', 'integer', in_array($rec->activity_category, ['eye_break', 'meal_reminder'], true) ? 'between:1,180' : 'between:15,180'],
            'workout_type' => ['sometimes', 'required', 'string', 'max:120'],
            'focus_area' => ['sometimes', $rec->activity_category === 'gym' ? 'nullable' : 'prohibited', 'string', 'max:255'],
            'location' => ['sometimes', in_array($rec->activity_category, ['gym', 'leisure'], true) ? 'nullable' : 'prohibited', 'string', 'max:255'],
        ])->validate();

        return DB::transaction(function () use ($rec, $validatedOverrides): GymRecommendation {
            $user = User::query()->whereKey($rec->user_id)->lockForUpdate()->firstOrFail();
            $recommendation = GymRecommendation::query()
                ->whereKey($rec->getKey())
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($recommendation->status !== 'pending') {
                throw ValidationException::withMessages([
                    'recommendation' => 'Rekomendasi ini sudah pernah ditinjau.',
                ]);
            }

            $recommendation->fill($validatedOverrides);
            if ($recommendation->activity_category === 'gym'
                && $this->scheduleValidation->looksLikeAcademicOrWorkActivity($recommendation->workout_type)) {
                $recommendation->activity_category = 'deep_work';
                $recommendation->focus_area = null;
                $recommendation->location = null;
            }

            $active = null;
            $timeChanged = true;
            if ($recommendation->is_revision) {
                $active = $user->activeSchedules()->unfinished()->lockForUpdate()->find($recommendation->replaces_active_schedule_id);
                if ($active === null || $active->category !== $recommendation->activity_category) {
                    throw ValidationException::withMessages([
                        'recommendation' => 'Jadwal aktif asal tidak lagi tersedia atau telah berubah.',
                    ]);
                }
                $timeChanged = $active->day_of_week !== $recommendation->day_of_week
                    || substr((string) $active->start_time, 0, 5) !== substr((string) $recommendation->start_time, 0, 5)
                    || $active->duration_minutes !== $recommendation->duration_minutes;
            }
            if ($timeChanged && $recommendation->start_time !== null) {
                $this->scheduleValidation->assertAvailableScheduleSlot(
                    $user,
                    $recommendation->day_of_week,
                    $recommendation->start_time,
                    $recommendation->duration_minutes ?? 60,
                    excludeActiveScheduleId: $active?->id,
                    category: $recommendation->activity_category,
                    forceOverride: true,
                );
            }
            $recommendation->status = 'approved';
            $recommendation->reviewed_at = now();
            $recommendation->save();

            $scheduleData = [
                'user_id' => $recommendation->user_id,
                'title' => $recommendation->workout_type,
                'focus_area' => $recommendation->focus_area,
                'location' => $recommendation->location,
                'day_of_week' => $recommendation->day_of_week,
                'start_time' => $recommendation->start_time,
                'duration_minutes' => $recommendation->duration_minutes,
                'category' => $recommendation->activity_category,
            ];
            if ($timeChanged) {
                $scheduleData['is_completed'] = false;
                $scheduleData['completed_at'] = null;
                if (in_array($recommendation->activity_category, ['gym', 'deep_work', 'leisure'], true)) {
                    $scheduleData['scheduled_at'] = WeeklySchedule::nextOccurrence($recommendation->day_of_week, $recommendation->start_time);
                }
            }
            if ($active !== null) {
                $active->update([...$scheduleData, 'gym_recommendation_id' => $recommendation->id]);
            } else {
                $recommendation->activeSchedule()->updateOrCreate([], $scheduleData);
            }
            if ($recommendation->activity_category === 'deep_work' && $recommendation->work_task_id !== null) {
                $user->workTasks()
                    ->whereKey($recommendation->work_task_id)
                    ->where('status', 'pending')
                    ->update(['status' => 'scheduled']);
            }

            AgentLog::query()->create([
                'user_id' => $user->id,
                'trigger_source' => 'hitl_approval',
                'user_prompt' => 'Menyetujui rekomendasi aktivitas #'.$recommendation->getKey().'.',
                'tools_called' => [],
                'agent_response' => 'Rekomendasi '.$recommendation->activity_category.' disetujui dan ditambahkan ke jadwal aktif.',
                'execution_status' => 'success',
            ]);

            return $recommendation;
        });
    }

    public function rejectGymRecommendation(GymRecommendation $rec): GymRecommendation
    {
        return DB::transaction(function () use ($rec): GymRecommendation {
            $recommendation = GymRecommendation::query()
                ->whereKey($rec->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($recommendation->status !== 'pending') {
                throw ValidationException::withMessages([
                    'recommendation' => 'Rekomendasi ini sudah pernah ditinjau.',
                ]);
            }

            $recommendation->update([
                'status' => 'rejected',
                'reviewed_at' => now(),
            ]);

            AgentLog::query()->create([
                'user_id' => $recommendation->user->id,
                'trigger_source' => 'hitl_approval',
                'user_prompt' => 'Menolak rekomendasi aktivitas #'.$recommendation->getKey().'.',
                'tools_called' => [],
                'agent_response' => 'Rekomendasi aktivitas ditolak dan tidak ditambahkan ke jadwal aktif.',
                'execution_status' => 'success',
            ]);

            return $recommendation;
        });
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @param  list<string>  $userStatements
     * @return array<string, mixed>
     */
    public function approvePendingSchedules(User $user, array $arguments, array $userStatements = []): array
    {
        $latestStatement = $userStatements === [] ? '' : (string) end($userStatements);
        if ($latestStatement !== '' && preg_match('/\b(setujui|setuju|acc|approve|terima|izinkan|konfirmasi|iyakan)\b/iu', $latestStatement) !== 1) {
            return [
                'status' => 'forbidden_without_explicit_approval',
                'approved_count' => 0,
                'message' => 'Persetujuan dibatalkan karena pengguna belum meminta menyetujui/ACC secara eksplisit. Jika pengguna hanya meminta mengecek jadwal atau Pusat Persetujuan, laporkan saja daftarnya tanpa menyetujui apa pun.',
            ];
        }

        $validated = Validator::make($arguments, [
            'approve_all' => ['sometimes', 'boolean'],
            'recommendation_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'activity_title' => ['sometimes', 'nullable', 'string', 'max:120'],
        ])->validate();

        $resolution = $this->resolvePendingRecommendationsForAction(
            $user,
            $validated,
            'approve_all',
            'Ada beberapa draf di Pusat Persetujuan. Konfirmasi apakah ingin menyetujui semuanya atau sebutkan salah satunya.',
        );
        if (isset($resolution['error_response'])) {
            return $resolution['error_response'];
        }
        $pending = $resolution['items'];

        if ($pending->isEmpty()) {
            return [
                'status' => 'empty',
                'approved_count' => 0,
                'message' => 'Tidak ada draf jadwal yang menunggu di Pusat Persetujuan.',
            ];
        }

        $approvedTitles = [];
        $failedItems = [];
        foreach ($pending as $rec) {
            try {
                $approved = $this->approveGymRecommendation($rec);
                $approvedTitles[] = $approved->workout_type;
            } catch (ValidationException $exception) {
                $failedItems[] = $rec->workout_type.': '.collect($exception->errors())->flatten()->first();
            }
        }

        Cache::forget('vita:agent-context:'.$user->getKey());

        return [
            'status' => $approvedTitles !== [] ? 'approved' : 'conflict',
            'approved_count' => count($approvedTitles),
            'approved_titles' => $approvedTitles,
            'failed_items' => $failedItems,
            'message' => $approvedTitles !== []
                ? count($approvedTitles).' jadwal di Pusat Persetujuan berhasil disetujui dan langsung aktif.'
                : 'Belum ada draf yang bisa disetujui: '.implode('; ', $failedItems),
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @param  list<string>  $userStatements
     * @return array<string, mixed>
     */
    public function rejectPendingSchedules(User $user, array $arguments, array $userStatements = []): array
    {
        $latestStatement = $userStatements === [] ? '' : (string) end($userStatements);
        if ($latestStatement !== '' && preg_match('/\b(tolak|batal|batalkan|hapus|reject|buang|bersihkan)\b/iu', $latestStatement) !== 1) {
            return [
                'status' => 'forbidden_without_explicit_rejection',
                'rejected_count' => 0,
                'message' => 'Penolakan dibatalkan karena pengguna belum meminta menolak/menghapus secara eksplisit. Jika pengguna hanya meminta mengecek jadwal, laporkan saja daftarnya.',
            ];
        }

        $validated = Validator::make($arguments, [
            'reject_all' => ['sometimes', 'boolean'],
            'recommendation_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'activity_title' => ['sometimes', 'nullable', 'string', 'max:120'],
        ])->validate();

        $resolution = $this->resolvePendingRecommendationsForAction(
            $user,
            $validated,
            'reject_all',
            'Ada beberapa draf di Pusat Persetujuan. Sebutkan draf mana yang ingin dibatalkan atau konfirmasi untuk menghapus semuanya.',
        );
        if (isset($resolution['error_response'])) {
            return $resolution['error_response'];
        }
        $pending = $resolution['items'];

        if ($pending->isEmpty()) {
            return [
                'status' => 'empty',
                'rejected_count' => 0,
                'message' => 'Tidak ada draf jadwal yang menunggu di Pusat Persetujuan.',
            ];
        }

        $rejectedTitles = [];
        foreach ($pending as $rec) {
            $rec->update([
                'status' => 'rejected',
                'reviewed_at' => now(),
            ]);
            $rejectedTitles[] = $rec->workout_type;
        }

        Cache::forget('vita:agent-context:'.$user->getKey());

        return [
            'status' => 'cancelled',
            'rejected_count' => count($rejectedTitles),
            'rejected_titles' => $rejectedTitles,
            'message' => count($rejectedTitles).' draf di Pusat Persetujuan berhasil dibatalkan dan dihapus.',
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function resolvePendingRecommendationsForAction(
        User $user,
        array $validated,
        string $allFlagKey,
        string $clarificationMessage,
    ): array {
        $allPending = $user->gymRecommendations()->where('status', 'pending')->orderBy('id')->get();
        $mapItems = fn ($items): array => $items->map(fn (GymRecommendation $rec): array => [
            'id' => $rec->id,
            'title' => $rec->workout_type,
            'day_of_week' => $rec->day_of_week,
            'start_time' => $rec->start_time ? substr((string) $rec->start_time, 0, 5) : null,
        ])->values()->all();

        $activityTitle = trim((string) ($validated['activity_title'] ?? ''));
        if ($activityTitle !== '') {
            $needle = mb_strtolower($activityTitle);
            $matched = $allPending->filter(
                fn (GymRecommendation $rec): bool => str_contains(mb_strtolower($rec->workout_type), $needle),
            )->values();

            if ($matched->isEmpty()) {
                return [
                    'error_response' => [
                        'status' => 'not_found',
                        'pending_count' => $allPending->count(),
                        'pending_items' => $mapItems($allPending),
                        'message' => "Draf \"{$activityTitle}\" tidak ditemukan di Pusat Persetujuan.",
                    ],
                ];
            }

            return ['items' => $matched];
        }

        if (! empty($validated['recommendation_id'])) {
            $matched = $allPending->where('id', (int) $validated['recommendation_id'])->values();

            return ['items' => $matched];
        }

        if ($allPending->count() > 1 && empty($validated[$allFlagKey])) {
            return [
                'error_response' => [
                    'status' => 'clarification_needed',
                    'pending_count' => $allPending->count(),
                    'pending_items' => $mapItems($allPending),
                    'message' => $clarificationMessage,
                ],
            ];
        }

        return ['items' => $allPending];
    }
}
