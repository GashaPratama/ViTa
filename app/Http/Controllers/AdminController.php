<?php

namespace App\Http\Controllers;

use App\Models\AiTokenUsage;
use App\Models\Setting;
use App\Models\User;
use App\Services\AiQuotaService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(AiQuotaService $quota): View
    {
        $tz = config('app.timezone');
        $now = now($tz);
        $today = $now->toDateString();
        $cycleRange = $quota->getCurrentCycleRange();

        $totalUsers = User::query()->count();
        $newUsersLast7Days = User::query()
            ->where('created_at', '>=', $now->copy()->subDays(7))
            ->count();

        $proUsersCount = User::query()
            ->where('plan', 'pro')
            ->where(function ($query) use ($now): void {
                $query->whereNull('plan_expires_at')
                    ->orWhere('plan_expires_at', '>', $now);
            })
            ->count();
        $ultraUsersCount = User::query()
            ->where('plan', 'ultra')
            ->where(function ($query) use ($now): void {
                $query->whereNull('plan_expires_at')
                    ->orWhere('plan_expires_at', '>', $now);
            })
            ->count();
        $freeUsersCount = max(0, $totalUsers - $proUsersCount - $ultraUsersCount);

        $todayTotals = AiTokenUsage::query()
            ->whereDate('date', $today)
            ->selectRaw('COALESCE(SUM(vibot_tokens), 0) as vibot_total, COALESCE(SUM(voice_tokens), 0) as voice_total')
            ->first();

        $todayVibotTokens = (int) ($todayTotals->vibot_total ?? 0);
        $todayVoiceTokens = (int) ($todayTotals->voice_total ?? 0);
        $todayTotalTokens = $todayVibotTokens + $todayVoiceTokens;

        $freeAiLimit = $quota->baseFreeDailyTokens();
        $nearLimitThreshold = (int) ceil($freeAiLimit * 0.8);

        $freeUserIds = User::query()
            ->where(function ($query) use ($now): void {
                $query->whereNotIn('plan', ['pro', 'ultra'])
                    ->orWhereNull('plan')
                    ->orWhere(function ($expired) use ($now): void {
                        $expired->whereNotNull('plan_expires_at')
                            ->where('plan_expires_at', '<=', $now);
                    });
            })
            ->pluck('id');

        $freeCycleRows = $freeUserIds->isEmpty()
            ? collect()
            : $quota->cycleUsageQuery()
                ->whereIn('user_id', $freeUserIds)
                ->selectRaw('user_id, COALESCE(SUM(vibot_tokens), 0) as vibot_total, COALESCE(SUM(voice_tokens), 0) as voice_total, COALESCE(SUM(vibot_tokens + voice_tokens), 0) as combined_total')
                ->groupBy('user_id')
                ->havingRaw('SUM(vibot_tokens + voice_tokens) > 0')
                ->orderByDesc('combined_total')
                ->get();

        $nearLimitFreeUsers = $freeCycleRows
            ->filter(fn ($row): bool => (int) $row->combined_total >= $nearLimitThreshold)
            ->count();

        $tokenSummary = $this->buildDailyTokenSeries($now, 7);

        $latestUsers = User::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $freeCombinedLimit = max(1, $freeAiLimit);
        $topFreeRows = $freeCycleRows->take(3);

        $topFreeUsersMap = User::query()
            ->whereIn('id', $topFreeRows->pluck('user_id'))
            ->get()
            ->keyBy('id');

        $topFreeToday = $topFreeRows
            ->map(function ($row) use ($topFreeUsersMap, $freeCombinedLimit): ?array {
                $user = $topFreeUsersMap->get($row->user_id);
                if (! $user) {
                    return null;
                }

                $total = (int) $row->combined_total;
                $percent = min(100, (int) round(($total / $freeCombinedLimit) * 100));

                return [
                    'user' => $user,
                    'vibot_tokens' => (int) $row->vibot_total,
                    'voice_tokens' => (int) $row->voice_total,
                    'total_tokens' => $total,
                    'percent' => $percent,
                    'is_high' => $percent >= 80,
                ];
            })
            ->filter()
            ->values();

        return view('admin.dashboard', [
            'totalUsers' => $totalUsers,
            'newUsersLast7Days' => $newUsersLast7Days,
            'freeUsersCount' => $freeUsersCount,
            'proUsersCount' => $proUsersCount,
            'ultraUsersCount' => $ultraUsersCount,
            'todayVibotTokens' => $todayVibotTokens,
            'todayVoiceTokens' => $todayVoiceTokens,
            'todayTotalTokens' => $todayTotalTokens,
            'nearLimitFreeUsers' => $nearLimitFreeUsers,
            'dailySeries' => $tokenSummary['series'],
            'weeklyVibotTotal' => $tokenSummary['vibot_total'],
            'weeklyVoiceTotal' => $tokenSummary['voice_total'],
            'latestUsers' => $latestUsers,
            'freeAiLimit' => $freeAiLimit,
            'adminWhatsapp' => trim((string) Setting::get('admin_whatsapp', config('vita.admin_whatsapp', ''))),
            'topFreeToday' => $topFreeToday,
            'nextResetLabel' => $cycleRange['next_reset_label'],
        ]);
    }

    public function tokens(Request $request): View
    {
        $tz = config('app.timezone');
        $now = now($tz);

        $days = (int) $request->query('days', 7);
        if (! in_array($days, [7, 14, 30], true)) {
            $days = 7;
        }

        $tokenSummary = $this->buildDailyTokenSeries($now, $days);
        $startDate = $now->copy()->subDays($days - 1)->toDateString();

        $usdToIdrRate = (float) Setting::get('usd_to_idr_rate', 16000);
        $vibotCostPer1m = (float) Setting::get('vibot_cost_per_1m_tokens_usd', 0.60);
        $voiceCostPer1m = (float) Setting::get('voice_cost_per_1m_tokens_usd', 6.00);

        $apiCostTotals = AiTokenUsage::query()
            ->whereDate('date', '>=', $startDate)
            ->selectRaw('COALESCE(SUM(CASE WHEN vibot_api_tokens > 0 THEN vibot_api_tokens ELSE vibot_tokens END), 0) as vibot_api_total, COALESCE(SUM(voice_tokens), 0) as voice_api_total')
            ->first();

        $periodVibotApiTotal = (int) ($apiCostTotals->vibot_api_total ?? 0);
        $periodVoiceApiTotal = (int) ($apiCostTotals->voice_api_total ?? 0);

        $periodVibotCostUsd = ($periodVibotApiTotal / 1_000_000) * $vibotCostPer1m;
        $periodVoiceCostUsd = ($periodVoiceApiTotal / 1_000_000) * $voiceCostPer1m;
        $periodTotalCostUsd = $periodVibotCostUsd + $periodVoiceCostUsd;
        $periodTotalCostIdr = (int) round($periodTotalCostUsd * $usdToIdrRate);

        $topConsumerRows = AiTokenUsage::query()
            ->whereDate('date', '>=', $startDate)
            ->selectRaw('user_id, COALESCE(SUM(vibot_tokens), 0) as vibot_total, COALESCE(SUM(CASE WHEN vibot_api_tokens > 0 THEN vibot_api_tokens ELSE vibot_tokens END), 0) as vibot_api_total, COALESCE(SUM(voice_tokens), 0) as voice_total, COALESCE(SUM(vibot_tokens + voice_tokens), 0) as combined_total')
            ->groupBy('user_id')
            ->havingRaw('SUM(vibot_tokens + voice_tokens) > 0')
            ->orderByDesc('combined_total')
            ->limit(15)
            ->get();

        $consumerUsers = User::query()
            ->whereIn('id', $topConsumerRows->pluck('user_id'))
            ->get()
            ->keyBy('id');

        $topConsumers = $topConsumerRows
            ->map(function ($row) use ($consumerUsers, $vibotCostPer1m, $voiceCostPer1m, $usdToIdrRate): ?array {
                $user = $consumerUsers->get($row->user_id);
                if (! $user) {
                    return null;
                }

                $vibotTokens = (int) $row->vibot_total;
                $vibotApiTokens = (int) $row->vibot_api_total;
                $voiceTokens = (int) $row->voice_total;
                $estUsd = (($vibotApiTokens / 1_000_000) * $vibotCostPer1m) + (($voiceTokens / 1_000_000) * $voiceCostPer1m);

                return [
                    'user' => $user,
                    'vibot_total' => $vibotTokens,
                    'voice_total' => $voiceTokens,
                    'combined_total' => (int) $row->combined_total,
                    'est_cost_usd' => $estUsd,
                    'est_cost_idr' => (int) round($estUsd * $usdToIdrRate),
                ];
            })
            ->filter()
            ->values();

        return view('admin.tokens', [
            'days' => $days,
            'dailySeries' => $tokenSummary['series'],
            'periodVibotTotal' => $tokenSummary['vibot_total'],
            'periodVoiceTotal' => $tokenSummary['voice_total'],
            'periodTotalTokens' => $tokenSummary['vibot_total'] + $tokenSummary['voice_total'],
            'periodVibotCostUsd' => $periodVibotCostUsd,
            'periodVoiceCostUsd' => $periodVoiceCostUsd,
            'periodTotalCostUsd' => $periodTotalCostUsd,
            'periodTotalCostIdr' => $periodTotalCostIdr,
            'usdToIdrRate' => $usdToIdrRate,
            'vibotCostPer1m' => $vibotCostPer1m,
            'voiceCostPer1m' => $voiceCostPer1m,
            'topConsumers' => $topConsumers,
        ]);
    }

    public function users(Request $request, AiQuotaService $quota): View
    {
        $tz = config('app.timezone');
        $now = now($tz);
        $cycleRange = $quota->getCurrentCycleRange();

        $freeAiLimit = $quota->baseFreeDailyTokens();

        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');
        if (! in_array($filter, ['all', 'free', 'pro', 'ultra', 'admin'], true)) {
            $filter = 'all';
        }

        $usersQuery = User::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($search !== '') {
            $usersQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        if ($filter === 'pro') {
            $usersQuery->where('plan', 'pro')
                ->where(function ($query) use ($now): void {
                    $query->whereNull('plan_expires_at')
                        ->orWhere('plan_expires_at', '>', $now);
                });
        } elseif ($filter === 'ultra') {
            $usersQuery->where('plan', 'ultra')
                ->where(function ($query) use ($now): void {
                    $query->whereNull('plan_expires_at')
                        ->orWhere('plan_expires_at', '>', $now);
                });
        } elseif ($filter === 'free') {
            $usersQuery->where(function ($query) use ($now): void {
                $query->whereNotIn('plan', ['pro', 'ultra'])
                    ->orWhereNull('plan')
                    ->orWhere(function ($expired) use ($now): void {
                        $expired->whereNotNull('plan_expires_at')
                            ->where('plan_expires_at', '<=', $now);
                    });
            });
        } elseif ($filter === 'admin') {
            $usersQuery->where('role', 'admin');
        }

        $users = $usersQuery->paginate(15)->withQueryString();

        $cycleUsageMap = $users->isEmpty()
            ? collect()
            : $quota->cycleUsageQuery()
                ->whereIn('user_id', $users->pluck('id'))
                ->selectRaw('user_id, COALESCE(SUM(vibot_tokens), 0) as vibot_total, COALESCE(SUM(voice_tokens), 0) as voice_total')
                ->groupBy('user_id')
                ->get()
                ->keyBy('user_id');

        return view('admin.users', [
            'users' => $users,
            'cycleUsageMap' => $cycleUsageMap,
            'search' => $search,
            'filter' => $filter,
            'freeAiLimit' => $freeAiLimit,
            'nextResetLabel' => $cycleRange['next_reset_label'],
        ]);
    }

    public function updatePlan(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'in:free,pro,ultra'],
            'duration' => ['nullable', 'in:30_days,permanent,custom'],
            'plan_expires_at' => ['nullable', 'date'],
        ]);

        if ($validated['plan'] === 'free') {
            $user->update([
                'plan' => 'free',
                'plan_expires_at' => null,
            ]);

            return back()->with('status', "Plan {$user->name} diubah ke Free (1×).");
        }

        $tz = config('app.timezone');
        $duration = $validated['duration'] ?? 'permanent';
        $expiresAt = null;

        if ($duration === '30_days') {
            $expiresAt = now($tz)->addDays(30)->endOfDay();
        } elseif ($duration === 'custom' && ! empty($validated['plan_expires_at'])) {
            $expiresAt = Carbon::parse($validated['plan_expires_at'], $tz)->endOfDay();
        }

        $user->update([
            'plan' => $validated['plan'],
            'plan_expires_at' => $expiresAt,
        ]);

        $planLabel = $validated['plan'] === 'ultra' ? 'Ultra (10×)' : 'Pro (5×)';
        $expiryText = $expiresAt ? ' hingga '.$expiresAt->locale('id')->isoFormat('D MMM YYYY') : ' (permanen)';

        return back()->with('status', "Plan {$user->name} diubah ke {$planLabel}{$expiryText}.");
    }

    public function resetQuota(User $user, AiQuotaService $quota): RedirectResponse
    {
        $quota->cycleUsageQuery()
            ->where('user_id', $user->id)
            ->update([
                'vibot_tokens' => 0,
                'voice_tokens' => 0,
            ]);

        return back()->with('status', "Kuota token siklus ini untuk {$user->name} telah direset ke 0.");
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:user,admin'],
        ]);

        if ($request->user()->is($user) && $validated['role'] !== 'admin') {
            return back()->with('warning', 'Kamu tidak dapat menurunkan role admin milikmu sendiri.');
        }

        $user->update([
            'role' => $validated['role'],
        ]);

        $roleLabel = $validated['role'] === 'admin' ? 'Admin' : 'User';

        return back()->with('status', "Role {$user->name} diperbarui menjadi {$roleLabel}.");
    }

    public function settings(AiQuotaService $quota): View
    {
        $cycleRange = $quota->getCurrentCycleRange();

        return view('admin.settings', [
            'freeAiLimit' => $quota->baseFreeDailyTokens(),
            'adminWhatsapp' => trim((string) Setting::get('admin_whatsapp', config('vita.admin_whatsapp', ''))),
            'aiPaused' => (string) Setting::get('ai_paused', '0') === '1',
            'usdToIdrRate' => (float) Setting::get('usd_to_idr_rate', 16000),
            'vibotCostPer1m' => (float) Setting::get('vibot_cost_per_1m_tokens_usd', 0.60),
            'voiceCostPer1m' => (float) Setting::get('voice_cost_per_1m_tokens_usd', 6.00),
            'nextResetLabel' => $cycleRange['next_reset_label'],
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ai_daily_tokens' => ['required', 'integer', 'min:1000', 'max:20000000'],
            'admin_whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]*$/'],
            'ai_paused' => ['nullable', 'in:0,1'],
            'usd_to_idr_rate' => ['sometimes', 'required', 'numeric', 'min:1000', 'max:100000'],
            'vibot_cost_per_1m_tokens_usd' => ['sometimes', 'required', 'numeric', 'min:0', 'max:1000'],
            'voice_cost_per_1m_tokens_usd' => ['sometimes', 'required', 'numeric', 'min:0', 'max:1000'],
        ]);

        $normalizedWa = preg_replace('/\D+/', '', (string) ($validated['admin_whatsapp'] ?? '')) ?? '';

        $payload = [
            'free_ai_daily_tokens' => (string) ((int) $validated['ai_daily_tokens']),
            'admin_whatsapp' => $normalizedWa,
        ];

        if ($request->input('_settings_scope') === 'full' || $request->has('ai_paused')) {
            $payload['ai_paused'] = $request->boolean('ai_paused') ? '1' : '0';
        }

        if (array_key_exists('usd_to_idr_rate', $validated)) {
            $payload['usd_to_idr_rate'] = (string) ((float) $validated['usd_to_idr_rate']);
        }

        if (array_key_exists('vibot_cost_per_1m_tokens_usd', $validated)) {
            $payload['vibot_cost_per_1m_tokens_usd'] = number_format((float) $validated['vibot_cost_per_1m_tokens_usd'], 2, '.', '');
        }

        if (array_key_exists('voice_cost_per_1m_tokens_usd', $validated)) {
            $payload['voice_cost_per_1m_tokens_usd'] = number_format((float) $validated['voice_cost_per_1m_tokens_usd'], 2, '.', '');
        }

        Setting::setMany($payload);
        Setting::hydrateVitaConfig();

        return back()->with('status', 'Pengaturan sistem berhasil disimpan.');
    }

    /**
     * @return array{
     *     series: list<array<string, mixed>>,
     *     vibot_total: int,
     *     voice_total: int
     * }
     */
    private function buildDailyTokenSeries(Carbon $now, int $days): array
    {
        $startDate = $now->copy()->subDays($days - 1)->startOfDay();
        $rawSeries = AiTokenUsage::query()
            ->whereDate('date', '>=', $startDate->toDateString())
            ->selectRaw('DATE(date) as usage_date, COALESCE(SUM(vibot_tokens), 0) as vibot_total, COALESCE(SUM(voice_tokens), 0) as voice_total')
            ->groupByRaw('DATE(date)')
            ->get()
            ->keyBy('usage_date');

        $series = [];
        $maxDailyTokens = 0;
        $vibotTotal = 0;
        $voiceTotal = 0;

        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $day = $now->copy()->subDays($offset);
            $dateKey = $day->toDateString();
            $row = $rawSeries->get($dateKey);
            $vibot = (int) ($row->vibot_total ?? 0);
            $voice = (int) ($row->voice_total ?? 0);
            $total = $vibot + $voice;

            $vibotTotal += $vibot;
            $voiceTotal += $voice;
            $maxDailyTokens = max($maxDailyTokens, $vibot, $voice, $total);

            $series[] = [
                'date' => $dateKey,
                'label' => $day->locale('id')->isoFormat('D MMM'),
                'day_short' => $day->locale('id')->isoFormat('ddd'),
                'is_today' => $offset === 0,
                'vibot_tokens' => $vibot,
                'voice_tokens' => $voice,
                'total_tokens' => $total,
            ];
        }

        $chartScaleMax = max(1, $maxDailyTokens);
        foreach ($series as &$entry) {
            $entry['vibot_height'] = $entry['vibot_tokens'] > 0
                ? max(4, (int) round(($entry['vibot_tokens'] / $chartScaleMax) * 100))
                : 0;
            $entry['voice_height'] = $entry['voice_tokens'] > 0
                ? max(4, (int) round(($entry['voice_tokens'] / $chartScaleMax) * 100))
                : 0;
        }
        unset($entry);

        return [
            'series' => $series,
            'vibot_total' => $vibotTotal,
            'voice_total' => $voiceTotal,
        ];
    }
}
