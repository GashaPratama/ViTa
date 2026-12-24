@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
    @include('admin.partials.styles')

    <div class="adm-page">
        <header class="adm-header">
            <div>
                <h1 class="adm-title">Admin Dashboard</h1>
                <p class="adm-subtitle">Ringkasan akses paket pengguna dan konsumsi token AI</p>
            </div>
            <div class="adm-date-pill adm-mono">
                <span>{{ now(config('app.timezone'))->locale('id')->isoFormat('dddd, D MMM YYYY') }}</span>
            </div>
        </header>

        @php
            $paidUsersCount = $proUsersCount + ($ultraUsersCount ?? 0);
            $paidShare = $totalUsers > 0 ? (int) round(($paidUsersCount / $totalUsers) * 100) : 0;
        @endphp

        <section class="row g-3 mb-4" aria-label="Ringkasan eksekutif">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="adm-card adm-stat-card">
                    <div class="adm-stat-top">
                        <span class="adm-stat-label">Total Pengguna</span>
                        <span class="adm-stat-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </span>
                    </div>
                    <div>
                        <div class="adm-stat-value adm-mono">{{ number_format($totalUsers, 0, ',', '.') }}</div>
                        <div class="adm-stat-meta mt-1"><span class="adm-mono">+{{ number_format($newUsersLast7Days, 0, ',', '.') }}</span> pengguna baru dalam 7 hari</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="adm-card adm-stat-card">
                    <div class="adm-stat-top">
                        <span class="adm-stat-label">Distribusi Plan</span>
                        <span class="adm-stat-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/></svg>
                        </span>
                    </div>
                    <div>
                        <div class="adm-stat-value adm-mono" style="font-size: 1.15rem;">{{ number_format($freeUsersCount, 0, ',', '.') }} Free · {{ number_format($proUsersCount, 0, ',', '.') }} Pro · {{ number_format($ultraUsersCount ?? 0, 0, ',', '.') }} Ultra</div>
                        <div class="adm-ratio-bar" aria-hidden="true">
                            <div class="adm-ratio-pro" style="width: {{ $paidShare }}%;"></div>
                        </div>
                        <div class="adm-stat-meta mt-1"><span class="adm-mono">{{ $paidShare }}%</span> pengguna di paket berbayar</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="adm-card adm-stat-card">
                    <div class="adm-stat-top">
                        <span class="adm-stat-label">Total Token Hari Ini</span>
                        <span class="adm-stat-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M2 10v4"/><path d="M6 6v12"/><path d="M10 3v18"/><path d="M14 8v8"/><path d="M18 5v14"/><path d="M22 10v4"/></svg>
                        </span>
                    </div>
                    <div>
                        <div class="adm-stat-value adm-mono">{{ number_format($todayTotalTokens, 0, ',', '.') }}</div>
                        <div class="adm-stat-meta mt-1">ViBOT <span class="adm-mono">{{ number_format($todayVibotTokens, 0, ',', '.') }}</span> · Voice <span class="adm-mono">{{ number_format($todayVoiceTokens, 0, ',', '.') }}</span></div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="adm-card adm-stat-card">
                    <div class="adm-stat-top">
                        <span class="adm-stat-label">User Free ≥ 80% Kuota</span>
                        <span class="adm-stat-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg>
                        </span>
                    </div>
                    <div>
                        <div class="adm-stat-value adm-mono {{ $nearLimitFreeUsers > 0 ? 'is-alert' : '' }}">{{ number_format($nearLimitFreeUsers, 0, ',', '.') }}</div>
                        <div class="adm-stat-meta mt-1">Prospek upgrade mendekati batas siklus ini</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="row g-3 mb-4" aria-label="Ringkasan token dan pengguna terbaru">
            <div class="col-12 col-lg-7">
                <div class="adm-card h-100 d-flex flex-column">
                    <div class="adm-section-head">
                        <div>
                            <h2 class="adm-section-title">Token 7 Hari Terakhir</h2>
                            <p class="adm-section-sub">ViBOT <span class="adm-mono">{{ number_format($weeklyVibotTotal, 0, ',', '.') }}</span> · Voice <span class="adm-mono">{{ number_format($weeklyVoiceTotal, 0, ',', '.') }}</span></p>
                        </div>
                        <a href="{{ route('admin.tokens') }}" class="adm-text-link">Lihat detail →</a>
                    </div>

                    <div class="adm-chart-wrap flex-grow-1 d-flex flex-column justify-content-between">
                        <div class="adm-legend mb-2">
                            <span class="adm-legend-item">
                                <span class="adm-legend-dot" style="background: #111315;"></span>
                                <span>ViBOT</span>
                            </span>
                            <span class="adm-legend-item">
                                <span class="adm-legend-dot" style="background: #E42313;"></span>
                                <span>VITA Live Voice</span>
                            </span>
                        </div>
                        <div>
                            <div class="adm-chart-grid is-compact" style="grid-template-columns: repeat(7, minmax(0, 1fr));" role="img" aria-label="Ringkasan grafik token 7 hari terakhir">
                                @foreach ($dailySeries as $day)
                                    <div class="adm-bar-col" title="{{ $day['label'] }} · ViBOT: {{ number_format($day['vibot_tokens'], 0, ',', '.') }} · Voice: {{ number_format($day['voice_tokens'], 0, ',', '.') }}">
                                        <span class="adm-bar-total adm-mono">{{ $day['total_tokens'] > 0 ? number_format($day['total_tokens'], 0, ',', '.') : '0' }}</span>
                                        <div class="adm-bar-pair">
                                            <div class="adm-bar {{ $day['vibot_tokens'] > 0 ? 'adm-bar-vibot' : 'adm-bar-empty' }}" style="height: {{ $day['vibot_tokens'] > 0 ? $day['vibot_height'].'%' : '2px' }};"></div>
                                            <div class="adm-bar {{ $day['voice_tokens'] > 0 ? 'adm-bar-voice' : 'adm-bar-empty' }}" style="height: {{ $day['voice_tokens'] > 0 ? $day['voice_height'].'%' : '2px' }};"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="adm-chart-labels" style="grid-template-columns: repeat(7, minmax(0, 1fr));">
                                @foreach ($dailySeries as $day)
                                    <div class="adm-day-label {{ $day['is_today'] ? 'is-today' : '' }}">
                                        <div>{{ $day['day_short'] }}</div>
                                        <div class="adm-mono" style="font-size: 0.66rem;">{{ $day['label'] }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="adm-card h-100 d-flex flex-column overflow-hidden">
                    <div class="adm-section-head">
                        <div>
                            <h2 class="adm-section-title">5 Pengguna Terbaru</h2>
                            <p class="adm-section-sub">Akun yang terakhir bergabung ke VITA</p>
                        </div>
                        <a href="{{ route('admin.users') }}" class="adm-text-link">Kelola semua →</a>
                    </div>

                    <ul class="adm-latest-list flex-grow-1">
                        @forelse ($latestUsers as $recentUser)
                            <li class="adm-latest-item">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <span class="adm-avatar" aria-hidden="true">
                                        @if ($recentUser->avatar_url)
                                            <img src="{{ $recentUser->avatar_url }}" alt="{{ $recentUser->name }}">
                                        @else
                                            {{ $recentUser->initials }}
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <div class="adm-user-name text-truncate">{{ $recentUser->name }}</div>
                                        <div class="adm-user-email text-truncate">{{ $recentUser->email }}</div>
                                    </div>
                                </div>
                                @php $recentPlan = $recentUser->effectivePlan(); @endphp
                                <span class="adm-badge {{ $recentPlan === 'ultra' ? 'adm-badge-ultra' : ($recentPlan === 'pro' ? 'adm-badge-pro' : 'adm-badge-free') }}">
                                    {{ $recentPlan === 'ultra' ? 'Ultra' : ($recentPlan === 'pro' ? 'Pro' : 'Free') }}
                                </span>
                            </li>
                        @empty
                            <li class="adm-latest-item justify-content-center py-5" style="color: var(--adm-muted);">
                                Belum ada pengguna terdaftar.
                            </li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </section>

        <section class="row g-3" aria-label="Konfigurasi sistem dan prospek upgrade hari ini">
            <div class="col-12 col-lg-6">
                <div class="adm-card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="adm-section-head">
                            <div>
                                <h2 class="adm-section-title">Konfigurasi Sistem</h2>
                                <p class="adm-section-sub">Batas kuota aktif untuk paket Free</p>
                            </div>
                            <button type="button" class="adm-btn" data-bs-toggle="modal" data-bs-target="#adminEditSettingsModal">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                                <span>Edit</span>
                            </button>
                        </div>

                        <div class="px-4 py-2">
                            <div class="py-3" style="border-bottom: 1px solid var(--adm-divider);">
                                <div class="d-flex align-items-center justify-content-between gap-3">
                                    <span class="small fw-medium" style="color: var(--adm-ink-soft);">Limit AI Bulanan (Free)</span>
                                    <span class="adm-mono small fw-semibold" style="color: var(--adm-ink);">{{ number_format($freeAiLimit, 0, ',', '.') }} token / bulan</span>
                                </div>
                                <div class="adm-mono mt-1" style="font-size: 0.7rem; color: var(--adm-muted);">
                                    Pro (5×): {{ number_format($freeAiLimit * 5, 0, ',', '.') }} · Ultra (10×): {{ number_format($freeAiLimit * 10, 0, ',', '.') }}
                                </div>
                                <div class="mt-1" style="font-size: 0.7rem; color: var(--adm-muted);">
                                    Reset setiap tgl 1 pukul 07:00 WIB @if (! empty($nextResetLabel)) · Berikutnya: <span class="adm-mono">{{ $nextResetLabel }}</span> @endif
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between gap-3 py-3">
                                <span class="small fw-medium" style="color: var(--adm-ink-soft);">Admin WhatsApp</span>
                                <span class="adm-mono small fw-semibold" style="color: {{ $adminWhatsapp !== '' ? 'var(--adm-ink)' : 'var(--adm-muted)' }};">{{ $adminWhatsapp !== '' ? $adminWhatsapp : 'Belum diatur' }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="px-4 py-3 d-flex flex-wrap align-items-center gap-2" style="border-top: 1px solid var(--adm-divider); background: #FAF9F6; border-radius: 0 0 16px 16px;">
                        <a href="{{ route('admin.users') }}" class="adm-btn adm-btn-primary">Kelola Pengguna →</a>
                        <a href="{{ route('admin.tokens') }}" class="adm-btn">Detail Token →</a>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6">
                <div class="adm-card h-100 d-flex flex-column">
                    <div class="adm-section-head">
                        <div>
                            <h2 class="adm-section-title">Pemakaian Tertinggi Siklus Ini</h2>
                            <p class="adm-section-sub">Pengguna Free dengan konsumsi token terbesar bulan ini</p>
                        </div>
                        <a href="{{ route('admin.users', ['filter' => 'free']) }}" class="adm-text-link">Lihat Free →</a>
                    </div>

                    <div class="p-4 flex-grow-1 d-flex flex-column justify-content-center">
                        @forelse ($topFreeToday as $prospect)
                            @php $prospectUser = $prospect['user']; @endphp
                            <div class="{{ ! $loop->last ? 'mb-3 pb-3' : '' }}" @if (! $loop->last) style="border-bottom: 1px solid var(--adm-divider);" @endif>
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                    <div class="min-w-0">
                                        <span class="fw-semibold small" style="color: var(--adm-ink);">{{ $prospectUser->name }}</span>
                                        <span class="adm-mono ms-2" style="font-size: 0.72rem; color: var(--adm-muted);">{{ number_format($prospect['total_tokens'], 0, ',', '.') }} token</span>
                                    </div>
                                    <span class="adm-mono small fw-semibold" style="color: {{ $prospect['is_high'] ? 'var(--adm-red)' : 'var(--adm-ink)' }};">{{ $prospect['percent'] }}%</span>
                                </div>
                                <div class="adm-ratio-bar mt-2" aria-hidden="true">
                                    <div style="width: {{ max(2, $prospect['percent']) }}%; height: 100%; background: {{ $prospect['is_high'] ? '#E42313' : '#111315' }};"></div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4 small" style="color: var(--adm-muted);">
                                Belum ada aktivitas pemakaian token pada siklus ini.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="modal fade adm-modal" id="adminEditSettingsModal" tabindex="-1" aria-labelledby="adminEditSettingsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title fs-5 fw-bold mb-0" id="adminEditSettingsModalLabel" style="color: #111315;">Edit Konfigurasi Sistem</h2>
                        <p class="small mb-0 mt-1" style="color: #78716C;">Perubahan berlaku langsung untuk batas kuota akun Free dan kontak WhatsApp upgrade</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="post" action="{{ route('admin.settings.update') }}">
                    @csrf
                    <div class="modal-body d-flex flex-column gap-3">
                        <div>
                            <label for="admAiLimitInput" class="form-label small fw-semibold mb-1" style="color: #111315;">Limit AI Bulanan (Free)</label>
                            <div class="input-group">
                                <input type="number" id="admAiLimitInput" name="ai_daily_tokens" value="{{ old('ai_daily_tokens', $freeAiLimit) }}" min="1000" max="20000000" step="1000" required class="form-control adm-search-input adm-mono" style="border-top-right-radius: 0; border-bottom-right-radius: 0;">
                                <span class="input-group-text adm-mono small" style="background: #FAF9F6; border-color: rgba(214, 211, 209, 0.9); color: #78716C; border-top-right-radius: 10px; border-bottom-right-radius: 10px;">token / bulan</span>
                            </div>
                            <div id="admModalAiPreview" class="adm-mono mt-1" style="font-size: 0.7rem; color: #78716C;">
                                Pro (5×): {{ number_format($freeAiLimit * 5, 0, ',', '.') }} · Ultra (10×): {{ number_format($freeAiLimit * 10, 0, ',', '.') }}
                            </div>
                            <div class="mt-1" style="font-size: 0.7rem; color: #78716C;">Reset setiap tgl 1 pukul 07:00 WIB</div>
                        </div>

                        <div>
                            <label for="admWhatsappInput" class="form-label small fw-semibold mb-1" style="color: #111315;">Admin WhatsApp</label>
                            <input type="text" id="admWhatsappInput" name="admin_whatsapp" value="{{ old('admin_whatsapp', $adminWhatsapp) }}" placeholder="628xxxxxxxxxx" class="adm-search-input adm-mono">
                            <div class="small mt-1" style="color: #78716C; font-size: 0.74rem;">Gunakan kode negara tanpa tanda +, misalnya 6285326994413. Kosongkan jika belum diatur.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="adm-btn" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="adm-btn adm-btn-red">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function () {
            document.body.style.backgroundColor = '#FAF9F6';

            function bindMultiplierPreview(inputId, previewId) {
                var input = document.getElementById(inputId);
                var preview = document.getElementById(previewId);
                if (!input || !preview) return;
                input.addEventListener('input', function () {
                    var val = Math.max(0, parseInt(input.value || '0', 10) || 0);
                    preview.textContent = 'Pro (5×): ' + (val * 5).toLocaleString('id-ID') + ' · Ultra (10×): ' + (val * 10).toLocaleString('id-ID');
                });
            }

            bindMultiplierPreview('admAiLimitInput', 'admModalAiPreview');
        })();
    </script>
@endsection
