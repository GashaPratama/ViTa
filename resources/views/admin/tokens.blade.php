@extends('layouts.app')

@section('title', 'Monitoring Token')

@section('content')
    @include('admin.partials.styles')

    <div class="adm-page">
        <header class="adm-header">
            <div>
                <h1 class="adm-title">Monitoring Token</h1>
                <p class="adm-subtitle">Pantau konsumsi token harian ViBOT dan VITA Live Voice</p>
            </div>
            <div class="adm-filter-group" role="navigation" aria-label="Rentang waktu monitoring token">
                @foreach ([7 => '7 Hari', 14 => '14 Hari', 30 => '30 Hari'] as $rangeValue => $rangeLabel)
                    <a href="{{ route('admin.tokens', ['days' => $rangeValue]) }}" class="adm-filter-pill {{ $days === $rangeValue ? 'active' : '' }}">
                        {{ $rangeLabel }}
                    </a>
                @endforeach
            </div>
        </header>

        <section class="row g-3 mb-4" aria-label="Ringkasan konsumsi token periode terpilih">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="adm-card adm-stat-card">
                    <div class="adm-stat-top">
                        <span class="adm-stat-label">Total Token ({{ $days }} Hari)</span>
                        <span class="adm-stat-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
                        </span>
                    </div>
                    <div>
                        <div class="adm-stat-value adm-mono">{{ number_format($periodTotalTokens, 0, ',', '.') }}</div>
                        <div class="adm-stat-meta mt-1">Gabungan ViBOT dan VITA Live Voice</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="adm-card adm-stat-card">
                    <div class="adm-stat-top">
                        <span class="adm-stat-label">ViBOT Chat ({{ $days }} Hari)</span>
                        <span class="adm-legend-dot" style="background: #111315;" aria-hidden="true"></span>
                    </div>
                    <div>
                        <div class="adm-stat-value adm-mono">{{ number_format($periodVibotTotal, 0, ',', '.') }}</div>
                        <div class="adm-stat-meta mt-1">
                            @php $vibotShare = $periodTotalTokens > 0 ? (int) round(($periodVibotTotal / $periodTotalTokens) * 100) : 0; @endphp
                            <span class="adm-mono">{{ $vibotShare }}%</span> · Est. <span class="adm-mono">${{ number_format($periodVibotCostUsd, 4, '.', ',') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="adm-card adm-stat-card">
                    <div class="adm-stat-top">
                        <span class="adm-stat-label">VITA Live Voice ({{ $days }} Hari)</span>
                        <span class="adm-legend-dot" style="background: #E42313;" aria-hidden="true"></span>
                    </div>
                    <div>
                        <div class="adm-stat-value adm-mono">{{ number_format($periodVoiceTotal, 0, ',', '.') }}</div>
                        <div class="adm-stat-meta mt-1">
                            @php $voiceShare = $periodTotalTokens > 0 ? (int) round(($periodVoiceTotal / $periodTotalTokens) * 100) : 0; @endphp
                            <span class="adm-mono">{{ $voiceShare }}%</span> · Est. <span class="adm-mono">${{ number_format($periodVoiceCostUsd, 4, '.', ',') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="adm-card adm-stat-card">
                    <div class="adm-stat-top">
                        <span class="adm-stat-label">Total Estimasi Biaya</span>
                        <a href="{{ route('admin.settings') }}" class="adm-text-link" style="font-size: 0.72rem;">Tarif →</a>
                    </div>
                    <div>
                        <div class="adm-stat-value adm-mono" style="font-size: 1.38rem;">Rp{{ number_format($periodTotalCostIdr, 0, ',', '.') }}</div>
                        <div class="adm-stat-meta mt-1">
                            <span class="adm-mono fw-semibold" style="color: var(--adm-ink-soft);">${{ number_format($periodTotalCostUsd, 4, '.', ',') }} USD</span>
                        </div>
                        <div class="mt-2" style="font-size: 0.72rem; color: var(--adm-muted); line-height: 1.35;">
                            Estimasi kasar berdasarkan tarif per 1 juta token yang diatur di Pengaturan Sistem.
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="adm-card mb-4" aria-labelledby="adm-full-chart-title">
            <div class="adm-section-head">
                <div>
                    <h2 class="adm-section-title" id="adm-full-chart-title">Grafik Harian ViBOT vs VITA Live Voice</h2>
                    <p class="adm-section-sub">Distribusi pemakaian token selama {{ $days }} hari terakhir</p>
                </div>
                <div class="adm-legend">
                    <span class="adm-legend-item">
                        <span class="adm-legend-dot" style="background: #111315;"></span>
                        <span>ViBOT <strong class="adm-mono">{{ number_format($periodVibotTotal, 0, ',', '.') }}</strong></span>
                    </span>
                    <span class="adm-legend-item">
                        <span class="adm-legend-dot" style="background: #E42313;"></span>
                        <span>VITA Live Voice <strong class="adm-mono">{{ number_format($periodVoiceTotal, 0, ',', '.') }}</strong></span>
                    </span>
                </div>
            </div>

            @php
                $colCount = count($dailySeries);
                $minChartWidth = $days >= 30 ? '920px' : ($days >= 14 ? '620px' : '100%');
                $isSlimBar = $days >= 14;
            @endphp

            <div class="adm-chart-wrap adm-chart-scroll">
                <div style="min-width: {{ $minChartWidth }};">
                    <div class="adm-chart-grid" style="grid-template-columns: repeat({{ $colCount }}, minmax(0, 1fr));" role="img" aria-label="Grafik pemakaian token {{ $days }} hari terakhir">
                        @foreach ($dailySeries as $day)
                            <div class="adm-bar-col" title="{{ $day['label'] }} · ViBOT: {{ number_format($day['vibot_tokens'], 0, ',', '.') }} · Voice: {{ number_format($day['voice_tokens'], 0, ',', '.') }}">
                                <span class="adm-bar-total adm-mono">
                                    {{ $day['total_tokens'] > 0 ? number_format($day['total_tokens'], 0, ',', '.') : '0' }}
                                </span>
                                <div class="adm-bar-pair">
                                    <div class="adm-bar {{ $isSlimBar ? 'is-slim' : '' }} {{ $day['vibot_tokens'] > 0 ? 'adm-bar-vibot' : 'adm-bar-empty' }}" style="height: {{ $day['vibot_tokens'] > 0 ? $day['vibot_height'].'%' : '2px' }};"></div>
                                    <div class="adm-bar {{ $isSlimBar ? 'is-slim' : '' }} {{ $day['voice_tokens'] > 0 ? 'adm-bar-voice' : 'adm-bar-empty' }}" style="height: {{ $day['voice_tokens'] > 0 ? $day['voice_height'].'%' : '2px' }};"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="adm-chart-labels" style="grid-template-columns: repeat({{ $colCount }}, minmax(0, 1fr));">
                        @foreach ($dailySeries as $day)
                            <div class="adm-day-label {{ $day['is_today'] ? 'is-today' : '' }}">
                                @if ($days <= 14)
                                    <div>{{ $day['day_short'] }}</div>
                                @endif
                                <div class="adm-mono" style="font-size: 0.65rem;">{{ $day['label'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <section class="adm-card overflow-hidden" aria-labelledby="adm-top-consumers-title">
            <div class="adm-section-head">
                <div>
                    <h2 class="adm-section-title" id="adm-top-consumers-title">Pengguna Token Tertinggi</h2>
                    <p class="adm-section-sub">Konsumsi kumulatif terbesar dalam {{ $days }} hari terakhir</p>
                </div>
                <span class="adm-mono small" style="color: var(--adm-muted);">{{ $topConsumers->count() }} pengguna aktif</span>
            </div>

            <div class="table-responsive">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Plan</th>
                            <th class="text-end">ViBOT Token</th>
                            <th class="text-end">Voice Token</th>
                            <th class="text-end">Total Token</th>
                            <th class="text-end">Est. Biaya</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topConsumers as $item)
                            @php $consumer = $item['user']; @endphp
                            <tr>
                                <td>
                                    <div class="adm-user-cell">
                                        <span class="adm-avatar" aria-hidden="true">
                                            @if ($consumer->avatar_url)
                                                <img src="{{ $consumer->avatar_url }}" alt="{{ $consumer->name }}">
                                            @else
                                                {{ $consumer->initials }}
                                            @endif
                                        </span>
                                        <div class="min-w-0">
                                            <div class="adm-user-name text-truncate">{{ $consumer->name }}</div>
                                            <div class="adm-user-email text-truncate">{{ $consumer->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @php $consumerPlan = $consumer->effectivePlan(); @endphp
                                    <span class="adm-badge {{ $consumerPlan === 'ultra' ? 'adm-badge-ultra' : ($consumerPlan === 'pro' ? 'adm-badge-pro' : 'adm-badge-free') }}">
                                        {{ $consumerPlan === 'ultra' ? 'Ultra' : ($consumerPlan === 'pro' ? 'Pro' : 'Free') }}
                                    </span>
                                </td>
                                <td class="text-end adm-mono">{{ number_format($item['vibot_total'], 0, ',', '.') }}</td>
                                <td class="text-end adm-mono">{{ number_format($item['voice_total'], 0, ',', '.') }}</td>
                                <td class="text-end adm-mono fw-semibold">{{ number_format($item['combined_total'], 0, ',', '.') }}</td>
                                <td class="text-end adm-mono" style="color: var(--adm-ink-soft);">Rp{{ number_format($item['est_cost_idr'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5" style="color: var(--adm-muted);">
                                    Belum ada catatan pemakaian token dalam {{ $days }} hari terakhir.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <script>
        document.body.style.backgroundColor = '#FAF9F6';
    </script>
@endsection
