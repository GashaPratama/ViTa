<?php

namespace App\Services;

use App\Models\AiTokenUsage;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AiQuotaService
{
    public const CYCLE_TIMEZONE = 'Asia/Jakarta';

    /**
     * @var array<string, int>
     */
    public const PLAN_MULTIPLIERS = [
        'free' => 1,
        'pro' => 5,
        'ultra' => 10,
    ];

    /**
     * @return array{
     *     cycle_start: Carbon,
     *     next_reset: Carbon,
     *     next_reset_label: string
     * }
     */
    public function getCurrentCycleRange(?CarbonInterface $reference = null): array
    {
        $now = $reference !== null
            ? Carbon::instance($reference)->setTimezone(self::CYCLE_TIMEZONE)
            : Carbon::now(self::CYCLE_TIMEZONE);

        $firstOfMonthAt7 = $now->copy()->startOfMonth()->setTime(7, 0, 0);

        $cycleStart = $now->lessThan($firstOfMonthAt7)
            ? $firstOfMonthAt7->copy()->subMonth()
            : $firstOfMonthAt7;

        $nextReset = $cycleStart->copy()->addMonth();

        return [
            'cycle_start' => $cycleStart,
            'next_reset' => $nextReset,
            'next_reset_label' => $nextReset->copy()->locale('id')->isoFormat('D MMM YYYY, HH:mm').' WIB',
        ];
    }

    /**
     * @return Builder<AiTokenUsage>
     */
    public function cycleUsageQuery(?CarbonInterface $reference = null): Builder
    {
        $range = $this->getCurrentCycleRange($reference);
        $cycleStart = $range['cycle_start'];
        $startDate = $cycleStart->toDateString();
        $startTimestamp = $cycleStart->copy()->setTimezone(config('app.timezone'));

        return AiTokenUsage::query()->where(function (Builder $query) use ($startDate, $startTimestamp): void {
            $query->whereDate('date', '>', $startDate)
                ->orWhere(function (Builder $boundary) use ($startDate, $startTimestamp): void {
                    $boundary->whereDate('date', $startDate)
                        ->where('updated_at', '>=', $startTimestamp);
                });
        });
    }

    public function getBaseFreeLimit(): int
    {
        return $this->baseFreeDailyTokens();
    }

    public function baseFreeDailyTokens(): int
    {
        return max(1000, (int) Setting::get('free_ai_daily_tokens', config('vita.plans.free.ai_daily_tokens', 60000)));
    }

    public function planMultiplier(string $plan): int
    {
        $normalized = mb_strtolower($plan);

        return (int) config("vita.plans.{$normalized}.multiplier", self::PLAN_MULTIPLIERS[$normalized] ?? 1);
    }

    public function dailyLimitForPlan(string $plan): int
    {
        return $this->baseFreeDailyTokens() * $this->planMultiplier($plan);
    }

    /**
     * @return array{
     *     is_pro: bool,
     *     is_ultra: bool,
     *     is_paid: bool,
     *     plan: string,
     *     plan_label: string,
     *     multiplier: int,
     *     multiplier_label: string,
     *     base_ai_limit: int,
     *     vibot_used: int,
     *     voice_used: int,
     *     total_used: int,
     *     total_limit: int,
     *     total_remaining: int,
     *     total_percent: int,
     *     cycle_start: string,
     *     next_reset: string,
     *     next_reset_label: string
     * }
     */
    public function getUsageCurrentCycle(User $user, ?CarbonInterface $reference = null): array
    {
        $plan = $user->effectivePlan();
        $baseAiLimit = $this->baseFreeDailyTokens();
        $multiplier = $this->planMultiplier($plan);
        $totalLimit = $baseAiLimit * $multiplier;
        $range = $this->getCurrentCycleRange($reference);

        $totals = $this->cycleUsageQuery($reference)
            ->where('user_id', $user->id)
            ->selectRaw('COALESCE(SUM(vibot_tokens), 0) as vibot_total, COALESCE(SUM(voice_tokens), 0) as voice_total')
            ->first();

        $vibotUsed = (int) ($totals->vibot_total ?? 0);
        $voiceUsed = (int) ($totals->voice_total ?? 0);
        $totalUsed = $vibotUsed + $voiceUsed;

        $totalRemaining = max(0, $totalLimit - $totalUsed);
        $totalPercent = $totalLimit > 0 ? min(100, (int) round(($totalUsed / $totalLimit) * 100)) : 0;

        $planLabel = (string) config("vita.plans.{$plan}.label", match ($plan) {
            'ultra' => 'Ultra Plan',
            'pro' => 'Pro Plan',
            default => 'Free Plan',
        });

        return [
            'is_pro' => $plan === 'pro',
            'is_ultra' => $plan === 'ultra',
            'is_paid' => $plan !== 'free',
            'plan' => $plan,
            'plan_label' => $planLabel,
            'multiplier' => $multiplier,
            'multiplier_label' => $multiplier.'×',
            'base_ai_limit' => $baseAiLimit,
            'vibot_used' => $vibotUsed,
            'voice_used' => $voiceUsed,
            'total_used' => $totalUsed,
            'total_limit' => $totalLimit,
            'total_remaining' => $totalRemaining,
            'total_percent' => $totalPercent,
            'cycle_start' => $range['cycle_start']->toIso8601String(),
            'next_reset' => $range['next_reset']->toIso8601String(),
            'next_reset_label' => $range['next_reset_label'],
        ];
    }

    /**
     * Backward-compatible alias for getUsageCurrentCycle().
     *
     * @return array<string, mixed>
     */
    public function getUsageToday(User $user): array
    {
        return $this->getUsageCurrentCycle($user);
    }

    public function isAiPaused(): bool
    {
        return (string) Setting::get('ai_paused', '0') === '1';
    }

    public function pausedMessage(): string
    {
        return 'Fitur AI sedang dijeda sementara oleh admin. Kamu tetap bisa menggunakan tombol input manual di halaman Aktivitas Harian atau Jadwal Olahraga.';
    }

    public function canUseVibot(User $user): bool
    {
        if ($this->isAiPaused()) {
            return false;
        }

        $usage = $this->getUsageCurrentCycle($user);

        return $usage['total_used'] < $usage['total_limit'];
    }

    public function canUseVoice(User $user): bool
    {
        if ($this->isAiPaused()) {
            return false;
        }

        $usage = $this->getUsageCurrentCycle($user);

        return $usage['total_used'] < $usage['total_limit'];
    }

    public function recordVibotTokens(User $user, int $tokens, ?int $apiTokens = null): void
    {
        $resolvedApiTokens = $apiTokens ?? $tokens;
        if ($tokens <= 0 && $resolvedApiTokens <= 0) {
            return;
        }

        $today = Carbon::now(self::CYCLE_TIMEZONE)->toDateString();

        DB::transaction(function () use ($user, $today, $tokens, $resolvedApiTokens): void {
            $record = AiTokenUsage::query()
                ->where('user_id', $user->id)
                ->whereDate('date', $today)
                ->lockForUpdate()
                ->first();

            if ($record === null) {
                AiTokenUsage::query()->create([
                    'user_id' => $user->id,
                    'date' => $today,
                    'vibot_tokens' => max(0, $tokens),
                    'vibot_api_tokens' => max(0, $resolvedApiTokens),
                    'voice_tokens' => 0,
                ]);

                return;
            }

            if ($tokens > 0) {
                $record->increment('vibot_tokens', $tokens);
            }
            if ($resolvedApiTokens > 0) {
                $record->increment('vibot_api_tokens', $resolvedApiTokens);
            }
        });
    }

    public function recordVoiceTokens(User $user, int $tokens): void
    {
        if ($tokens <= 0) {
            return;
        }

        $today = Carbon::now(self::CYCLE_TIMEZONE)->toDateString();

        DB::transaction(function () use ($user, $today, $tokens): void {
            $record = AiTokenUsage::query()
                ->where('user_id', $user->id)
                ->whereDate('date', $today)
                ->lockForUpdate()
                ->first();

            if ($record === null) {
                AiTokenUsage::query()->create([
                    'user_id' => $user->id,
                    'date' => $today,
                    'vibot_tokens' => 0,
                    'vibot_api_tokens' => 0,
                    'voice_tokens' => $tokens,
                ]);

                return;
            }

            $record->increment('voice_tokens', $tokens);
        });
    }

    public function estimateTokens(string ...$texts): int
    {
        $combined = trim(implode(' ', $texts));
        if ($combined === '') {
            return 1;
        }

        return max(1, (int) ceil(strlen($combined) / 4));
    }
}
