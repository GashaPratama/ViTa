@extends('layouts.app')

@section('title', $team->name.' · Tim Kerja')

@section('content')
    @include('teams.partials.styles')

    <div class="teams-page">
        <div class="mb-3">
            <a href="{{ route('teams.index') }}" class="vita-nav-link tm-back-link">
                <span aria-hidden="true">←</span>
                <span>Semua Tim</span>
            </a>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <h1 class="tm-page-title">{{ $team->name }}</h1>
                <span class="tm-pill tm-pill-dot {{ $isFull ? 'tm-pill-amber' : 'tm-pill-emerald' }}">
                    {{ $isFull ? 'Kapasitas penuh' : ($team->max_members !== null ? 'Terbuka' : 'Aktif') }}
                </span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if (auth()->user()->canExportTeamReport())
                    <a href="{{ route('teams.report.pdf', $team) }}" target="_blank" rel="noopener noreferrer" class="btn-tm-outline btn-tm-sm" style="height: 36px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="12" x2="12" y1="18" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
                        <span>Export Laporan PDF</span>
                    </a>
                @else
                    <button type="button" class="btn-tm-outline btn-tm-sm" style="height: 36px;" data-bs-toggle="modal" data-bs-target="#teamReportUpgradeModal">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="12" x2="12" y1="18" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
                        <span>Export Laporan PDF</span>
                        <span class="tm-mono" style="padding: 1px 5px; border-radius: 5px; background: #111315; color: #FFFFFF; font-size: 9px; font-weight: 700; letter-spacing: 0.04em;">PRO</span>
                    </button>
                @endif

                @if ($currentMembership && (! $isLeader || $team->members->count() === 1))
                    <form method="post" action="{{ route('teams.members.remove', [$team, $currentMembership]) }}" data-vita-confirm="{{ $team->members->count() === 1 ? 'Keluar akan membubarkan tim ini. Lanjutkan?' : 'Keluar dari tim kerja ini?' }}" data-vita-confirm-title="Keluar dari Tim" data-vita-confirm-ok="Ya, Keluar">
                        @csrf
                        @method('DELETE')
                        <button class="btn-tm-leave" type="submit">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                            <span>Keluar dari Tim</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <section class="row g-3 mb-4" aria-label="Informasi dasar tim">
            <div class="col-md-6">
                <article class="tm-card p-4 h-100">
                    <div class="tm-kpi-label">Departemen / Divisi</div>
                    <div class="tm-info-value">{{ $team->category ?: 'Umum' }}</div>
                </article>
            </div>
            <div class="col-md-6">
                <article class="tm-card p-4 h-100">
                    <div class="tm-kpi-label">Kapasitas Anggota</div>
                    <div class="tm-info-value tm-mono">
                        @if ($team->max_members !== null)
                            {{ $team->members->count() }} dari {{ $team->max_members }} orang
                        @else
                            {{ $team->members->count() }} anggota (Tanpa batas)
                        @endif
                    </div>
                </article>
            </div>
        </section>

        <section class="row g-3 mb-4" aria-label="Analitik Digital Workforce Tim">
            <div class="col-md-4">
                <article class="tm-card p-4 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="tm-kpi-label">Rata-rata Digital Fatigue</span>
                        <span class="tm-kpi-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                        </span>
                    </div>
                    <div class="tm-kpi-value">{{ $avgFatigue === null ? 'Belum ada data' : $avgFatigue.'/100' }}</div>
                    <div class="mt-auto">
                        <span class="tm-pill {{ in_array($fatigueStatus, ['Tinggi', 'Kritis'], true) ? 'tm-pill-red' : ($fatigueStatus === 'Waspada' ? 'tm-pill-amber' : ($fatigueStatus === 'Aman' ? 'tm-pill-emerald' : '')) }}">
                            {{ $fatigueStatus }}
                        </span>
                    </div>
                </article>
            </div>
            <div class="col-md-4">
                <article class="tm-card p-4 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="tm-kpi-label">Anggota Berisiko Burnout</span>
                        <span class="tm-kpi-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                        </span>
                    </div>
                    <div class="tm-kpi-value" style="{{ $burnoutRiskCount > 0 ? 'color: var(--tm-accent);' : '' }}">{{ $burnoutRiskCount }} anggota</div>
                    <div class="tm-subtle mt-auto">Skor kelelahan digital <span class="tm-mono">&ge; 70/100</span>.</div>
                </article>
            </div>
            <div class="col-md-4">
                <article class="tm-card p-4 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="tm-kpi-label">Total Jam Fokus Tim Minggu Ini</span>
                        <span class="tm-kpi-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="12" x="3" y="4" rx="2"/><line x1="2" x2="22" y1="20" y2="20"/></svg>
                        </span>
                    </div>
                    <div class="tm-kpi-value">{{ number_format($totalFocusHours, 1, ',', '.') }} jam</div>
                    <div class="tm-subtle mt-auto">Estimasi berisiko lembur: <span class="tm-mono">{{ number_format($overtimeRiskHours, 1, ',', '.') }} jam</span>.</div>
                </article>
            </div>
        </section>

        <div class="row g-4">
            <div class="col-lg-7">
                <section class="tm-card p-4 h-100" aria-labelledby="team-members-heading">
                    <div class="mb-3 pb-3 border-bottom" style="border-color: var(--tm-divider) !important;">
                        <h2 class="tm-section-title" id="team-members-heading">Daftar Anggota</h2>
                    </div>
                    <div class="d-grid gap-2">
                        @foreach ($team->members as $member)
                            @continue($member->user === null)
                            @php
                                $metrics = $memberMetrics[$member->id] ?? ['fatigue' => null, 'focus_hours' => 0];
                                $memberFatigue = $metrics['fatigue'];
                            @endphp
                            <article class="tm-member-row">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <span class="tm-member-avatar {{ $member->role === 'leader' ? 'is-leader' : '' }}" aria-hidden="true">
                                        @if ($member->user->avatar_url)
                                            <img src="{{ $member->user->avatar_url }}" alt="{{ $member->user->name }}">
                                        @else
                                            {{ $member->user->initials }}
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <span class="fw-semibold small text-break" style="color: var(--tm-ink);">{{ $member->user->name }}</span>
                                            @if ($member->role === 'leader')
                                                <span class="tm-pill tm-pill-charcoal">Team Lead</span>
                                            @endif
                                        </div>
                                        <div class="tm-member-email" title="{{ $member->user->email }}">{{ $member->user->email }}</div>
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
                                    <span class="tm-pill tm-mono {{ $memberFatigue === null ? '' : ($memberFatigue >= 70 ? 'tm-pill-red' : ($memberFatigue >= 45 ? 'tm-pill-amber' : 'tm-pill-emerald')) }}">
                                        Fatigue: {{ $memberFatigue === null ? '—' : $memberFatigue.'/100' }}
                                    </span>
                                    <span class="tm-subtle tm-mono text-nowrap">{{ number_format($metrics['focus_hours'], 1, ',', '.') }} jam fokus</span>

                                    @if ($isLeader && $member->user_id !== auth()->id())
                                        <div class="d-flex flex-wrap gap-1 ms-1">
                                            <form method="post" action="{{ route('teams.members.promote', [$team, $member]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn-tm-outline btn-tm-sm" type="submit">Jadikan Team Lead</button>
                                            </form>
                                            <form method="post" action="{{ route('teams.members.remove', [$team, $member]) }}" data-vita-confirm="Keluarkan {{ $member->user->name }} dari tim?" data-vita-confirm-title="Keluarkan Anggota" data-vita-confirm-ok="Ya, Keluarkan">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn-tm-leave" style="height: 34px; padding-inline: 10px;" type="submit">Keluarkan</button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            </div>

            <div class="col-lg-5">
                <section class="tm-card p-4 h-100" aria-labelledby="team-invite-heading">
                    <div class="mb-3 pb-3 border-bottom" style="border-color: var(--tm-divider) !important;">
                        <h2 class="tm-section-title" id="team-invite-heading">Undang Anggota</h2>
                    </div>

                    @if ($isFull)
                        <div class="tm-warn-banner mb-3" role="status">
                            <i class="bi bi-exclamation-triangle-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
                            <span>Tim sudah penuh. Kode ini baru bisa dipakai lagi kalau ada yang keluar.</span>
                        </div>
                    @endif

                    <div class="tm-invite-box mb-3">
                        <div class="tm-kpi-label mb-2">Kode Undangan</div>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <span class="tm-invite-code" id="teamInviteCode">{{ $team->invite_code }}</span>
                            <button class="btn-tm-charcoal" type="button" data-copy-target="teamInviteCode" data-copy-label="Kode undangan disalin.">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                                <span>Salin kode</span>
                            </button>
                        </div>
                    </div>

                    <div class="tm-invite-box mb-3">
                        <div class="tm-kpi-label">Tautan Undangan</div>
                        <div class="tm-invite-url-row">
                            <div class="tm-invite-url" id="teamInviteUrl" title="{{ $inviteUrl }}">{{ $inviteUrl }}</div>
                            <button class="btn-tm-outline btn-tm-sm flex-shrink-0" type="button" data-copy-target="teamInviteUrl" data-copy-label="Tautan undangan disalin.">
                                <span>Salin tautan</span>
                            </button>
                        </div>
                    </div>

                    @if ($isLeader)
                        <form method="post" action="{{ route('teams.regenerate-code', $team) }}" data-vita-confirm="Ganti kode undangan tim? Kode lama tidak akan berlaku lagi." data-vita-confirm-title="Ganti Kode Undangan" data-vita-confirm-ok="Ya, Ganti">
                            @csrf
                            <button class="btn-tm-outline w-100" style="height: 38px; font-size: 0.84rem;" type="submit">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>
                                <span>Ganti kode</span>
                            </button>
                        </form>
                    @endif
                </section>
            </div>
        </div>

        @if (! auth()->user()->canExportTeamReport())
            <div class="modal fade tm-modal" id="teamReportUpgradeModal" tabindex="-1" aria-labelledby="teamReportUpgradeModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="modal-title" id="teamReportUpgradeModalLabel">Export Laporan Tim (Pro &amp; Ultra)</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small mb-0" style="color: var(--tm-secondary); line-height: 1.55;">
                                Fitur <strong style="color: var(--tm-ink);">Export Laporan Ringkasan Mingguan Tim (PDF)</strong> tersedia di paket <strong style="color: var(--tm-ink);">Pro (5×)</strong> dan <strong style="color: var(--tm-ink);">Ultra (10×)</strong>. Upgrade sekarang untuk mengunduh laporan kelelahan digital dan beban kerja tim.
                            </p>
                        </div>
                        <div class="modal-footer">
                            <button class="btn-tm-outline btn-tm-sm" type="button" data-bs-dismiss="modal">Nanti saja</button>
                            <a class="btn-tm-primary" style="height: 36px; font-size: 0.84rem; text-decoration: none;" href="{{ route('plans.index') }}">Lihat Paket &amp; Kuota AI →</a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script data-vita-page-script="teams-show">
        (() => {
            document.body.style.backgroundColor = '#FAF9F6';

            document.querySelectorAll('[data-copy-target]').forEach((button) => {
                button.addEventListener('click', async () => {
                    const target = document.getElementById(button.dataset.copyTarget);
                    const value = target?.textContent?.trim() || '';
                    if (!value) return;

                    try {
                        if (navigator.clipboard?.writeText) {
                            await navigator.clipboard.writeText(value);
                        } else {
                            const temp = document.createElement('textarea');
                            temp.value = value;
                            temp.style.position = 'fixed';
                            temp.style.opacity = '0';
                            document.body.append(temp);
                            temp.select();
                            document.execCommand('copy');
                            temp.remove();
                        }
                        if (typeof window.showVitaNotification === 'function') {
                            window.showVitaNotification(button.dataset.copyLabel || 'Disalin.');
                        }
                    } catch (error) {
                        if (typeof window.showVitaNotification === 'function') {
                            window.showVitaNotification('Gagal menyalin ke clipboard.', true);
                        }
                    }
                });
            });
        })();
    </script>
@endsection
