@extends('layouts.app')

@section('title', 'Tim Kerja')
@section('meta_description', 'Kelola tim kerja di VITA, pantau rata-rata Digital Fatigue dan risiko burnout anggota, serta ekspor laporan ringkasan fokus mingguan.')

@section('content')
    @include('teams.partials.styles')

    <div class="teams-page">
        <header class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <h1 class="tm-page-title">Tim Kerja</h1>
                <p class="tm-page-sub">Kelola kolaborasi jadwal fokus, keseimbangan energi, dan pemantauan risiko burnout bersama timmu.</p>
            </div>
            <span class="tm-quota-badge {{ ! $canAddTeam ? 'is-full' : '' }}" title="Kuota tim untuk paket saat ini">
                {{ $teams->count() }} / {{ $maxTeams === null ? '∞' : $maxTeams.' tim' }}
            </span>
        </header>

        @if ($teams->isEmpty())
            <section class="tm-empty-card my-2" aria-label="Belum memiliki tim">
                <div class="tm-empty-icon" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <h2 class="h4 fw-bold mb-2" style="color: var(--tm-ink); letter-spacing: -0.025em;">Kamu belum tergabung di tim kerja</h2>
                <p class="mx-auto mb-4" style="max-width: 500px; font-size: 0.9rem; color: var(--tm-secondary);">
                    Buat ruang kerja divisi atau tim perusahaan untuk memantau beban fokus dan mencegah burnout anggota, atau gabung menggunakan kode undangan dari Team Lead.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <button class="btn-tm-primary" type="button" data-bs-toggle="modal" data-bs-target="#createTeamModal">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>
                        <span>Buat Tim</span>
                    </button>
                    <button class="btn-tm-outline" type="button" data-bs-toggle="modal" data-bs-target="#joinTeamModal">
                        <span>Gabung Tim</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </button>
                </div>
            </section>
        @else
            <section class="row g-4 mb-4" aria-label="Daftar tim yang diikuti">
                @foreach ($teams as $listedTeam)
                    @php
                        $card = $teamCards[$listedTeam->id] ?? ['member_count' => 1, 'max_members' => null, 'role' => 'Anggota', 'is_leader' => false, 'avg_fatigue' => null];
                        $fatigueScore = $card['avg_fatigue'];
                    @endphp
                    <div class="col-12 col-md-6 col-lg-4">
                        <a href="{{ route('teams.show', $listedTeam) }}" class="vita-nav-link tm-dir-card">
                            <div>
                                <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                    <h2 class="tm-dir-title">{{ $listedTeam->name }}</h2>
                                    <span class="tm-pill {{ $card['is_leader'] ? 'tm-pill-charcoal' : '' }}">{{ $card['role'] }}</span>
                                </div>
                                <div class="small" style="color: var(--tm-muted);">
                                    {{ $listedTeam->category ?: 'Umum' }}
                                </div>
                            </div>

                            <div class="tm-dir-meta tm-mono">
                                <span>
                                    {{ $card['member_count'] }}/{{ $card['max_members'] !== null ? $card['max_members'] : '∞' }} anggota
                                </span>
                                <span style="color: {{ $fatigueScore !== null && $fatigueScore >= 70 ? '#B91C1C' : ($fatigueScore !== null && $fatigueScore >= 45 ? '#92400E' : '#047857') }}; font-weight: 600;">
                                    Fatigue: {{ $fatigueScore === null ? '—' : $fatigueScore.'/100' }}
                                </span>
                            </div>
                        </a>
                    </div>
                @endforeach
            </section>

            <section class="tm-card px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-3" aria-label="Aksi tim kerja">
                <div class="small" style="color: var(--tm-secondary);">
                    @if ($canAddTeam)
                        Buat ruang kerja baru atau gabung ke tim lain dengan kode undangan.
                    @else
                        Batas tim untuk paket saat ini sudah tercapai (<span class="tm-mono">{{ $teams->count() }}/{{ $maxTeams }}</span>).
                    @endif
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button class="btn-tm-primary" type="button" data-bs-toggle="modal" data-bs-target="{{ $canAddTeam ? '#createTeamModal' : '#teamLimitUpgradeModal' }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>
                        <span>Buat Tim</span>
                    </button>
                    <button class="btn-tm-outline" type="button" data-bs-toggle="modal" data-bs-target="{{ $canAddTeam ? '#joinTeamModal' : '#teamLimitUpgradeModal' }}">
                        <span>Gabung Tim</span>
                    </button>
                </div>
            </section>
        @endif

        <div class="modal fade tm-modal" id="createTeamModal" tabindex="-1" aria-labelledby="createTeamModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="post" action="{{ route('teams.store') }}">
                        @csrf
                        <div class="modal-header">
                            <h2 class="modal-title" id="createTeamModalLabel">Buat Tim</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label" for="team-name">Nama Tim / Divisi</label>
                                <input class="form-control @error('name') is-invalid @enderror" id="team-name" name="name" type="text" maxlength="120" value="{{ old('name') }}" placeholder="Contoh: Core Engineering Squad" required>
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="team-category">Departemen / Divisi <span style="color: var(--tm-muted); font-weight: 400;">(opsional)</span></label>
                                <select class="form-select @error('category') is-invalid @enderror" id="team-category" name="category">
                                    <option value="">Pilih departemen...</option>
                                    @foreach ([
                                        'Engineering & IT',
                                        'Product & UI/UX Design',
                                        'Data & AI',
                                        'Marketing & Growth',
                                        'Operations & HR',
                                        'Finance & Legal',
                                        'Business Development & Sales',
                                        'Lainnya',
                                    ] as $dept)
                                        <option value="{{ $dept }}" @selected(old('category') === $dept)>{{ $dept }}</option>
                                    @endforeach
                                </select>
                                @error('category') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label class="form-label" for="team-max-members">Kapasitas Anggota <span style="color: var(--tm-muted); font-weight: 400;">(opsional)</span></label>
                                <input class="form-control tm-mono @error('max_members') is-invalid @enderror" id="team-max-members" name="max_members" type="number" min="2" max="500" value="{{ old('max_members') }}" placeholder="Contoh: 10">
                                <div class="form-text">Kosongkan jika tidak ada batas kapasitas tim.</div>
                                @error('max_members') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn-tm-outline btn-tm-sm" type="button" data-bs-dismiss="modal">Batal</button>
                            <button class="btn-tm-primary" style="height: 36px; font-size: 0.84rem;" type="submit">Buat Tim</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade tm-modal" id="joinTeamModal" tabindex="-1" aria-labelledby="joinTeamModalLabel" aria-hidden="true" data-auto-open="{{ ($invitePrefill !== '' || $errors->has('invite_code')) ? 'true' : 'false' }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="post" action="{{ route('teams.join') }}">
                        @csrf
                        <div class="modal-header">
                            <h2 class="modal-title" id="joinTeamModalLabel">Gabung Tim Kerja</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label" for="join-invite-code">Kode Undangan</label>
                            <input class="form-control @error('invite_code') is-invalid @enderror" id="join-invite-code" name="invite_code" type="text" maxlength="32" value="{{ old('invite_code', $invitePrefill) }}" placeholder="VITA-7K2M" autocomplete="off" required>
                            <div class="form-text mt-2">Masukkan kode undangan dari Team Lead atau manajer divisi (huruf besar atau tanpa tanda hubung tetap diterima).</div>
                            @error('invite_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="modal-footer">
                            <button class="btn-tm-outline btn-tm-sm" type="button" data-bs-dismiss="modal">Batal</button>
                            <button class="btn-tm-primary" style="height: 36px; font-size: 0.84rem;" type="submit">Gabung Tim</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade tm-modal" id="teamLimitUpgradeModal" tabindex="-1" aria-labelledby="teamLimitUpgradeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title" id="teamLimitUpgradeModalLabel">Batas Kapasitas Tim Tercapai</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small mb-0" style="color: var(--tm-secondary); line-height: 1.55;">
                            Paket saat ini mendukung maksimal <strong class="tm-mono" style="color: var(--tm-ink);">{{ $maxTeams ?? 1 }} tim</strong>. Upgrade ke paket <strong style="color: var(--tm-ink);">Pro (maks. 5 tim)</strong> atau <strong style="color: var(--tm-ink);">Ultra (Unlimited)</strong> untuk membuat atau bergabung ke lebih banyak tim kerja.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button class="btn-tm-outline btn-tm-sm" type="button" data-bs-dismiss="modal">Nanti saja</button>
                        <a class="btn-tm-primary" style="height: 36px; font-size: 0.84rem; text-decoration: none;" href="{{ route('plans.index') }}">Lihat Paket &amp; Kuota AI →</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script data-vita-page-script="teams-index">
        (() => {
            document.body.style.backgroundColor = '#FAF9F6';

            const joinModal = document.getElementById('joinTeamModal');
            if (joinModal?.dataset.autoOpen === 'true' && window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(joinModal).show();
            }

            const createModal = document.getElementById('createTeamModal');
            @if ($errors->hasAny(['name', 'category', 'max_members']))
                if (createModal && window.bootstrap) {
                    window.bootstrap.Modal.getOrCreateInstance(createModal).show();
                }
            @endif
        })();
    </script>
@endsection
