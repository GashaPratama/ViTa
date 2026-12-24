@extends('layouts.app')

@section('title', 'Pengguna & Plan')

@section('content')
    @include('admin.partials.styles')

    <div class="adm-page">
        <header class="adm-header">
            <div>
                <h1 class="adm-title">Pengguna &amp; Plan</h1>
                <p class="adm-subtitle">Ubah paket akses, atur masa aktif Pro/Ultra, role, atau reset kuota siklus ini · Reset setiap tgl 1 pukul 07:00 WIB</p>
            </div>
            <div class="adm-date-pill adm-mono">
                <span>{{ number_format($users->total(), 0, ',', '.') }} pengguna</span>
            </div>
        </header>

        <section class="adm-card overflow-hidden" aria-label="Daftar manajemen pengguna dan plan">
            <div class="adm-toolbar">
                <div class="adm-filter-group" role="navigation" aria-label="Filter pengguna">
                    @php
                        $filters = [
                            'all' => 'Semua',
                            'free' => 'Free',
                            'pro' => 'Pro',
                            'ultra' => 'Ultra',
                            'admin' => 'Admin',
                        ];
                    @endphp
                    @foreach ($filters as $filterKey => $filterLabel)
                        <a href="{{ route('admin.users', array_filter(['filter' => $filterKey === 'all' ? null : $filterKey, 'q' => $search !== '' ? $search : null])) }}"
                           class="adm-filter-pill {{ $filter === $filterKey ? 'active' : '' }}">
                            {{ $filterLabel }}
                        </a>
                    @endforeach
                </div>

                <form method="get" action="{{ route('admin.users') }}" class="adm-search-form">
                    @if ($filter !== 'all')
                        <input type="hidden" name="filter" value="{{ $filter }}">
                    @endif
                    <input type="search" name="q" value="{{ $search }}" class="adm-search-input" placeholder="Cari nama atau email" aria-label="Cari pengguna">
                    <button type="submit" class="adm-btn">Cari</button>
                    @if ($search !== '')
                        <a href="{{ route('admin.users', array_filter(['filter' => $filter === 'all' ? null : $filter])) }}" class="adm-btn adm-btn-subtle">Reset</a>
                    @endif
                </form>
            </div>

            <div class="table-responsive">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Role</th>
                            <th>Plan</th>
                            <th>Token Siklus Ini</th>
                            <th class="text-end">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $managedUser)
                            @php
                                $cycleUsage = ($cycleUsageMap ?? collect())->get($managedUser->id);
                                $uVibot = (int) ($cycleUsage->vibot_total ?? 0);
                                $uVoice = (int) ($cycleUsage->voice_total ?? 0);
                                $uTotal = $uVibot + $uVoice;
                                $uPlan = $managedUser->effectivePlan();
                                $uIsAdmin = $managedUser->isAdmin();
                                $isSelf = auth()->id() === $managedUser->id;
                                $aiNearLimit = $uPlan === 'free' && $freeAiLimit > 0 && ($uTotal / $freeAiLimit) >= 0.8;
                            @endphp
                            <tr>
                                <td>
                                    <div class="adm-user-cell">
                                        <span class="adm-avatar" aria-hidden="true">
                                            @if ($managedUser->avatar_url)
                                                <img src="{{ $managedUser->avatar_url }}" alt="{{ $managedUser->name }}">
                                            @else
                                                {{ $managedUser->initials }}
                                            @endif
                                        </span>
                                        <div class="min-w-0">
                                            <div class="adm-user-name text-truncate">{{ $managedUser->name }}</div>
                                            <div class="adm-user-email text-truncate">{{ $managedUser->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="adm-badge {{ $uIsAdmin ? 'adm-badge-admin' : 'adm-badge-user' }}">
                                            {{ $uIsAdmin ? 'Admin' : 'User' }}
                                        </span>
                                        @if (! $isSelf)
                                            <form method="post" action="{{ route('admin.users.update-role', $managedUser) }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="role" value="{{ $uIsAdmin ? 'user' : 'admin' }}">
                                                <button type="submit" class="btn btn-link p-0 text-decoration-none" style="font-size: 0.72rem; color: var(--adm-muted);" title="Ubah role {{ $managedUser->name }}">
                                                    {{ $uIsAdmin ? 'Jadikan User' : 'Jadikan Admin' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if ($uPlan === 'ultra')
                                        <div class="d-flex flex-column align-items-start gap-1">
                                            <span class="adm-badge adm-badge-ultra">Ultra · 10×</span>
                                            <span class="adm-mono" style="font-size: 0.7rem; color: var(--adm-muted);">
                                                {{ $managedUser->plan_expires_at ? 's/d '.$managedUser->plan_expires_at->timezone(config('app.timezone'))->locale('id')->isoFormat('D MMM YYYY') : 'Permanen' }}
                                            </span>
                                        </div>
                                    @elseif ($uPlan === 'pro')
                                        <div class="d-flex flex-column align-items-start gap-1">
                                            <span class="adm-badge adm-badge-pro">Pro · 5×</span>
                                            <span class="adm-mono" style="font-size: 0.7rem; color: var(--adm-muted);">
                                                {{ $managedUser->plan_expires_at ? 's/d '.$managedUser->plan_expires_at->timezone(config('app.timezone'))->locale('id')->isoFormat('D MMM YYYY') : 'Permanen' }}
                                            </span>
                                        </div>
                                    @else
                                        <span class="adm-badge adm-badge-free">Free · 1×</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="adm-token-stack adm-mono">
                                        <span class="{{ $aiNearLimit ? 'adm-token-warn' : '' }} fw-semibold">{{ number_format($uTotal, 0, ',', '.') }} token</span>
                                        <span style="font-size: 0.7rem; color: var(--adm-muted);">ViBOT {{ number_format($uVibot, 0, ',', '.') }} · Voice {{ number_format($uVoice, 0, ',', '.') }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="adm-actions">
                                        <button type="button"
                                                class="adm-btn {{ $uPlan === 'free' ? 'adm-btn-primary' : '' }}"
                                                data-bs-toggle="modal"
                                                data-bs-target="#adminSetPlanModal"
                                                data-user-name="{{ $managedUser->name }}"
                                                data-user-email="{{ $managedUser->email }}"
                                                data-current-plan="{{ $uPlan }}"
                                                data-action-url="{{ route('admin.users.update-plan', $managedUser) }}">
                                            Ubah Plan
                                        </button>

                                        <form method="post" action="{{ route('admin.users.reset-quota', $managedUser) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="adm-btn adm-btn-subtle" title="Reset token siklus bulan ini ke 0">
                                                Reset Kuota
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5" style="color: var(--adm-muted);">
                                    Tidak ada pengguna yang cocok dengan filter saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="px-4 py-3 border-top" style="border-color: var(--adm-divider) !important;">
                    {{ $users->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </section>
    </div>

    <div class="modal fade adm-modal" id="adminSetPlanModal" tabindex="-1" aria-labelledby="adminSetPlanModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title fs-5 fw-bold mb-0" id="adminSetPlanModalLabel" style="color: #111315;">Atur Plan Pengguna</h2>
                        <p class="small mb-0 mt-1" id="adminSetPlanUserMeta" style="color: #78716C;"></p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="post" id="adminSetPlanForm" action="">
                    @csrf
                    <div class="modal-body d-flex flex-column gap-3">
                        <div class="d-flex flex-column gap-2">
                            <span class="small fw-semibold" style="color: #111315;">Pilih Paket</span>
                            <label class="adm-radio-option">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="radio" name="plan" value="free" class="form-check-input mt-0">
                                    <span class="small">Free (1×)</span>
                                </div>
                                <span class="adm-mono small" style="color: #78716C;">{{ number_format($freeAiLimit, 0, ',', '.') }} / bulan</span>
                            </label>
                            <label class="adm-radio-option">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="radio" name="plan" value="pro" class="form-check-input mt-0" checked>
                                    <span class="small">Pro (5×)</span>
                                </div>
                                <span class="adm-mono small" style="color: #047857;">{{ number_format($freeAiLimit * 5, 0, ',', '.') }} / bulan</span>
                            </label>
                            <label class="adm-radio-option">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="radio" name="plan" value="ultra" class="form-check-input mt-0">
                                    <span class="small">Ultra (10×)</span>
                                </div>
                                <span class="adm-mono small" style="color: #B91C1C;">{{ number_format($freeAiLimit * 10, 0, ',', '.') }} / bulan</span>
                            </label>
                        </div>

                        <div id="admDurationSection" class="d-flex flex-column gap-2 pt-2" style="border-top: 1px solid var(--adm-divider);">
                            <span class="small fw-semibold" style="color: #111315;">Masa Aktif</span>
                            <label class="adm-radio-option">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="radio" name="duration" value="30_days" class="form-check-input mt-0" checked>
                                    <span class="small">30 Hari</span>
                                </div>
                                <span class="adm-mono small" style="color: #78716C;">{{ now(config('app.timezone'))->addDays(30)->locale('id')->isoFormat('D MMM YYYY') }}</span>
                            </label>

                            <label class="adm-radio-option">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="radio" name="duration" value="permanent" class="form-check-input mt-0">
                                    <span class="small">Permanen (tanpa batas waktu)</span>
                                </div>
                                <span class="adm-mono small" style="color: #78716C;">Permanen</span>
                            </label>

                            <label class="adm-radio-option">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="radio" name="duration" value="custom" class="form-check-input mt-0" id="admDurationCustom">
                                    <span class="small">Tanggal berakhir kustom</span>
                                </div>
                            </label>

                            <div id="admCustomDateWrap" class="pt-1" hidden>
                                <label for="admCustomDateInput" class="form-label small fw-medium" style="color: #44403C;">Berlaku hingga tanggal</label>
                                <input type="date" id="admCustomDateInput" name="plan_expires_at" class="adm-search-input adm-mono" min="{{ now(config('app.timezone'))->addDay()->toDateString() }}">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="adm-btn" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="adm-btn adm-btn-red">Simpan Plan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function () {
            document.body.style.backgroundColor = '#FAF9F6';

            var modalEl = document.getElementById('adminSetPlanModal');
            var formEl = document.getElementById('adminSetPlanForm');
            var metaEl = document.getElementById('adminSetPlanUserMeta');
            var durationSection = document.getElementById('admDurationSection');
            var customWrap = document.getElementById('admCustomDateWrap');
            var customInput = document.getElementById('admCustomDateInput');

            if (!modalEl || !formEl) {
                return;
            }

            function syncPlanDurationVisibility() {
                var selectedPlan = formEl.querySelector('input[name="plan"]:checked');
                var isPaid = selectedPlan && selectedPlan.value !== 'free';
                durationSection.hidden = !isPaid;

                var selectedDuration = formEl.querySelector('input[name="duration"]:checked');
                var isCustom = isPaid && selectedDuration && selectedDuration.value === 'custom';
                customWrap.hidden = !isCustom;
                customInput.required = isCustom;
            }

            modalEl.addEventListener('show.bs.modal', function (event) {
                var trigger = event.relatedTarget;
                if (!trigger) {
                    return;
                }
                formEl.setAttribute('action', trigger.getAttribute('data-action-url') || '');
                var name = trigger.getAttribute('data-user-name') || '';
                var email = trigger.getAttribute('data-user-email') || '';
                var currentPlan = trigger.getAttribute('data-current-plan') || 'free';
                metaEl.textContent = name + ' · ' + email;

                var targetPlan = currentPlan === 'free' ? 'pro' : currentPlan;
                var planRadio = formEl.querySelector('input[name="plan"][value="' + targetPlan + '"]');
                if (planRadio) {
                    planRadio.checked = true;
                }

                var defaultDuration = formEl.querySelector('input[name="duration"][value="30_days"]');
                if (defaultDuration) {
                    defaultDuration.checked = true;
                }
                syncPlanDurationVisibility();
            });

            formEl.querySelectorAll('input[name="plan"], input[name="duration"]').forEach(function (radio) {
                radio.addEventListener('change', syncPlanDurationVisibility);
            });
        })();
    </script>
@endsection
