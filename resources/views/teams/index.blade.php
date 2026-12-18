@extends('layouts.app')

@section('title', 'Tim Kerja')

@section('content')
    @if ($team === null)
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <div class="section-eyebrow">Digital Workforce</div>
                <h1 class="h2 fw-bold mb-1">Tim Kerja</h1>
                <p class="text-secondary mb-0">Kolaborasi jadwal fokus, keseimbangan energi, dan pemantauan risiko burnout bersama timmu.</p>
            </div>
        </div>

        <section class="vita-card p-4 p-lg-5 text-center my-3" aria-label="Belum memiliki tim">
            <div class="kpi-icon mx-auto mb-3" style="width:4rem;height:4rem;font-size:1.75rem;border-radius:1.25rem;">
                <i class="bi bi-people"></i>
            </div>
            <h2 class="h4 fw-bold mb-2">Kamu belum tergabung di tim perusahaan</h2>
            <p class="text-secondary mx-auto mb-4" style="max-width: 540px;">
                Buat ruang kerja divisi atau tim perusahaan untuk memantau beban fokus dan mencegah burnout anggota, atau gabung menggunakan kode undangan dari Team Lead.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <button class="btn btn-primary px-4 py-2 fw-semibold" type="button" data-bs-toggle="modal" data-bs-target="#createTeamModal">
                    <i class="bi bi-plus-circle me-2"></i>Buat Tim
                </button>
                <button class="btn btn-outline-primary px-4 py-2 fw-semibold" type="button" data-bs-toggle="modal" data-bs-target="#joinTeamModal">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Gabung Tim
                </button>
            </div>
        </section>

        <div class="modal fade" id="createTeamModal" tabindex="-1" aria-labelledby="createTeamModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <form method="post" action="{{ route('teams.store') }}">
                        @csrf
                        <div class="modal-header">
                            <div>
                                <div class="section-eyebrow">Divisi / Tim Perusahaan</div>
                                <h2 class="modal-title fs-5 fw-bold" id="createTeamModalLabel">Buat Tim</h2>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="team-name">Nama Tim / Divisi</label>
                                <input class="form-control @error('name') is-invalid @enderror" id="team-name" name="name" type="text" maxlength="120" value="{{ old('name') }}" placeholder="Contoh: Core Engineering Squad" required>
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="team-category">Departemen / Divisi <span class="text-secondary fw-normal">(opsional)</span></label>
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
                                <label class="form-label fw-semibold" for="team-max-members">Kapasitas Anggota <span class="text-secondary fw-normal">(opsional)</span></label>
                                <input class="form-control @error('max_members') is-invalid @enderror" id="team-max-members" name="max_members" type="number" min="2" max="500" value="{{ old('max_members') }}" placeholder="Contoh: 10">
                                <div class="form-text">Kosongkan jika tidak ada batas kapasitas tim.</div>
                                @error('max_members') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-light" type="button" data-bs-dismiss="modal">Batal</button>
                            <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-1"></i>Buat Tim</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade" id="joinTeamModal" tabindex="-1" aria-labelledby="joinTeamModalLabel" aria-hidden="true" data-auto-open="{{ ($invitePrefill !== '' || $errors->has('invite_code')) ? 'true' : 'false' }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <form method="post" action="{{ route('teams.join') }}">
                        @csrf
                        <div class="modal-header">
                            <div>
                                <div class="section-eyebrow">Undangan tim</div>
                                <h2 class="modal-title fs-5 fw-bold" id="joinTeamModalLabel">Gabung Tim Kerja</h2>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label fw-semibold" for="join-invite-code">Kode Undangan</label>
                            <input class="form-control form-control-lg text-uppercase fw-bold @error('invite_code') is-invalid @enderror" id="join-invite-code" name="invite_code" type="text" maxlength="32" value="{{ old('invite_code', $invitePrefill) }}" placeholder="Contoh: VITA-7K2M" autocomplete="off" required>
                            <div class="form-text">Masukkan kode undangan dari Team Lead atau manajer divisi (huruf besar atau tanpa tanda hubung tetap diterima).</div>
                            @error('invite_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-light" type="button" data-bs-dismiss="modal">Batal</button>
                            <button class="btn btn-primary" type="submit"><i class="bi bi-box-arrow-in-right me-1"></i>Gabung Tim</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @else
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <div class="section-eyebrow">Divisi / Tim Perusahaan</div>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                    <h1 class="h2 fw-bold mb-0">{{ $team->name }}</h1>
                    <span class="badge rounded-pill {{ $isFull ? 'text-bg-warning' : 'text-bg-success' }}">
                        {{ $isFull ? 'Kapasitas penuh' : ($team->max_members !== null ? 'Terbuka' : 'Aktif') }}
                    </span>
                </div>
            </div>
            @if ($currentMembership && (! $isLeader || $team->members->count() === 1))
                <form method="post" action="{{ route('teams.members.remove', [$team, $currentMembership]) }}" data-vita-confirm="{{ $team->members->count() === 1 ? 'Keluar akan membubarkan tim ini. Lanjutkan?' : 'Keluar dari tim kerja ini?' }}" data-vita-confirm-title="Keluar dari Tim" data-vita-confirm-ok="Ya, Keluar">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm" type="submit">
                        <i class="bi bi-box-arrow-left me-1"></i>Keluar dari Tim
                    </button>
                </form>
            @endif
        </div>

        <section class="row g-3 mb-4" aria-label="Informasi dasar tim">
            <div class="col-md-6">
                <article class="vita-card p-4 h-100">
                    <div class="small text-secondary fw-semibold">Departemen / Divisi</div>
                    <div class="h5 fw-bold mt-2 mb-0">{{ $team->category ?: 'Umum' }}</div>
                </article>
            </div>
            <div class="col-md-6">
                <article class="vita-card p-4 h-100">
                    <div class="small text-secondary fw-semibold">Kapasitas Anggota</div>
                    <div class="h5 fw-bold mt-2 mb-0">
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
                <article class="vita-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="small text-secondary fw-semibold">Rata-rata Digital Fatigue</div>
                            <div class="h4 fw-bold mt-2 mb-1">{{ $avgFatigue === null ? 'Belum ada data' : $avgFatigue.'/100' }}</div>
                            <span class="badge rounded-pill {{ $fatigueStatus === 'Tinggi' ? 'text-bg-danger' : ($fatigueStatus === 'Waspada' ? 'text-bg-warning' : ($fatigueStatus === 'Aman' ? 'text-bg-success' : 'text-bg-light text-secondary')) }}">
                                {{ $fatigueStatus }}
                            </span>
                        </div>
                        <span class="kpi-icon flex-shrink-0"><i class="bi bi-activity"></i></span>
                    </div>
                </article>
            </div>
            <div class="col-md-4">
                <article class="vita-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="small text-secondary fw-semibold">Anggota Berisiko Burnout</div>
                            <div class="h4 fw-bold mt-2 mb-1 {{ $burnoutRiskCount > 0 ? 'text-danger' : '' }}">{{ $burnoutRiskCount }} anggota</div>
                            <div class="small text-secondary">Skor kelelahan digital &ge; 70/100.</div>
                        </div>
                        <span class="kpi-icon flex-shrink-0" style="color:#F59E0B;background:#fffbeb;"><i class="bi bi-shield-exclamation"></i></span>
                    </div>
                </article>
            </div>
            <div class="col-md-4">
                <article class="vita-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="small text-secondary fw-semibold">Total Jam Fokus Tim Minggu Ini</div>
                            <div class="h4 fw-bold mt-2 mb-1">{{ number_format($totalFocusHours, 1, ',', '.') }} jam</div>
                            <div class="small text-secondary">Estimasi berisiko lembur: {{ number_format($overtimeRiskHours, 1, ',', '.') }} jam.</div>
                        </div>
                        <span class="kpi-icon flex-shrink-0" style="color:#2563EB;background:#eff6ff;"><i class="bi bi-laptop"></i></span>
                    </div>
                </article>
            </div>
        </section>

        <div class="row g-4">
            <div class="col-lg-7">
                <section class="vita-card p-3 p-lg-4 h-100" aria-labelledby="team-members-heading">
                    <div class="section-eyebrow">Struktur tim</div>
                    <h2 class="h5 fw-bold mt-1 mb-3" id="team-members-heading">Daftar Anggota</h2>
                    <div class="d-grid gap-2">
                        @foreach ($team->members as $member)
                            @php
                                $metrics = $memberMetrics[$member->id] ?? ['fatigue' => null, 'focus_hours' => 0];
                                $memberFatigue = $metrics['fatigue'];
                            @endphp
                            <article class="border rounded-3 p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <span class="kpi-icon flex-shrink-0"><i class="bi {{ $member->role === 'leader' ? 'bi-award-fill' : 'bi-person-fill' }}"></i></span>
                                    <div class="min-w-0">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <span class="fw-bold text-break">{{ $member->user->name }}</span>
                                            @if ($member->role === 'leader')
                                                <span class="badge rounded-pill bg-vita-red text-white">Team Lead</span>
                                            @endif
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center gap-2 mt-1 small">
                                            <span class="badge rounded-pill {{ $memberFatigue === null ? 'text-bg-light text-secondary' : ($memberFatigue >= 70 ? 'text-bg-danger' : ($memberFatigue >= 45 ? 'text-bg-warning' : 'text-bg-success')) }}">
                                                Fatigue: {{ $memberFatigue === null ? 'Belum ada data' : $memberFatigue.'/100' }}
                                            </span>
                                            <span class="text-secondary">{{ number_format($metrics['focus_hours'], 1, ',', '.') }} jam fokus</span>
                                        </div>
                                    </div>
                                </div>

                                @if ($isLeader && $member->user_id !== auth()->id())
                                    <div class="d-flex flex-wrap gap-2">
                                        <form method="post" action="{{ route('teams.members.promote', [$team, $member]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-sm btn-outline-secondary" type="submit">Jadikan Team Lead</button>
                                        </form>
                                        <form method="post" action="{{ route('teams.members.remove', [$team, $member]) }}" data-vita-confirm="Keluarkan {{ $member->user->name }} dari tim?" data-vita-confirm-title="Keluarkan Anggota" data-vita-confirm-ok="Ya, Keluarkan">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Keluarkan</button>
                                        </form>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            </div>

            <div class="col-lg-5">
                <section class="vita-card p-3 p-lg-4 h-100" aria-labelledby="team-invite-heading">
                    <div class="section-eyebrow">Bagikan akses</div>
                    <h2 class="h5 fw-bold mt-1 mb-3" id="team-invite-heading">Undang Anggota</h2>

                    @if ($isFull)
                        <div class="alert alert-warning small mb-3" role="status">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            Tim sudah penuh. Kode ini baru bisa dipakai lagi kalau ada yang keluar.
                        </div>
                    @endif

                    <div class="border rounded-3 p-3 bg-light mb-3">
                        <div class="small text-secondary fw-semibold mb-1">Kode Undangan</div>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <span class="fs-3 fw-bold font-monospace text-primary" id="teamInviteCode">{{ $team->invite_code }}</span>
                            <button class="btn btn-sm btn-primary" type="button" data-copy-target="teamInviteCode" data-copy-label="Kode undangan disalin.">
                                <i class="bi bi-clipboard me-1"></i>Salin kode
                            </button>
                        </div>
                    </div>

                    <div class="border rounded-3 p-3 bg-light mb-3">
                        <div class="small text-secondary fw-semibold mb-1">Tautan Undangan</div>
                        <div class="small text-break font-monospace text-dark mb-2" id="teamInviteUrl">{{ $inviteUrl }}</div>
                        <button class="btn btn-sm btn-outline-primary" type="button" data-copy-target="teamInviteUrl" data-copy-label="Tautan undangan disalin.">
                            <i class="bi bi-link-45deg me-1"></i>Salin tautan
                        </button>
                    </div>

                    @if ($isLeader)
                        <form method="post" action="{{ route('teams.regenerate-code', $team) }}" data-vita-confirm="Ganti kode undangan tim? Kode lama tidak akan berlaku lagi." data-vita-confirm-title="Ganti Kode Undangan" data-vita-confirm-ok="Ya, Ganti">
                            @csrf
                            <button class="btn btn-outline-secondary w-100" type="submit">
                                <i class="bi bi-arrow-repeat me-1"></i>Ganti kode
                            </button>
                        </form>
                    @endif
                </section>
            </div>
        </div>
    @endif

    <script data-vita-page-script="teams">
        (() => {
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
