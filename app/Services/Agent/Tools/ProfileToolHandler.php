<?php

namespace App\Services\Agent\Tools;

use App\Models\HealthProfile;
use App\Models\User;
use App\Services\VitaAgentException;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProfileToolHandler
{
    public function __construct(
        private ScheduleValidationHelper $scheduleValidation,
    ) {}

    public function calculateBmiFromProfile(?HealthProfile $profile): ?float
    {
        if (! $profile) {
            return null;
        }

        $heightMeters = (float) $profile->height_cm / 100;

        if ($heightMeters <= 0) {
            return null;
        }

        return round((float) $profile->weight_kg / ($heightMeters ** 2), 2);
    }

    public function bmiStatusFromValue(float $bmi): string
    {
        return match (true) {
            $bmi < 18.5 => 'underweight',
            $bmi < 25 => 'normal',
            $bmi < 30 => 'overweight',
            default => 'obesity',
        };
    }

    public function bmiStatusLabel(?string $status): string
    {
        return match ($status) {
            'underweight' => 'berat badan kurang',
            'normal' => 'rentang berat badan normal',
            'overweight' => 'berat badan berlebih',
            'obesity' => 'obesitas',
            default => 'belum dianalisis',
        };
    }

    public function formatProfileTime(?string $time): ?string
    {
        return $time === null ? null : substr($time, 0, 5);
    }

    /**
     * @return array<string, mixed>
     */
    public function getUserBiometricsAndHabits(User $user): array
    {
        $profile = $user->healthProfile()->firstOrFail();
        $latestAssessment = $user->healthAssessments()->latest()->first();

        return [
            'profile' => [
                ...$profile->only([
                    'age',
                    'weight_kg',
                    'height_cm',
                    'wake_time',
                    'sleep_time',
                    'screen_start',
                    'screen_end',
                    'breakfast_time',
                    'lunch_time',
                    'dinner_time',
                    'daily_food_budget',
                    'fitness_goal',
                ]),
                'work_days' => $profile->effectiveWorkDays(),
            ],
            'latest_assessment' => $latestAssessment?->only([
                'bmi_value',
                'bmi_status',
                'sleep_hours',
                'screen_hours',
                'fatigue_score',
                'meal_pattern_status',
                'recommended_calories',
                'ai_summary',
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function calculateHealthAndFatigueMetrics(User $user): array
    {
        $profile = $user->healthProfile()->firstOrFail();
        $weightKg = (float) $profile->weight_kg;
        $heightMeters = (float) $profile->height_cm / 100;
        $bmi = round($weightKg / ($heightMeters ** 2), 2);
        $bmiStatus = match (true) {
            $bmi < 18.5 => 'underweight',
            $bmi < 25 => 'normal',
            $bmi < 30 => 'overweight',
            default => 'obesity',
        };
        $sleepHours = round($this->durationHours($profile->sleep_time, $profile->wake_time), 2);
        $screenHours = round($this->durationHours($profile->screen_start, $profile->screen_end), 2);
        $mealPatternStatus = $this->hasRegularMealTimes($profile) ? 'regular' : 'irregular';
        $fatigueScore = (int) min(100, round(
            15
            + max(0, 7 - $sleepHours) * 15
            + max(0, $screenHours - 8) * 4
            + abs($bmi - 22) * 2
            + ($mealPatternStatus === 'irregular' ? 10 : 0),
        ));
        $recommendedCalories = match ($profile->fitness_goal) {
            'weight_loss' => (int) round(max(1200, ($weightKg * 24) - 300)),
            'weight_gain' => (int) round(($weightKg * 24) + 300),
            'muscle_gain' => (int) round(($weightKg * 24) + 250),
            default => (int) round($weightKg * 24),
        };
        $assessment = $user->healthAssessments()->create([
            'bmi_value' => $bmi,
            'bmi_status' => $bmiStatus,
            'sleep_hours' => $sleepHours,
            'screen_hours' => $screenHours,
            'fatigue_score' => $fatigueScore,
            'meal_pattern_status' => $mealPatternStatus,
            'recommended_calories' => $recommendedCalories,
            'ai_summary' => 'Indikator ini merupakan panduan kebugaran umum dan bukan diagnosis medis.',
        ]);

        return [
            'assessment_id' => $assessment->id,
            'bmi' => $bmi,
            'weight_category' => $bmiStatus,
            'sleep_hours' => $sleepHours,
            'screen_hours' => $screenHours,
            'fatigue_score' => $fatigueScore,
            'meal_pattern_status' => $mealPatternStatus,
            'recommended_calories' => $recommendedCalories,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function recalculateHealthAssessment(User $user): array
    {
        $assessment = $this->calculateHealthAndFatigueMetrics($user);
        Cache::forget('vita:agent-context:'.$user->getKey());

        return $assessment;
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function updateUserHealthProfile(User $user, array $arguments, ?Closure $onSyncMealPlan = null): array
    {
        if (! isset($arguments['sleep_time']) && isset($arguments['sleep_start'])) {
            $arguments['sleep_time'] = $arguments['sleep_start'];
        }
        unset($arguments['sleep_start']);

        if (isset($arguments['work_days']) && is_array($arguments['work_days'])) {
            $dayCodeMap = [
                'mon' => 'Mon', 'monday' => 'Mon', 'senin' => 'Mon',
                'tue' => 'Tue', 'tuesday' => 'Tue', 'selasa' => 'Tue',
                'wed' => 'Wed', 'wednesday' => 'Wed', 'rabu' => 'Wed',
                'thu' => 'Thu', 'thursday' => 'Thu', 'kamis' => 'Thu',
                'fri' => 'Fri', 'friday' => 'Fri', 'jumat' => 'Fri', "jum'at" => 'Fri',
                'sat' => 'Sat', 'saturday' => 'Sat', 'sabtu' => 'Sat',
                'sun' => 'Sun', 'sunday' => 'Sun', 'minggu' => 'Sun',
            ];
            $arguments['work_days'] = array_values(array_map(
                fn (mixed $day): mixed => is_string($day)
                    ? ($dayCodeMap[mb_strtolower(trim($day))] ?? trim($day))
                    : $day,
                $arguments['work_days'],
            ));
        }

        $validated = Validator::make($arguments, [
            'age' => ['sometimes', 'integer', 'between:13,120'],
            'weight_kg' => ['sometimes', 'numeric', 'between:20,300'],
            'height_cm' => ['sometimes', 'numeric', 'between:100,250'],
            'wake_time' => ['sometimes', 'date_format:H:i'],
            'sleep_time' => ['sometimes', 'date_format:H:i'],
            'screen_start' => ['sometimes', 'date_format:H:i'],
            'screen_end' => ['sometimes', 'date_format:H:i'],
            'work_days' => ['sometimes', 'array', 'max:7'],
            'work_days.*' => ['required', 'string', 'distinct', 'in:Mon,Tue,Wed,Thu,Fri,Sat,Sun'],
            'breakfast_time' => ['sometimes', 'date_format:H:i'],
            'lunch_time' => ['sometimes', 'date_format:H:i'],
            'dinner_time' => ['sometimes', 'date_format:H:i'],
            'daily_food_budget' => ['sometimes', 'integer', 'between:10000,1000000'],
            'fitness_goal' => ['sometimes', 'in:weight_loss,weight_gain,maintenance,muscle_gain,burnout_recovery'],
        ])->validate();

        if ($validated === []) {
            throw ValidationException::withMessages([
                'profile' => 'Sebutkan minimal satu pengaturan profil yang ingin diperbarui.',
            ]);
        }

        $timeFields = [
            'wake_time', 'sleep_time', 'screen_start', 'screen_end',
            'breakfast_time', 'lunch_time', 'dinner_time',
        ];

        $changes = DB::transaction(function () use ($user, $validated, $timeFields): array {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $profile = $user->healthProfile()->lockForUpdate()->firstOrFail();

            $updates = [];
            $changes = [];

            foreach ($validated as $field => $newValue) {
                $oldRaw = $field === 'work_days' ? $profile->effectiveWorkDays() : $profile->{$field};

                if (in_array($field, $timeFields, true)) {
                    $oldFormatted = $oldRaw !== null ? substr((string) $oldRaw, 0, 5) : null;
                    $updates[$field] = $newValue.':00';
                    $changes[$field] = ['from' => $oldFormatted, 'to' => $newValue];
                } else {
                    $updates[$field] = $newValue;
                    $changes[$field] = ['from' => $oldRaw, 'to' => $newValue];
                }
            }

            $profile->update($updates);
            $profile->increment('profile_version');

            return $changes;
        });

        $user->unsetRelation('healthProfile');
        Cache::forget('vita:agent-context:'.$user->getKey());

        $assessmentFields = [
            'weight_kg', 'height_cm', 'sleep_time', 'wake_time',
            'screen_start', 'screen_end', 'fitness_goal',
            'breakfast_time', 'lunch_time', 'dinner_time',
        ];
        $assessmentRecalculated = array_intersect(array_keys($validated), $assessmentFields) !== [];
        if ($assessmentRecalculated) {
            $this->recalculateHealthAssessment($user);
        }

        $mealPlanSynced = false;
        if ((array_key_exists('fitness_goal', $validated) || array_key_exists('daily_food_budget', $validated)) && $onSyncMealPlan !== null) {
            try {
                $user->mealPlans()->whereDate('plan_date', today())->delete();
                $mealPlanSynced = $onSyncMealPlan($user) === 'available';
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        Cache::forget('vita:agent-context:'.$user->getKey());

        $freshProfile = $user->healthProfile()->first();
        $dinnerSleepGap = null;
        $lateDinnerWarning = false;
        $suggestedDinnerTime = null;

        if ($freshProfile?->dinner_time && $freshProfile?->sleep_time) {
            $dinnerMinutes = $this->scheduleValidation->minutesAfterMidnight($freshProfile->dinner_time);
            $sleepMinutes = $this->scheduleValidation->minutesAfterMidnight($freshProfile->sleep_time);
            $gapMinutes = ($sleepMinutes - $dinnerMinutes + 1440) % 1440;
            $dinnerSleepGap = $gapMinutes;

            if ($gapMinutes <= 120 || $gapMinutes >= 1320) {
                $lateDinnerWarning = true;
                $idealMinutes = ($sleepMinutes - 120 + 1440) % 1440;
                $suggestedDinnerTime = $this->scheduleValidation->formatMinutesAsTime($idealMinutes);
            }
        }

        $message = 'Pengaturan profil kesehatan berhasil diperbarui.';
        if ($lateDinnerWarning && $freshProfile?->dinner_time && $freshProfile?->sleep_time) {
            $dinnerFormatted = substr($freshProfile->dinner_time, 0, 5);
            $sleepFormatted = substr($freshProfile->sleep_time, 0, 5);
            $gapLabel = $dinnerSleepGap <= 120
                ? $dinnerSleepGap.' menit sebelum tidur'
                : (1440 - $dinnerSleepGap).' menit setelah jam tidur';
            $message .= " PERINGATAN LATE MEAL GUARD: Jarak makan malam ({$dinnerFormatted}) dengan jam tidur ({$sleepFormatted}) terlalu dekat ({$gapLabel}). Beri peringatan sopan tentang risiko gangguan tidur & pencernaan serta sarankan makan malam ideal sekitar {$suggestedDinnerTime} (panduan kebiasaan sehat umum, bukan diagnosis medis).";
        }

        return [
            'status' => 'updated',
            'updated_fields' => $changes,
            'assessment_recalculated' => $assessmentRecalculated,
            'meal_plan_synced' => $mealPlanSynced,
            'late_dinner_warning' => $lateDinnerWarning,
            'dinner_sleep_gap_minutes' => $dinnerSleepGap,
            'suggested_dinner_time' => $suggestedDinnerTime,
            'message' => $message,
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function generateBudgetMealPlan(User $user, array $arguments, ?Carbon $date = null, bool $preserveExisting = false): array
    {
        $validated = Validator::make($arguments, [
            'meals' => ['required', 'array', 'size:3'],
            'meals.*.meal_type' => ['required', 'in:breakfast,lunch,dinner', 'distinct'],
            'meals.*.menu_name' => ['required', 'string', 'max:150'],
            'meals.*.calories' => ['required', 'integer', 'min:1', 'max:5000'],
            'meals.*.estimated_cost' => ['required', 'integer', 'min:0'],
            'meals.*.nutrition_notes' => ['required', 'string', 'max:1000'],
        ])->validate();
        $mealTypes = collect($validated['meals'])->pluck('meal_type')->sort()->values()->all();

        if ($mealTypes !== ['breakfast', 'dinner', 'lunch']) {
            throw ValidationException::withMessages([
                'meals' => 'Paket menu harus berisi sarapan, makan siang, dan makan malam tepat satu kali.',
            ]);
        }

        $totalCost = collect($validated['meals'])->sum('estimated_cost');
        $planDate = $date ?? today();
        $dailyFoodBudget = DB::transaction(function () use ($user, $validated, $totalCost, $planDate, $preserveExisting): int {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $profile = $lockedUser->healthProfile()->firstOrFail();

            if ($preserveExisting && $lockedUser->mealPlans()->whereDate('plan_date', $planDate)->exists()) {
                return $profile->daily_food_budget;
            }
            if ($preserveExisting && ! today()->isSameDay($planDate)) {
                throw new VitaAgentException('Hari berganti saat menu sedang disusun.');
            }

            if ($totalCost > $profile->daily_food_budget) {
                throw ValidationException::withMessages([
                    'meals' => 'Total biaya menu melebihi anggaran harian pengguna.',
                ]);
            }

            $lockedUser->mealPlans()->whereDate('plan_date', $planDate)->delete();

            foreach ($validated['meals'] as $meal) {
                $lockedUser->mealPlans()->create([
                    ...$meal,
                    'plan_date' => $planDate,
                ]);
            }

            return $profile->daily_food_budget;
        });

        return [
            'plan_date' => $planDate->toDateString(),
            'meal_count' => count($validated['meals']),
            'total_estimated_cost' => $totalCost,
            'daily_food_budget' => $dailyFoodBudget,
        ];
    }

    private function durationHours(string $start, string $end): float
    {
        [$startHour, $startMinute] = array_map('intval', explode(':', $start));
        [$endHour, $endMinute] = array_map('intval', explode(':', $end));
        $startMinutes = ($startHour * 60) + $startMinute;
        $endMinutes = ($endHour * 60) + $endMinute;

        if ($endMinutes < $startMinutes) {
            $endMinutes += 24 * 60;
        }

        return ($endMinutes - $startMinutes) / 60;
    }

    private function hasRegularMealTimes(HealthProfile $profile): bool
    {
        $breakfast = $this->scheduleValidation->minutesAfterMidnight($profile->breakfast_time);
        $lunch = $this->scheduleValidation->minutesAfterMidnight($profile->lunch_time);
        $dinner = $this->scheduleValidation->minutesAfterMidnight($profile->dinner_time);

        return $breakfast < $lunch
            && $lunch < $dinner
            && ($lunch - $breakfast) <= 6 * 60
            && ($dinner - $lunch) <= 7 * 60;
    }
}
