@extends('layouts.app')

@section('title', 'Pusat Persetujuan')
@section('meta_description', 'Tinjau, edit, setujui, atau tolak draf rekomendasi jadwal dari agen AI VITA sebelum aktif di kalendermu melalui kendali Human-in-the-Loop.')

@section('content')
    @php
        $weekdays = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];
        $triggerLabels = [
            'voice' => 'Voice',
            'chat' => 'Chat',
            'profile_update' => 'Pembaruan profil',
            'hitl_approval' => 'Persetujuan HITL',
        ];
        $categoryLabels = [
            'deep_work' => 'Aktivitas Harian (Fokus / Kuliah / Kerja)',
            'gym' => 'Jadwal Olahraga & Pemulihan',
            'leisure' => 'Aktivitas Harian (Istirahat / Santai)',
            'eye_break' => 'Jeda Mata',
            'meal_reminder' => 'Pengingat Makan',
        ];
    @endphp
    <style>
        :root {
            --ap-bg: #FAF9F6;
            --ap-white: #FFFFFF;
            --ap-charcoal: #111315;
            --ap-ink: #1C1917;
            --ap-secondary: #57534E;
            --ap-muted: #78716C;
            --ap-border: #E7E5E4;
            --ap-border-strong: #D6D3D1;
            --ap-divider: #F5F5F4;
            --ap-accent: #E42313;
            --ap-accent-hover: #C81E10;
            --ap-ease: cubic-bezier(0.22, 1, 0.36, 1);
            --ap-shadow: 0 1px 2px rgba(28, 25, 23, 0.04), 0 4px 12px rgba(28, 25, 23, 0.03);
        }

        .ap-mono {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
        }

        .ap-page-title {
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.15;
            color: var(--ap-ink);
            margin: 0 0 6px;
        }

        .ap-page-sub {
            font-size: 0.92rem;
            color: var(--ap-secondary);
            margin: 0;
        }

        .ap-card {
            background: var(--ap-white);
            border: 1px solid rgba(231, 229, 228, 0.95);
            border-radius: 14px;
            box-shadow: var(--ap-shadow);
        }

        .ap-section-title {
            font-size: 1.02rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--ap-ink);
            margin: 0;
        }

        .ap-subtle {
            font-size: 0.8rem;
            color: var(--ap-muted);
            line-height: 1.5;
        }

        /* 2-Column Summary Strip */
        .ap-summary-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px;
        }

        .ap-summary-col + .ap-summary-col {
            padding-left: 24px;
            border-left: 1px solid var(--ap-divider);
        }

        .ap-summary-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--ap-secondary);
            margin-bottom: 6px;
        }

        .ap-summary-value {
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--ap-ink);
        }

        /* Pills & Badges */
        .ap-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 600;
            border: 1px solid var(--ap-border);
            background: #F5F5F4;
            color: var(--ap-secondary);
            white-space: nowrap;
        }

        .ap-pill-emerald {
            background: #ECFDF5;
            color: #047857;
            border-color: #A7F3D0;
        }

        .ap-pill-amber {
            background: #FFFBEB;
            color: #92400E;
            border-color: #FDE68A;
        }

        .ap-pill-red {
            background: #FEF2F2;
            color: #B91C1C;
            border-color: #FECACA;
        }

        .ap-pill-charcoal {
            background: var(--ap-charcoal);
            color: var(--ap-white);
            border-color: var(--ap-charcoal);
        }

        /* Category Filter Tabs */
        .ap-filter-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 16px;
        }

        .ap-filter-tab {
            display: inline-flex;
            align-items: center;
            height: 32px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid var(--ap-border);
            background: var(--ap-white);
            color: var(--ap-secondary);
            font-size: 0.78rem;
            font-weight: 500;
            text-decoration: none;
            transition: background-color 150ms var(--ap-ease), border-color 150ms var(--ap-ease), color 150ms var(--ap-ease);
        }

        .ap-filter-tab:hover {
            background: var(--ap-bg);
            border-color: var(--ap-border-strong);
            color: var(--ap-ink);
        }

        .ap-filter-tab.is-active {
            background: var(--ap-charcoal);
            border-color: var(--ap-charcoal);
            color: var(--ap-white);
            font-weight: 600;
        }

        /* Draft Cards */
        .ap-draft-card {
            background: var(--ap-white);
            border: 1px solid var(--ap-border);
            border-radius: 12px;
            padding: 20px;
        }

        .ap-reason-box {
            border-radius: 10px;
            padding: 12px 14px;
            margin: 14px 0 16px;
            background: var(--ap-bg);
            border: 1px solid var(--ap-border);
            border-left: 3px solid #047857;
            font-size: 0.84rem;
            color: var(--ap-secondary);
        }

        .ap-reason-box.is-override {
            background: #FFFBEB;
            border-color: #FDE68A;
            border-left-color: #D97706;
            color: #78350F;
        }

        .ap-meta-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 8px;
            background: var(--ap-bg);
            border: 1px solid var(--ap-border);
            font-size: 0.78rem;
            color: var(--ap-secondary);
        }

        .ap-meta-chip strong { color: var(--ap-ink); font-weight: 600; }

        /* Buttons */
        .btn-ap-primary {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 38px;
            padding-inline: 16px;
            border-radius: 8px;
            border: 1px solid var(--ap-accent);
            background: var(--ap-accent);
            color: var(--ap-white);
            font-size: 0.84rem;
            font-weight: 600;
            transition: background-color 150ms var(--ap-ease), transform 150ms var(--ap-ease);
        }

        .btn-ap-primary:hover {
            background: var(--ap-accent-hover);
            border-color: var(--ap-accent-hover);
            color: var(--ap-white);
            transform: translateY(-1px);
        }

        .btn-ap-outline {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 38px;
            padding-inline: 14px;
            border-radius: 8px;
            border: 1px solid var(--ap-border-strong);
            background: var(--ap-white);
            color: #292524;
            font-size: 0.84rem;
            font-weight: 600;
            transition: background-color 150ms var(--ap-ease), border-color 150ms var(--ap-ease);
        }

        .btn-ap-outline:hover {
            background: var(--ap-bg);
            border-color: #A8A29E;
            color: var(--ap-ink);
        }

        .btn-ap-danger {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 38px;
            padding-inline: 14px;
            border-radius: 8px;
            border: 1px solid #FECACA;
            background: var(--ap-white);
            color: #B91C1C;
            font-size: 0.84rem;
            font-weight: 600;
            transition: background-color 150ms var(--ap-ease), border-color 150ms var(--ap-ease);
        }

        .btn-ap-danger:hover {
            background: #FEF2F2;
            border-color: #FCA5A5;
            color: #991B1B;
        }

        /* Dashed Empty State */
        .ap-empty {
            border: 1.5px dashed var(--ap-border);
            background: rgba(250, 249, 246, 0.7);
            border-radius: 12px;
            padding: 40px 20px;
            text-align: center;
        }

        .ap-empty-icon {
            width: 44px;
            height: 44px;
            margin: 0 auto 12px;
            border-radius: 999px;
            background: #ECFDF5;
            border: 1px solid #A7F3D0;
            color: #047857;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* Tables */
        .ap-table-wrap {
            border: 1px solid var(--ap-border);
            border-radius: 10px;
            overflow: auto;
            max-height: 360px;
            scrollbar-width: thin;
            scrollbar-color: #D6D3D1 transparent;
        }

        .ap-table {
            width: 100%;
            margin: 0;
            border-collapse: collapse;
            font-size: 0.84rem;
        }

        .ap-table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: #FAF9F6;
            color: var(--ap-muted);
            font-size: 0.74rem;
            font-weight: 600;
            padding: 10px 14px;
            border-bottom: 1px solid var(--ap-border);
            text-align: left;
            white-space: nowrap;
        }

        .ap-table tbody td {
            padding: 12px 14px;
            border-bottom: 1px solid var(--ap-divider);
            color: var(--ap-ink);
            vertical-align: middle;
        }

        .ap-table tbody tr:last-child td { border-bottom: 0; }

        .ap-table tbody tr:hover td { background: rgba(250, 249, 246, 0.75); }

        .ap-tool-chip {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 6px;
            background: var(--ap-bg);
            border: 1px solid var(--ap-border);
            color: var(--ap-secondary);
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-size: 0.72rem;
            margin: 0 4px 4px 0;
        }

        /* Modals */
        .ap-modal.fade .modal-dialog {
            transform: translate3d(0, 10px, 0) scale(0.985);
            transition: transform 180ms var(--ap-ease);
            will-change: transform;
        }
        .ap-modal.show .modal-dialog { transform: translate3d(0, 0, 0) scale(1); }
        .ap-modal .modal-content {
            border: 1px solid var(--ap-border);
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(28, 25, 23, 0.14);
        }
        .ap-modal .modal-header { border-bottom: 1px solid var(--ap-divider); }
        .ap-modal .form-control,
        .ap-modal .form-select {
            height: 42px;
            border: 1px solid var(--ap-border);
            border-radius: 8px;
        }
        .ap-modal .form-control:focus,
        .ap-modal .form-select:focus {
            border-color: var(--ap-accent);
            box-shadow: 0 0 0 3px rgba(228, 35, 19, 0.12);
        }

        @media (max-width: 767.98px) {
            .ap-summary-grid { grid-template-columns: 1fr; gap: 16px; }
            .ap-summary-col + .ap-summary-col {
                padding-left: 0;
                padding-top: 16px;
                border-left: 0;
                border-top: 1px solid var(--ap-divider);
            }
        }
    </style>

    <div class="approvals-page">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
            <div>
                <h1 class="ap-page-title">Pusat Persetujuan</h1>
                <p class="ap-page-sub">VITA menyiapkan rekomendasi. Kamu memutuskan apa yang masuk ke jadwal aktif.</p>
            </div>
        </div>

        <section class="ap-card p-4 mb-4" aria-label="Beban fokus dan keseimbangan energi">
            <div class="ap-summary-grid">
                <div class="ap-summary-col">
                    <div class="ap-summary-label">Beban Fokus (Jam)</div>
                    <div class="ap-summary-value ap-mono">{{ intdiv($weeklyFocusMinutes, 60) }} jam {{ $weeklyFocusMinutes % 60 }} menit <span style="font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 500; font-size: 0.85rem; color: var(--ap-muted);">terjadwal per minggu</span></div>
                </div>
                <div class="ap-summary-col">
                    <div class="ap-summary-label">Status Keseimbangan Energi</div>
                    <div class="ap-summary-value">Data belum cukup</div>
                    <div class="ap-subtle mt-1">Olahraga selesai minggu ini: <span class="ap-mono fw-semibold" style="color: var(--ap-ink);">{{ intdiv($weeklyRecoveryMinutes, 60) }} jam {{ $weeklyRecoveryMinutes % 60 }} menit</span>. Bukan penilaian kesehatan.</div>
                </div>
            </div>
        </section>

        <section class="ap-card p-4 mb-4">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-3 pb-3 border-bottom" style="border-color: var(--ap-divider) !important;">
                <h2 class="ap-section-title">Draf rekomendasi aktivitas</h2>
                <span class="ap-pill ap-mono {{ $pendingRecommendationCount > 0 ? 'ap-pill-red' : '' }}">{{ $pendingRecommendationCount }} pending</span>
            </div>

            <nav class="ap-filter-nav" aria-label="Filter draf rekomendasi">
                <a class="ap-filter-tab {{ $selectedCategory === null ? 'is-active' : '' }}" href="{{ route('approvals.index') }}" @if ($selectedCategory === null) aria-current="page" @endif>Semua</a>
                <a class="ap-filter-tab {{ $selectedCategory === 'deep_work' ? 'is-active' : '' }}" href="{{ route('approvals.index', ['category' => 'deep_work']) }}" @if ($selectedCategory === 'deep_work') aria-current="page" @endif>Pekerjaan</a>
                <a class="ap-filter-tab {{ $selectedCategory === 'gym' ? 'is-active' : '' }}" href="{{ route('approvals.index', ['category' => 'gym']) }}" @if ($selectedCategory === 'gym') aria-current="page" @endif>Olahraga</a>
                <a class="ap-filter-tab {{ $selectedCategory === 'leisure' ? 'is-active' : '' }}" href="{{ route('approvals.index', ['category' => 'leisure']) }}" @if ($selectedCategory === 'leisure') aria-current="page" @endif>Santai</a>
                <a class="ap-filter-tab {{ $selectedCategory === 'eye_break' ? 'is-active' : '' }}" href="{{ route('approvals.index', ['category' => 'eye_break']) }}" @if ($selectedCategory === 'eye_break') aria-current="page" @endif>Jeda Mata</a>
                <a class="ap-filter-tab {{ $selectedCategory === 'meal_reminder' ? 'is-active' : '' }}" href="{{ route('approvals.index', ['category' => 'meal_reminder']) }}" @if ($selectedCategory === 'meal_reminder') aria-current="page" @endif>Pengingat Makan</a>
            </nav>

            <div style="max-height: 480px; overflow-y: auto; scrollbar-width: thin; padding-right: 4px;">
                <div class="d-grid gap-3">
                    @forelse ($pendingGroups as $group)
                        @php
                            $recommendation = $group['recommendation'];
                            $collapseId = 'routine-'.$recommendation->id;
                            $reasonText = $recommendation->ai_reasoning ?? 'Alasan belum tersedia.';
                            $isShieldOverride = ($group['is_burnout_shield'] ?? false) || str_contains($reasonText, '[Burnout Shield]');
                        @endphp
                        <article class="ap-draft-card">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                                <div class="min-w-0 flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                        <span class="ap-pill {{ $recommendation->activity_category === 'deep_work' ? 'ap-pill-charcoal' : ($recommendation->activity_category === 'gym' ? 'ap-pill-red' : '') }}">
                                            {{ $categoryLabels[$recommendation->activity_category] ?? $recommendation->activity_category }}
                                        </span>
                                        @if ($group['burnout_shield'])
                                            <span class="ap-pill ap-pill-amber">Burnout Shield · Di Luar Jam/Hari Kerja</span>
                                        @endif
                                        @if ($recommendation->is_revision)
                                            <span class="ap-pill">Perubahan jadwal aktif</span>
                                        @endif
                                    </div>

                                    @if ($recommendation->is_revision)
                                        <div class="ap-subtle mb-2">
                                            @if ($recommendation->replacedSchedule)
                                                Menggantikan {{ $recommendation->replacedSchedule->title }}: <span class="ap-mono">{{ $weekdays[$recommendation->replacedSchedule->day_of_week] ?? $recommendation->replacedSchedule->day_of_week }}@if ($recommendation->replacedSchedule->formattedTimeRange()) · {{ $recommendation->replacedSchedule->formattedTimeRange() }}@endif</span>
                                            @else
                                                Jadwal aktif asal tidak lagi tersedia; perubahan tidak dapat diterapkan.
                                            @endif
                                        </div>
                                    @endif

                                    <h3 class="h6 fw-bold mb-1" style="color: var(--ap-ink);">{{ $recommendation->workout_type }}</h3>
                                    <div class="ap-subtle ap-mono">
                                        {{ $group['day_summary'] }}@if ($recommendation->formattedTimeRange()) · {{ $recommendation->formattedTimeRange() }}@endif
                                    </div>

                                    @if (! $group['is_routine'] && isset($weekdays[$recommendation->day_of_week]))
                                        <div class="ap-subtle mt-1">Jadwal berikutnya jika disetujui: <span class="ap-mono">{{ $recommendation->nextOccurrence()->locale('id')->isoFormat('dddd, D MMM YYYY') }}</span>{{ in_array($recommendation->activity_category, ['eye_break', 'meal_reminder'], true) ? ' · berulang mingguan' : '' }}</div>
                                    @elseif (! isset($weekdays[$recommendation->day_of_week]))
                                        <div class="small mt-1" style="color: #DC2626;">Hari jadwal tidak dikenal. Edit detail sebelum menyetujui.</div>
                                    @endif

                                    @if ($group['conflict_messages'] !== [])
                                        <div class="mt-2">
                                            <span class="ap-pill ap-pill-amber text-wrap text-start fw-normal">
                                                Info bentrok: {{ \Illuminate\Support\Str::limit($group['conflict_messages'][0], 90) }}
                                                @if (count($group['conflict_messages']) > 1) · +{{ count($group['conflict_messages']) - 1 }} lainnya @endif
                                            </span>
                                        </div>
                                    @endif

                                    @if ($recommendation->activity_category === 'deep_work' && $recommendation->duration_minutes)
                                        <div class="small fw-semibold mt-2" style="color: var(--ap-ink);">Beban fokus draf: <span class="ap-mono">{{ number_format($recommendation->duration_minutes / 60, 2, ',', '.') }} jam</span> · belum disetujui</div>
                                    @endif

                                    @if ($recommendation->activity_category === 'gym' || $recommendation->focus_area !== null || $recommendation->location !== null)
                                        <div class="d-flex flex-wrap gap-2 mt-3">
                                            @if ($recommendation->activity_category === 'gym' || $recommendation->focus_area !== null)
                                                <span class="ap-meta-chip"><strong>Fokus Latihan:</strong> {{ $recommendation->focus_area ?? 'Belum ditentukan' }}</span>
                                            @endif
                                            @if ($recommendation->activity_category === 'gym' || $recommendation->location !== null)
                                                <span class="ap-meta-chip"><strong>Lokasi:</strong> {{ $recommendation->location ?? 'Belum ditentukan' }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                <div class="d-flex flex-column align-items-end gap-2">
                                    @if ($group['is_routine'])
                                        <span class="ap-pill ap-pill-red ap-mono">Rutin · {{ $group['days_count'] }} Hari</span>
                                    @endif
                                    <span class="ap-pill ap-pill-amber">Menunggu persetujuan</span>
                                </div>
                            </div>

                            <div class="ap-reason-box {{ $isShieldOverride ? 'is-override' : '' }}">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                    <span class="fw-semibold" style="color: var(--ap-ink);">Alasan Keputusan VITA</span>
                                    <span class="ap-pill {{ $isShieldOverride ? 'ap-pill-red' : 'ap-pill-emerald' }}" style="font-size: 0.7rem;">
                                        {{ $isShieldOverride ? 'Override Energi' : 'Slot Aman' }}
                                    </span>
                                </div>
                                <div>{{ $reasonText }}</div>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                @if ($group['is_routine'])
                                    <form method="post" action="{{ route('approvals.batch-approve') }}" data-approval-form>
                                        @csrf
                                        @foreach ($group['item_ids'] as $itemId)
                                            <input type="hidden" name="ids[]" value="{{ $itemId }}">
                                        @endforeach
                                        <button class="btn-ap-primary" type="submit">Setujui &amp; Terapkan Semua ({{ $group['days_count'] }} Hari)</button>
                                    </form>
                                    <form method="post" action="{{ route('approvals.batch-reject') }}" data-approval-form data-vita-confirm="Tolak seluruh rangkaian jadwal ini?" data-vita-confirm-title="Tolak Rangkaian" data-vita-confirm-ok="Ya, Tolak">
                                        @csrf
                                        @foreach ($group['item_ids'] as $itemId)
                                            <input type="hidden" name="ids[]" value="{{ $itemId }}">
                                        @endforeach
                                        <button class="btn-ap-danger" type="submit">Tolak Semua</button>
                                    </form>
                                    <button class="btn-ap-outline" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $collapseId }}" aria-expanded="false" aria-controls="{{ $collapseId }}">
                                        Rincian per Hari
                                    </button>
                                @else
                                    <form method="post" action="{{ route('gym-approvals.approve', $recommendation) }}" data-approval-form>
                                        @csrf
                                        <button class="btn-ap-primary" type="submit">Setujui &amp; Terapkan</button>
                                    </form>
                                    <button class="btn-ap-outline" type="button" data-bs-toggle="modal" data-bs-target="#editGym{{ $recommendation->id }}">
                                        {{ $recommendation->activity_category === 'gym' ? 'Edit Detail' : 'Edit Hari/Jam' }}
                                    </button>
                                    <form method="post" action="{{ route('gym-approvals.reject', $recommendation) }}" data-approval-form data-vita-confirm="Tolak rekomendasi aktivitas ini?" data-vita-confirm-title="Tolak Rekomendasi" data-vita-confirm-ok="Ya, Tolak">
                                        @csrf
                                        <button class="btn-ap-danger" type="submit">Tolak</button>
                                    </form>
                                @endif
                            </div>

                            @if ($group['is_routine'])
                                <div class="collapse mt-3" id="{{ $collapseId }}">
                                    <div class="vstack gap-2 border-top pt-3" style="border-color: var(--ap-divider) !important;">
                                        @foreach ($group['items'] as $item)
                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 rounded-3 p-3" style="background: var(--ap-bg); border: 1px solid var(--ap-border);">
                                                <div class="small ap-mono">
                                                    <span class="fw-semibold" style="color: var(--ap-ink);">{{ $weekdays[$item->day_of_week] ?? $item->day_of_week }}</span>
                                                    @if ($item->formattedTimeRange())<span style="color: var(--ap-muted);"> · {{ $item->formattedTimeRange() }}</span>@endif
                                                </div>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <form method="post" action="{{ route('gym-approvals.approve', $item) }}" data-approval-form>
                                                        @csrf
                                                        <button class="btn-ap-primary" style="height: 32px; font-size: 0.78rem; padding-inline: 12px;" type="submit">Setujui</button>
                                                    </form>
                                                    <form method="post" action="{{ route('gym-approvals.reject', $item) }}" data-approval-form data-vita-confirm="Tolak rekomendasi hari ini?" data-vita-confirm-title="Tolak Rekomendasi" data-vita-confirm-ok="Ya, Tolak">
                                                        @csrf
                                                        <button class="btn-ap-danger" style="height: 32px; font-size: 0.78rem; padding-inline: 12px;" type="submit">Tolak</button>
                                                    </form>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </article>

                        @if (! $group['is_routine'])
                            <div class="modal fade ap-modal" id="editGym{{ $recommendation->id }}" tabindex="-1" aria-labelledby="editGymLabel{{ $recommendation->id }}" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <form method="post" action="{{ route('gym-approvals.approve', $recommendation) }}" data-approval-form>
                                            @csrf
                                            <div class="modal-header">
                                                <h2 class="modal-title fs-5 fw-bold" style="color: var(--ap-ink); letter-spacing: -0.02em;" id="editGymLabel{{ $recommendation->id }}">Edit sebelum menyetujui</h2>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label small fw-semibold" for="day{{ $recommendation->id }}">Hari</label>
                                                    <select class="form-select" id="day{{ $recommendation->id }}" name="day_of_week" required>
                                                        @foreach ($weekdays as $day => $label)
                                                            <option value="{{ $day }}" @selected($recommendation->day_of_week === $day)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-semibold" for="time{{ $recommendation->id }}">Jam mulai (Opsional)</label>
                                                    <input class="form-control ap-mono" id="time{{ $recommendation->id }}" name="start_time" type="time" value="{{ $recommendation->start_time ? substr($recommendation->start_time, 0, 5) : '' }}">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-semibold" for="duration{{ $recommendation->id }}">Durasi dalam menit (Opsional)</label>
                                                    <input class="form-control ap-mono" id="duration{{ $recommendation->id }}" name="duration_minutes" type="number" min="{{ in_array($recommendation->activity_category, ['eye_break', 'meal_reminder'], true) ? 1 : 15 }}" max="180" value="{{ $recommendation->duration_minutes }}">
                                                </div>
                                                <div @class(['mb-3' => in_array($recommendation->activity_category, ['gym', 'leisure'], true)])>
                                                    <label class="form-label small fw-semibold" for="workout{{ $recommendation->id }}">Nama aktivitas</label>
                                                    <input class="form-control" id="workout{{ $recommendation->id }}" name="workout_type" type="text" maxlength="120" value="{{ $recommendation->workout_type }}" required>
                                                </div>
                                                @if ($recommendation->activity_category === 'gym')
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold" for="focus{{ $recommendation->id }}">Fokus Latihan <span style="color: var(--ap-muted); font-weight: 400;">(opsional)</span></label>
                                                        <input class="form-control" id="focus{{ $recommendation->id }}" name="focus_area" type="text" maxlength="255" value="{{ $recommendation->focus_area }}" placeholder="Contoh: Back & Biceps">
                                                    </div>
                                                @endif
                                                @if (in_array($recommendation->activity_category, ['gym', 'leisure'], true))
                                                    <div>
                                                        <label class="form-label small fw-semibold" for="location{{ $recommendation->id }}">Lokasi <span style="color: var(--ap-muted); font-weight: 400;">(opsional)</span></label>
                                                        <input class="form-control" id="location{{ $recommendation->id }}" name="location" type="text" maxlength="255" value="{{ $recommendation->location }}" placeholder="{{ $recommendation->activity_category === 'leisure' ? 'Contoh: Kafe Soeharto' : 'Contoh: Gym Kampus' }}">
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="modal-footer border-top-0">
                                                <button class="btn-ap-outline" type="button" data-bs-dismiss="modal">Batal</button>
                                                <button class="btn-ap-primary" type="submit">Simpan, Setujui &amp; Terapkan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @empty
                        <div class="ap-empty">
                            <div class="ap-empty-icon" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </div>
                            <h3 class="h6 fw-bold mb-1" style="color: var(--ap-ink);">Tidak ada draf untuk ditampilkan</h3>
                            <p class="ap-subtle mb-0">Tidak ada draf yang menunggu persetujuan pada pilihan ini.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="ap-card p-4 mb-4">
            <div class="mb-3 pb-3 border-bottom" style="border-color: var(--ap-divider) !important;">
                <h2 class="ap-section-title">Rekomendasi yang sudah ditinjau</h2>
            </div>
            <div class="ap-table-wrap">
                <table class="ap-table">
                    <thead>
                        <tr><th>Aktivitas</th><th>Hari &amp; Jam</th><th>Status</th><th>Ditinjau</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($reviewedRecommendations as $recommendation)
                            <tr>
                                <td>
                                    <div class="fw-semibold" style="color: var(--ap-ink);">{{ $recommendation->workout_type }}</div>
                                    <div class="mt-1"><span class="ap-pill" style="font-size: 0.7rem;">{{ $categoryLabels[$recommendation->activity_category] ?? $recommendation->activity_category }}</span></div>
                                </td>
                                <td class="ap-mono" style="font-size: 0.76rem; color: var(--ap-secondary); white-space: nowrap;">
                                    {{ $weekdays[$recommendation->day_of_week] ?? $recommendation->day_of_week }}@if ($recommendation->formattedTimeRange()) · {{ $recommendation->formattedTimeRange() }}@endif
                                </td>
                                <td>
                                    <span class="ap-pill {{ $recommendation->status === 'approved' ? 'ap-pill-emerald' : '' }}">
                                        {{ $recommendation->status === 'approved' ? 'Disetujui' : 'Ditolak' }}
                                    </span>
                                </td>
                                <td class="ap-mono" style="font-size: 0.76rem; color: var(--ap-muted); white-space: nowrap;">
                                    {{ $recommendation->reviewed_at?->format('d M Y, H:i') ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td class="text-center py-4" style="color: var(--ap-muted);" colspan="4">Belum ada riwayat persetujuan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="ap-card p-4">
            <div class="mb-3 pb-3 border-bottom" style="border-color: var(--ap-divider) !important;">
                <h2 class="ap-section-title">Agent Execution Log</h2>
            </div>
            <div class="ap-table-wrap">
                <table class="ap-table">
                    <thead>
                        <tr><th>Waktu</th><th>Trigger</th><th>Prompt</th><th>Tools dipanggil</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($agentLogs as $log)
                            <tr>
                                <td class="ap-mono text-nowrap" style="font-size: 0.76rem; color: var(--ap-muted);">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                <td><span class="ap-pill">{{ $triggerLabels[$log->trigger_source] ?? $log->trigger_source }}</span></td>
                                <td style="min-width: 180px; color: var(--ap-ink);">{{ $log->user_prompt }}</td>
                                <td style="min-width: 200px">
                                    @forelse (($log->tools_called ?? []) as $tool)
                                        @php
                                            $toolName = is_array($tool) ? ($tool['name'] ?? 'Tool') : $tool;
                                        @endphp
                                        <span class="ap-tool-chip">{{ $toolName }}</span>
                                    @empty
                                        <span class="ap-subtle">Tidak ada tool</span>
                                    @endforelse
                                </td>
                                <td>
                                    @php
                                        $executionLabels = [
                                            'success' => 'Sukses',
                                            'awaiting_approval' => 'Menunggu persetujuan',
                                            'failed' => 'Gagal',
                                        ];
                                    @endphp
                                    <span class="ap-pill {{ $log->execution_status === 'failed' ? 'ap-pill-red' : ($log->execution_status === 'awaiting_approval' ? 'ap-pill-amber' : 'ap-pill-emerald') }}">
                                        {{ $executionLabels[$log->execution_status] ?? $log->execution_status }}
                                    </span>
                                    @if ($log->agent_response)
                                        <div class="ap-subtle mt-1" style="max-width: 260px">{{ $log->agent_response }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td class="text-center py-4" style="color: var(--ap-muted);" colspan="5">Belum ada eksekusi agent tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <script data-vita-page-script="approvals">
        (() => {
            document.body.style.backgroundColor = '#FAF9F6';
            if (!document.getElementById('vita-ibm-plex-mono')) {
                const fontLink = document.createElement('link');
                fontLink.id = 'vita-ibm-plex-mono';
                fontLink.rel = 'stylesheet';
                fontLink.href = 'https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600;700&display=swap';
                document.head.appendChild(fontLink);
            }
        })();
    </script>
@endsection
