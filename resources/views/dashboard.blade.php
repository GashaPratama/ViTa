@extends('layouts.app')

@section('title', 'Dashboard')
@section('meta_description', 'Pantau skor Digital Fatigue, alokasi aktivitas harian, jadwal fokus, menu makan, dan ringkasan Burnout Shield kamu di Dashboard VITA.')

@section('content')
    @php
        $weekdays = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
        $mealTypes = ['breakfast' => ['Pagi', '#B27A34'], 'lunch' => ['Siang', '#E42313'], 'dinner' => ['Malam', '#4E5D8C']];
        $focusPercent = (int) round($approvedFocusMinutes / 360 * 100);
        $budgetPercent = $dailyFoodBudget > 0 && $mealPlans->isNotEmpty() ? (int) round($mealTotalCost / $dailyFoodBudget * 100) : null;
        $sportPercent = $sportPlanCount > 0 ? (int) round($completedSportCount / $sportPlanCount * 100) : null;
        $fatigue = $fatigueData['score'];
        $fatigueBreakdown = $fatigueData['breakdown'];
        $rings = [
            [
                'is_fatigue' => true,
                'title' => 'Digital Fatigue',
                'primary' => (string) $fatigue,
                'denom' => '/ 100',
                'status_label' => $fatigueData['status'],
                'status_class' => $fatigueData['text_class'],
                'caption' => $fatigueData['micro_insight'],
                'percent' => $fatigue,
                'color' => $fatigueData['color'],
                'icon' => 'activity',
            ],
            [
                'is_fatigue' => false,
                'title' => 'Beban Fokus Digital',
                'primary' => number_format($approvedFocusMinutes / 60, 1, ',', '.'),
                'denom' => '/ 6,0 jam',
                'caption' => 'Target perencanaan, bukan batas aman.',
                'percent' => $focusPercent,
                'color' => '#111315',
                'icon' => 'laptop',
            ],
            [
                'is_fatigue' => false,
                'title' => 'Efisiensi Anggaran Makan',
                'primary' => $dailyFoodBudget > 0 ? 'Rp'.number_format($mealTotalCost, 0, ',', '.') : 'Belum diatur',
                'denom' => $dailyFoodBudget > 0 ? '/ Rp'.number_format($dailyFoodBudget, 0, ',', '.') : '',
                'caption' => $mealPlans->isEmpty() ? 'Belum ada menu hari ini.' : 'Estimasi menu terhadap anggaran.',
                'percent' => $budgetPercent,
                'color' => '#1F6F4A',
                'icon' => 'wallet',
            ],
            [
                'is_fatigue' => false,
                'title' => 'Pemulihan Fisik',
                'primary' => (string) $completedSportCount,
                'denom' => '/ '.$sportPlanCount.' sesi',
                'caption' => 'Selesai minggu ini / selesai + aktif.',
                'percent' => $sportPercent,
                'color' => '#B27A34',
                'icon' => 'heart',
            ],
        ];
        $formatDuration = static fn (int $minutes): string => intdiv($minutes, 60).'j '.($minutes % 60).'m';
        $chartTotal = 1440 - $unallocatedMinutes;
        $chartLabels = [
            'Aktivitas Terjadwal (Jam Produktif)',
            'Sisa Jam Produktif',
            'Aktivitas di Luar Jam Produktif',
            'Olahraga & Pemulihan',
            'Istirahat / Santai',
            'Tidur',
            'Istirahat Makan',
            'Waktu Luang / Transisi',
        ];
        $heroBadgeClass = $fatigue < 50
            ? 'dash-status-pill is-safe'
            : ($fatigue < 70 ? 'dash-status-pill is-warn' : 'dash-status-pill is-high');
    @endphp
    <style>
        @import url('https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600;700&display=swap');

        :root {
            --db-bg: #FAF9F6;
            --db-white: #FFFFFF;
            --db-charcoal: #111315;
            --db-ink: #1C1917;
            --db-secondary: #57534E;
            --db-muted: #78716C;
            --db-border: #E7E5E4;
            --db-border-strong: #D6D3D1;
            --db-divider: #F5F5F4;
            --db-accent: #E42313;
            --db-accent-hover: #C81E10;
            --db-ease: cubic-bezier(0.22, 1, 0.36, 1);
            --db-shadow: 0 1px 2px rgba(28, 25, 23, 0.04), 0 4px 12px rgba(28, 25, 23, 0.03);
            --db-shadow-hover: 0 2px 4px rgba(28, 25, 23, 0.05), 0 10px 24px rgba(28, 25, 23, 0.06);
        }

        body:has(.dash) {
            background-color: var(--db-bg) !important;
            color: var(--db-ink);
        }

        .dash { color: var(--db-ink); }

        .db-mono {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
        }

        /* Surfaces */
        .dash .dash-card {
            background: var(--db-white);
            border: 1px solid rgba(231, 229, 228, 0.95);
            border-radius: 14px;
            box-shadow: var(--db-shadow);
        }

        /* Top Command Strip */
        .dash-command {
            margin-bottom: 24px;
        }

        .dash-greeting {
            font-size: clamp(1.65rem, 2.5vw, 2.05rem);
            font-weight: 800;
            letter-spacing: -0.032em;
            line-height: 1.12;
            color: var(--db-ink);
            margin: 0 0 6px;
        }

        .dash-date-meta {
            font-size: 0.8rem;
            color: var(--db-muted);
            margin-bottom: 10px;
        }

        .dash-lead {
            font-size: 0.9rem;
            color: var(--db-secondary);
            margin: 0;
            max-width: 52ch;
        }

        .btn-db-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 42px;
            padding-inline: 18px;
            border-radius: 8px;
            border: 1px solid var(--db-accent);
            background: var(--db-accent);
            color: var(--db-white);
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(228, 35, 19, 0.2), 0 4px 10px rgba(228, 35, 19, 0.14);
            transition: background-color 160ms var(--db-ease), border-color 160ms var(--db-ease), transform 160ms var(--db-ease);
        }

        .btn-db-primary:hover {
            background: var(--db-accent-hover);
            border-color: var(--db-accent-hover);
            color: var(--db-white);
            transform: translateY(-1px);
        }

        .btn-db-secondary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 42px;
            padding-inline: 16px;
            border-radius: 8px;
            border: 1px solid var(--db-border-strong);
            background: var(--db-white);
            color: #292524;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(28, 25, 23, 0.03);
            transition: background-color 160ms var(--db-ease), border-color 160ms var(--db-ease), color 160ms var(--db-ease);
        }

        .btn-db-secondary:hover {
            background: var(--db-bg);
            border-color: #A8A29E;
            color: var(--db-ink);
        }

        .btn-db-sm {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 32px;
            padding-inline: 12px;
            border-radius: 8px;
            border: 1px solid var(--db-border);
            background: var(--db-white);
            color: #292524;
            font-size: 0.78rem;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 160ms var(--db-ease), border-color 160ms var(--db-ease);
        }

        .btn-db-sm:hover {
            background: var(--db-bg);
            border-color: var(--db-border-strong);
            color: var(--db-ink);
        }

        /* Energy Balance Card */
        .dash-energy-card {
            background: var(--db-white);
            border: 1px solid rgba(231, 229, 228, 0.95);
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: var(--db-shadow);
        }

        .dash-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 600;
        }

        .dash-status-pill::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: currentColor;
        }

        .dash-status-pill.is-safe {
            background: #ECFDF5;
            color: #047857;
            border: 1px solid #A7F3D0;
        }

        .dash-status-pill.is-warn {
            background: #FFFBEB;
            color: #92400E;
            border: 1px solid #FDE68A;
        }

        .dash-status-pill.is-high {
            background: #FEF2F2;
            color: #B91C1C;
            border: 1px solid #FECACA;
        }

        .dash-flat-bar {
            height: 6px;
            border-radius: 999px;
            background: var(--db-divider);
            overflow: hidden;
        }

        .dash-flat-bar-fill {
            height: 100%;
            border-radius: 999px;
            transition: width 300ms var(--db-ease);
        }

        /* Headings */
        .dash-section-title {
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--db-ink);
            margin: 0 0 2px;
        }

        .dash-subtle {
            color: var(--db-muted);
            font-size: 0.78rem;
            line-height: 1.48;
        }

        /* KPI Cards */
        .dash-kpi-row { position: relative; z-index: 20; }

        .dash-kpi {
            position: relative;
            border-radius: 12px !important;
            display: flex;
            flex-direction: column;
            transition: border-color 180ms var(--db-ease), box-shadow 180ms var(--db-ease), transform 180ms var(--db-ease);
        }

        .dash-kpi:hover {
            border-color: var(--db-border-strong);
            box-shadow: var(--db-shadow-hover);
            transform: translateY(-1px);
        }

        .dash-kpi-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 12px;
        }

        .dash-kpi-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--db-secondary);
        }

        .dash-kpi-icon {
            color: #A8A29E;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .dash-kpi-figure {
            display: flex;
            align-items: baseline;
            flex-wrap: nowrap;
            gap: 5px;
            white-space: nowrap;
            overflow: hidden;
        }

        .dash-kpi-primary {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
            font-size: clamp(1.12rem, 1.35vw, 1.35rem);
            font-weight: 700;
            letter-spacing: -0.03em;
            color: var(--db-ink);
            line-height: 1.15;
        }

        .dash-kpi-denom {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
            font-size: 0.78rem;
            font-weight: 500;
            color: var(--db-muted);
        }

        .dash-kpi-foot {
            margin-top: auto;
            padding-top: 14px;
        }

        .dash-kpi-bar-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 8px;
        }

        .dash-kpi-bar {
            flex: 1;
            height: 4px;
            border-radius: 999px;
            background: var(--db-divider);
            overflow: hidden;
        }

        .dash-kpi-bar-fill {
            height: 100%;
            border-radius: 999px;
            background: var(--ring-color);
        }

        .dash-kpi-pct {
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--db-muted);
            white-space: nowrap;
        }

        /* Fatigue Popover */
        .dash-kpi-fatigue { position: relative; cursor: pointer; }
        .dash-kpi-fatigue:hover,
        .dash-kpi-fatigue:focus-within { z-index: 1050; }
        .dash-fatigue-popover {
            position: absolute;
            top: calc(100% + 10px);
            left: 0;
            z-index: 1050;
            width: min(340px, calc(100vw - 2.5rem));
            padding: 16px;
            border: 1px solid var(--db-border-strong);
            border-left: 3px solid var(--db-accent);
            border-radius: 12px;
            background: var(--db-white);
            box-shadow: 0 16px 36px rgba(28, 25, 23, 0.14);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-4px);
            pointer-events: none;
            transition: opacity 160ms var(--db-ease), transform 160ms var(--db-ease), visibility 160ms var(--db-ease);
        }
        .dash-kpi-fatigue:hover .dash-fatigue-popover,
        .dash-kpi-fatigue:focus-within .dash-fatigue-popover {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
            pointer-events: auto;
        }

        /* Allocation Donut Card */
        .dash .dash-allocation-card { height: auto; display: flex; flex-direction: column; }
        .dash-allocation-card .dash-chart { position: relative; width: min(176px, 100%); aspect-ratio: 1; margin: .25rem auto .85rem; }
        .dash-chart-center { position: absolute; inset: 24%; display: grid; place-content: center; text-align: center; pointer-events: none; }
        .dash-chart-center strong {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
            font-size: 1.3rem;
            font-weight: 700;
            letter-spacing: -0.04em;
            color: var(--db-ink);
        }
        .dash-allocation-card .dash-legend-row {
            min-height: 1.55rem;
            font-size: 0.76rem;
            line-height: 1.3;
            padding: 3px 6px;
            border-radius: 6px;
        }
        .dash-allocation-card .dash-legend-row:hover { background: var(--db-bg); }
        .dash-dot { width: 8px; height: 8px; border-radius: 2px; flex: 0 0 8px; }

        /* Timeline Card */
        .dash-timeline-card { overflow: hidden; }
        .dash-timeline-scroll { min-height: 0; overflow-x: hidden; overscroll-behavior: contain; scrollbar-width: thin; scrollbar-color: #D6D3D1 transparent; }
        @media (min-width: 1200px) {
            .dash-schedule-row > .col-xl-7 { position: relative; }
            .dash-schedule-row > .col-xl-7 > #timelineScheduleCard {
                position: absolute;
                top: 0;
                bottom: 0;
                left: calc(var(--bs-gutter-x, 1.5rem) * 0.5);
                right: calc(var(--bs-gutter-x, 1.5rem) * 0.5);
                height: auto !important;
            }
        }
        .dash-timeline-scroll::-webkit-scrollbar { width: 6px; }
        .dash-timeline-scroll::-webkit-scrollbar-track { background: transparent; }
        .dash-timeline-scroll::-webkit-scrollbar-thumb { border-radius: 999px; background: #D6D3D1; }

        .dash-timeline { position: relative; }
        .dash-timeline::before {
            content: '';
            position: absolute;
            top: 0.75rem;
            bottom: 1.5rem;
            left: 3.7rem;
            width: 1px;
            background: var(--db-border);
        }

        .dash-event {
            position: relative;
            display: grid;
            grid-template-columns: 3rem 1rem minmax(0, 1fr);
            gap: 0.45rem;
            padding-bottom: 0.75rem;
        }
        .dash-event:last-child { padding-bottom: 0; }

        .dash-event-time {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--db-secondary);
            padding-top: 0.35rem;
        }

        .dash-event-dot {
            z-index: 1;
            width: 8px;
            height: 8px;
            margin: 0.55rem auto 0;
            border-radius: 50%;
            background: var(--event-color);
            box-shadow: 0 0 0 3px var(--db-white);
        }

        .dash-event-body {
            border: 1px solid var(--db-border);
            border-left: 2.5px solid var(--event-color);
            border-radius: 10px;
            background: var(--db-white);
            padding: 12px 14px;
            transition: background-color 150ms var(--db-ease), border-color 150ms var(--db-ease);
        }

        .dash-event-body:hover {
            background: var(--db-bg);
            border-color: var(--db-border-strong);
            border-left-color: var(--event-color);
        }

        .dash-event-body.is-routine-past { opacity: 0.62; }
        .dash-event-content { flex-direction: column; }
        .dash-event-actions { width: 100%; }

        .dash-status-past { background: #F5F5F4; color: #57534E; border: 1px solid #E7E5E4; }
        .dash-status-overdue { background: #FFFBEB; color: #92400E; border: 1px solid #FDE68A; }
        .dash-status-done { background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; }

        .dash-tag {
            display: inline-block;
            color: var(--db-muted);
            font-size: 0.72rem;
            font-weight: 600;
        }

        /* Meals & Tasks */
        .dash-meal {
            height: 100%;
            min-width: 0;
            overflow-wrap: anywhere;
            border: 1px solid var(--db-border);
            border-radius: 10px;
            background: var(--db-bg);
            padding: 12px 14px;
        }

        .dash-meal-badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 8px;
            border-radius: 6px;
            background: var(--db-white);
            border: 1px solid var(--db-border);
            font-size: 0.74rem;
            font-weight: 500;
            color: var(--db-ink);
        }

        .dash-task-row {
            padding: 12px 8px;
            border-bottom: 1px solid var(--db-divider);
            border-radius: 8px;
            transition: background-color 150ms var(--db-ease);
        }

        .dash-task-row:hover { background: var(--db-bg); }

        .dash-insight {
            border: 1px solid var(--db-border);
            border-left: 3px solid var(--db-charcoal);
            border-radius: 10px;
            background: var(--db-bg);
            color: var(--db-ink);
        }

        .dash-setup-item {
            border: 1px solid var(--db-border);
            border-radius: 10px;
            background: var(--db-bg);
        }

        @media (prefers-reduced-motion: reduce) {
            .dash-kpi, .btn-db-primary, .btn-db-secondary, .dash-event-body { transition: none; }
            .dash-kpi:hover, .btn-db-primary:hover { transform: none; }
        }
        @media (max-width: 1199.98px) {
            .dash .dash-allocation-card, .dash .dash-timeline-card { height: auto; min-height: 0; }
            .dash-timeline-scroll { max-height: 460px; }
        }
    </style>

    <div class="dash">
        <section class="dash-command">
            <div class="row g-4 align-items-center">
                <div class="col-lg-7">
                    <div class="dash-date-meta db-mono">{{ $weekdays[$today] ?? $today }} · Ringkasan harian</div>
                    <h1 class="dash-greeting">Halo, {{ auth()->user()->name }}</h1>
                    <p class="dash-lead">Ringkasan fokus, pemulihan, dan jadwal aktif hari ini — dikendalikan penuh di tanganmu.</p>
                    <div class="d-flex flex-wrap gap-2 mt-3 pt-1">
                        <button class="btn-db-primary" type="button" data-vita-prompt="Bantu susun jadwal harian saya dengan mempertimbangkan tugas, olahraga, waktu makan, dan jadwal aktif. Buat rekomendasi baru sebagai draf untuk saya setujui.">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 10v4"/><path d="M6 6v12"/><path d="M10 3v18"/><path d="M14 8v8"/><path d="M18 5v14"/><path d="M22 10v4"/></svg>
                            <span>Susun Jadwal Harian via VITA</span>
                        </button>
                        <a class="vita-nav-link btn-db-secondary" href="{{ route('approvals.index') }}">
                            <span>Tinjau Persetujuan ({{ $pendingGymCount }})</span>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="dash-energy-card">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="small fw-semibold" style="color: var(--db-ink);">Keseimbangan Energi</span>
                                <span class="{{ $heroBadgeClass }}">{{ $fatigueData['status'] }}</span>
                            </div>
                            <span class="db-mono fw-bold text-nowrap" style="font-size: 1rem; color: var(--db-ink);">{{ $fatigue }}<span style="font-size: 0.78rem; font-weight: 500; color: var(--db-muted);">/100</span></span>
                        </div>
                        <div class="dash-flat-bar mb-3" role="progressbar" aria-label="Skor Digital Fatigue" aria-valuenow="{{ $fatigue }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="dash-flat-bar-fill" style="width: {{ $fatigue }}%; background-color: {{ $fatigueData['color'] }};"></div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2 border-top" style="border-color: var(--db-divider) !important;">
                            <div class="d-flex align-items-center gap-2" style="font-size: 0.78rem;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="{{ $fatigue >= 70 ? '#DC2626' : '#047857' }}" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
                                <span><strong style="color: var(--db-ink);">Burnout Shield aktif</strong> <span style="color: var(--db-muted);">· Melindungi jam istirahatmu</span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @if (! $setupComplete)
            <section class="dash-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                    <div>
                        <h2 class="dash-section-title">Checklist Persiapan &amp; Personalisasi VITA</h2>
                        <p class="dash-subtle mb-0">{{ $needsPersonalization && $hasAssessment ? 'Profil diperbarui; jalankan personalisasi ulang agar memori AI tetap sinkron.' : 'Lengkapi dua langkah agar AI VITA mengenali seluruh profil dan rutinitasmu.' }}</p>
                    </div>
                    <span class="dash-meal-badge db-mono align-self-start">{{ (int) $hasProfile + (int) ($hasAssessment && ! $needsPersonalization) }} / 2 selesai</span>
                </div>
                <div class="d-grid gap-2">
                    <div class="dash-setup-item p-3 d-flex flex-wrap align-items-center gap-3">
                        <span class="db-mono small fw-semibold" style="color: {{ $hasProfile ? '#047857' : '#78716C' }};">01</span>
                        <div class="flex-grow-1">
                            <strong class="small" style="color: var(--db-ink);">Lengkapi profil kesehatan</strong>
                            <div class="dash-subtle">Berat badan, tinggi, jam tidur, jam aktivitas harian, dan anggaran makan.</div>
                        </div>
                        @if ($hasProfile)
                            <span class="dash-status-pill is-safe">Selesai</span>
                        @else
                            <a class="btn-db-sm" href="{{ route('profile.edit') }}">Isi profil</a>
                        @endif
                    </div>
                    <div class="dash-setup-item p-3 d-flex flex-wrap align-items-center gap-3">
                        <span class="db-mono small fw-semibold" style="color: {{ ($hasAssessment && ! $needsPersonalization) ? '#047857' : '#78716C' }};">02</span>
                        <div class="flex-grow-1">
                            <strong class="small" style="color: var(--db-ink);">Personalisasi AI VITA</strong>
                            <div class="dash-subtle">Menghitung skor kelelahan, menyinkronkan memori profil AI, dan menyusun menu makan.</div>
                        </div>
                        @if ($hasAssessment && ! $needsPersonalization)
                            <span class="dash-status-pill is-safe">Selesai</span>
                        @elseif ($hasProfile)
                            <form method="post" action="{{ route('agent.personalize') }}" id="vita-personalize-form">@csrf<button class="btn-db-primary" style="height: 34px; font-size: 0.78rem; padding-inline: 14px;" type="submit">Jalankan Personalisasi AI VITA{{ $needsPersonalization && $hasAssessment ? ' Ulang' : '' }}</button></form>
                            <div id="vita-personalize-status" class="w-100 small" role="status" aria-live="polite"></div>
                        @else
                            <a class="btn-db-sm" href="{{ route('profile.edit') }}">Lengkapi profil dahulu</a>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        <section class="row g-3 mb-4 dash-kpi-row" aria-label="Ringkasan kesehatan dan produktivitas">
            @foreach ($rings as $ring)
                <div class="col-sm-6 col-xl-3">
                    <article class="dash-card dash-kpi {{ $ring['is_fatigue'] ? 'dash-kpi-fatigue' : '' }} h-100 p-4" style="--ring-color: {{ $ring['color'] }}" @if ($ring['is_fatigue']) tabindex="0" @endif>
                        <div class="dash-kpi-head">
                            <span class="dash-kpi-label">
                                {{ $ring['title'] }}@if ($ring['is_fatigue']) <i class="bi bi-info-circle ms-1" style="color: #A8A29E;" aria-hidden="true"></i>@endif
                            </span>
                            <span class="dash-kpi-icon" aria-hidden="true">
                                @if ($ring['icon'] === 'activity')
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                                @elseif ($ring['icon'] === 'laptop')
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="12" x="3" y="4" rx="2"/><line x1="2" x2="22" y1="20" y2="20"/></svg>
                                @elseif ($ring['icon'] === 'wallet')
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
                                @else
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                                @endif
                            </span>
                        </div>

                        <div class="dash-kpi-figure">
                            <span class="dash-kpi-primary">{{ $ring['primary'] }}</span>
                            @if ($ring['denom'] !== '')
                                <span class="dash-kpi-denom">{{ $ring['denom'] }}</span>
                            @endif
                        </div>

                        @if ($ring['is_fatigue'])
                            <div class="small fw-semibold {{ $ring['status_class'] }} mt-1">{{ $ring['status_label'] }}</div>
                        @endif

                        <div class="dash-kpi-foot">
                            <div class="dash-subtle">
                                {{ $ring['caption'] }}
                                @if ($ring['is_fatigue'] && $fatigue !== null && $fatigue >= 70)
                                    <div class="mt-2">
                                        <button class="btn-db-sm" style="border-color: #FECACA; color: #B91C1C;" type="button" data-vita-prompt="Skor kelelahan digital saya {{ $fatigue }}/100. Bantu buatkan draf jadwal santai atau jeda pemulihan hari ini.">
                                            Jadwalkan Jeda
                                        </button>
                                    </div>
                                @endif
                            </div>

                            <div class="dash-kpi-bar-row" aria-label="{{ $ring['title'] }}: {{ $ring['percent'] === null ? 'belum ada data' : ($loop->first ? $ring['percent'].' dari 100' : $ring['percent'].'%') }}">
                                <div class="dash-kpi-bar">
                                    <div class="dash-kpi-bar-fill" style="width: {{ min(100, $ring['percent'] ?? 0) }}%;"></div>
                                </div>
                                <span class="dash-kpi-pct db-mono">{{ $ring['percent'] === null ? '—' : ($loop->first ? $ring['percent'].'/100' : $ring['percent'].'%') }}</span>
                            </div>
                        </div>

                        @if ($ring['is_fatigue'])
                            <div class="dash-fatigue-popover" role="tooltip">
                                <div class="small fw-bold mb-2 d-flex align-items-center gap-2" style="color: var(--db-ink);">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#E42313" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                                    <span>Mengapa skor ini segini?</span>
                                </div>
                                <div class="d-grid gap-2 small">
                                    @foreach ($fatigueBreakdown as $item)
                                        <div class="d-flex align-items-start gap-2">
                                            <i class="bi {{ $item['icon'] }} mt-1 flex-shrink-0" style="color: var(--db-muted);"></i>
                                            <div class="min-w-0 flex-grow-1">
                                                <div class="d-flex align-items-center justify-content-between gap-2 fw-semibold" style="color: var(--db-ink);">
                                                    <span>{{ $item['label'] }}</span>
                                                    <span class="badge rounded-pill db-mono {{ $item['badge'] }}">{{ $item['delta'] }}</span>
                                                </div>
                                                <div style="font-size: .74rem; color: var(--db-muted);">{{ $item['detail'] }}</div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="border-top pt-2 mt-2" style="font-size: .7rem; color: var(--db-muted); border-color: var(--db-divider) !important;">
                                    Base score + beban kerja &amp; pemulihan hari ini (bukan diagnosis medis).
                                </div>
                            </div>
                        @endif
                    </article>
                </div>
            @endforeach
        </section>

        <section class="dash-schedule-row row g-4 mb-4 align-items-stretch">
            <div class="col-xl-5">
                <article id="donutAllocationCard" class="dash-card dash-allocation-card p-4">
                    <div class="mb-3 pb-3 border-bottom" style="border-color: var(--db-divider) !important;">
                        <h2 class="dash-section-title">Alokasi Waktu &amp; Energi Harian</h2>
                        <p class="dash-subtle mb-0">Agenda aktif, jam tidur, dan waktu makan hari ini.</p>
                    </div>
                    <div class="dash-chart">
                        <canvas id="vita-allocation-chart" role="img" aria-label="Alokasi waktu hari ini; rincian tersedia pada legenda di bawah." data-values="{{ implode(',', array_values($chartMinutes)) }}" data-chart-labels='{{ json_encode($chartLabels) }}'></canvas>
                        <div class="dash-chart-center">
                            <strong>{{ number_format($chartTotal / 60, 1, ',', '.') }}<small style="font-size: 0.78rem; font-weight: 500; color: var(--db-muted);"> jam</small></strong>
                            <span class="dash-subtle">dialokasikan</span>
                        </div>
                    </div>
                    <div id="vita-chart-error" class="alert alert-warning small mt-2 mb-0" role="status" hidden>Grafik tidak tersedia; rincian waktu tetap terlihat di bawah.</div>
                    <div class="d-grid gap-1 mt-1">
                        <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#3B82F6"></span><span class="flex-grow-1">Jam Produktif (Profil)</span><strong class="db-mono text-nowrap" style="color: var(--db-ink);">{{ $formatDuration($workHoursTotalMinutes) }}</strong></div>
                        <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle ps-3"><span class="dash-dot" style="background:#1E293B"></span><span class="flex-grow-1"><span class="me-1">↳</span>Aktivitas Terjadwal (Jam Produktif)</span><strong class="db-mono text-nowrap" style="color: var(--db-ink);">{{ $formatDuration($scheduledInWorkMinutes) }}</strong></div>
                        <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#F59E0B"></span><span class="flex-grow-1">Aktivitas di Luar Jam Produktif</span><strong class="db-mono text-nowrap" style="color: var(--db-ink);">{{ $formatDuration($scheduledOutsideWorkMinutes) }}</strong></div>
                        <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#E42313"></span><span class="flex-grow-1">Olahraga &amp; Pemulihan</span><strong class="db-mono text-nowrap" style="color: var(--db-ink);">{{ $formatDuration($recoveryMinutes) }}</strong></div>
                        <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#8B5CF6"></span><span class="flex-grow-1">Istirahat / Santai</span><strong class="db-mono text-nowrap" style="color: var(--db-ink);">{{ $formatDuration($leisureMinutes) }}</strong></div>
                        <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#0D9488"></span><span class="flex-grow-1">Tidur</span><strong class="db-mono text-nowrap" style="color: var(--db-ink);">{{ $formatDuration($sleepMinutes) }}</strong></div>
                        <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#10B981"></span><span class="flex-grow-1">Istirahat Makan</span><strong class="db-mono text-nowrap" style="color: var(--db-ink);">{{ $formatDuration($mealMinutes) }}</strong></div>
                        <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#E2E8F0"></span><span class="flex-grow-1">Waktu Luang / Transisi</span><strong class="db-mono text-nowrap" style="color: var(--db-ink);">{{ $formatDuration($unallocatedMinutes) }}</strong></div>
                    </div>
                </article>
            </div>

            <div class="col-xl-7">
                <article id="timelineScheduleCard" class="dash-card dash-timeline-card d-flex flex-column p-4">
                    <div class="dash-timeline-header flex-shrink-0 d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3 pb-3 border-bottom" style="border-color: var(--db-divider) !important;">
                        <div>
                            <h2 class="dash-section-title">Timeline Jadwal Terpadu</h2>
                            <p class="dash-subtle mb-0">Agenda disetujui dan kebiasaan makan dari profil.</p>
                        </div>
                        <a href="{{ route('calendar.download') }}" class="btn-db-sm">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                            <span>Ekspor .ics</span>
                        </a>
                    </div>
                    <div class="dash-timeline-scroll flex-grow-1 overflow-y-auto pe-2 pb-2">
                        <div class="{{ $timeline->isNotEmpty() ? 'dash-timeline' : '' }}" data-vita-timeline data-vita-auto-archive data-server-now="{{ $timelineNow->toIso8601String() }}" data-day-end="{{ $timelineNow->copy()->addDay()->startOfDay()->toIso8601String() }}">
                            @foreach ($timeline as $item)
                                @php
                                    $schedule = $item['schedule'];
                                    $eventColor = match($item['category']) { 'deep_work' => '#111315', 'gym' => '#E42313', 'leisure' => '#4E5D8C', default => '#1F6F4A' };
                                    $eventLabel = match($item['category']) { 'deep_work' => 'Aktivitas Produktif', 'gym' => 'Olahraga & Pemulihan', 'leisure' => 'Istirahat / Santai', 'meal_profile' => 'Kebiasaan Makan', 'meal_reminder' => 'Pengingat Makan', default => 'Istirahat' };
                                @endphp
                                <div class="dash-event" style="--event-color: {{ $eventColor }}" data-timeline-event data-start-at="{{ $item['starts_at']->toIso8601String() }}" data-manual="{{ $item['is_manual'] ? 'true' : 'false' }}" data-completed="{{ $item['is_completed'] ? 'true' : 'false' }}" @if ($item['is_manual'] && ! $item['is_completed'] && ! $item['is_missed']) data-archive-at="{{ $item['starts_at']->toIso8601String() }}" @endif>
                                    <span class="dash-event-time">{{ $item['start_time'] ?? 'Hari ini' }}</span>
                                    <span class="dash-event-dot"></span>
                                    <div class="dash-event-body {{ ! $item['is_manual'] && $item['is_past'] ? 'is-routine-past' : '' }}">
                                        <span class="dash-tag">{{ $eventLabel }}</span>
                                        <div class="dash-event-content d-flex flex-wrap justify-content-between gap-2 mt-1">
                                            <div class="flex-grow-1">
                                                <div class="fw-semibold small" style="color: var(--db-ink);">{{ $item['title'] }}</div>
                                                @if ($schedule)
                                                    @php $dashTimeRange = $schedule->formattedTimeRange(); @endphp
                                                    @if ($dashTimeRange || $schedule->focus_area || $schedule->location)
                                                        <div class="dash-subtle">
                                                            @if ($dashTimeRange)<span class="db-mono">{{ $dashTimeRange }}</span>@endif
                                                            @if ($schedule->focus_area){{ $dashTimeRange ? ' · ' : '' }}Fokus: {{ $schedule->focus_area }}@endif
                                                            @if ($schedule->location){{ ($dashTimeRange || $schedule->focus_area) ? ' · ' : '' }}{{ $schedule->location }}@endif
                                                        </div>
                                                    @endif
                                                @else
                                                    <div class="dash-subtle">Waktu dari profil; durasi belum ditentukan.</div>
                                                @endif
                                            </div>
                                            <div class="dash-event-actions d-flex flex-wrap align-items-start gap-2">
                                                <span data-timeline-status role="status" class="badge rounded-pill {{ $item['is_completed'] ? 'dash-status-done' : ($item['is_manual'] ? 'dash-status-overdue' : 'dash-status-past') }}" @if (! $item['is_completed'] && ! $item['is_past']) hidden @endif>{{ $item['is_completed'] ? 'Sudah dilakukan ✓' : ($item['is_manual'] ? 'Terlewat' : 'Sudah terlewat') }}</span>
                                                @if ($item['is_manual'] && ! $item['is_completed'] && ! $item['is_missed'])
                                                    <div data-timeline-actions>
                                                        @include('partials.schedule-actions', ['schedule' => $schedule, 'compact' => true, 'canComplete' => ! $item['is_past']])
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <section class="row g-4" id="vita-daily-meals-section">
            <div class="col-xl-6">
                <article class="dash-card p-4 h-100 d-flex flex-column">
                    <div class="mb-3 pb-3 border-bottom" style="border-color: var(--db-divider) !important;">
                        <h2 class="dash-section-title">Menu Makan Hemat</h2>
                        <p class="dash-subtle mb-0">Rencana hari ini sesuai anggaran dan target kebugaran.</p>
                    </div>
                    <div class="d-grid gap-2 flex-grow-1">
                        @foreach ($mealTypes as $type => [$label, $mealColor])
                            @php($meal = $mealPlans->firstWhere('meal_type', $type))
                            <div class="dash-meal">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <span class="dash-dot" style="background: {{ $mealColor }};"></span>
                                            <span class="small fw-semibold" style="color: var(--db-secondary);">{{ $label }}</span>
                                        </div>
                                        @if ($meal)
                                            <div class="small fw-semibold" style="color: var(--db-ink);">{{ $meal->menu_name }}</div>
                                            <div class="dash-subtle mt-1">{{ $meal->nutrition_notes ?: 'Catatan nutrisi belum tersedia.' }}</div>
                                        @else
                                            <div class="dash-subtle">Belum ada menu.</div>
                                        @endif
                                    </div>
                                    @if ($meal)
                                        <div class="d-flex flex-wrap align-items-center gap-1 flex-shrink-0">
                                            <span class="dash-meal-badge db-mono">{{ $meal->calories }} kkal</span>
                                            <span class="dash-meal-badge db-mono">Rp{{ number_format($meal->estimated_cost, 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-top mt-3 pt-3 small" style="border-color: var(--db-divider) !important;">
                        <span style="color: var(--db-muted);">Total · <strong class="db-mono" style="color: var(--db-ink);">{{ $mealTotalCalories }} kkal</strong></span>
                        <div class="text-end db-mono">
                            <strong style="color: var(--db-ink);">Rp{{ number_format($mealTotalCost, 0, ',', '.') }}</strong>
                            @if ($dailyFoodBudget > 0)
                                <span style="color: var(--db-muted);" class="ms-1">/ Rp{{ number_format($dailyFoodBudget, 0, ',', '.') }}{{ $mealTotalCost > $dailyFoodBudget ? ' · Melebihi anggaran' : '' }}</span>
                            @endif
                        </div>
                    </div>
                    @if ($mealPlans->isEmpty() && $hasProfile)
                        <p class="dash-subtle mt-2 mb-0" role="status" data-daily-meal-auto data-url="{{ route('agent.daily-meal-plan') }}" data-date="{{ today()->toDateString() }}">VITA sedang menyiapkan menu hari ini secara otomatis...</p>
                    @elseif ($mealPlans->isEmpty())
                        <p class="dash-subtle mt-2 mb-0">Lengkapi <a href="{{ route('profile.edit') }}">profil kesehatan</a> agar VITA dapat menyusun menu harian.</p>
                    @elseif ($mealPlans->count() < 3)
                        <p class="dash-subtle mt-2 mb-0">Menu yang tersimpan belum lengkap. Minta VITA menyusunnya kembali jika diperlukan.</p>
                    @endif
                </article>
            </div>

            <div class="col-xl-6">
                <article class="dash-card p-4 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3 pb-3 border-bottom" style="border-color: var(--db-divider) !important;">
                        <div>
                            <h2 class="dash-section-title">Radar Tugas Prioritas</h2>
                            <p class="dash-subtle mb-0"><span class="db-mono">{{ number_format($activeWorkHours, 1, ',', '.') }} jam</span> tugas aktif terjadwal · diurutkan berdasarkan tenggat.</p>
                        </div>
                        <a class="vita-nav-link btn-db-sm" href="{{ route('schedules.work') }}">
                            <span>Lihat semua</span>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        </a>
                    </div>
                    <div class="flex-grow-1">
                        @forelse ($priorityTasks as $task)
                            <div class="dash-task-row d-flex align-items-center justify-content-between gap-3">
                                <div class="flex-grow-1 min-w-0">
                                    <div class="small fw-semibold text-break" style="color: var(--db-ink);">{{ $task->title }}</div>
                                    <div class="dash-subtle">{{ $task->deadlineLabel() ? 'Tenggat '.$task->deadlineLabel() : 'Tanpa tenggat' }} · <span class="db-mono">{{ number_format((float) $task->estimated_hours, 1, ',', '.') }} jam</span></div>
                                </div>
                                @if ($task->pending_recommendations_count)
                                    <span class="dash-status-pill is-high flex-shrink-0">Draf menunggu</span>
                                @else
                                    <span class="dash-meal-badge flex-shrink-0">{{ $task->status === 'scheduled' ? 'Terjadwal' : 'Belum terjadwal' }}</span>
                                @endif
                            </div>
                        @empty
                            <p class="dash-subtle py-3 mb-0">Belum ada tugas aktif.</p>
                        @endforelse
                    </div>
                    <div class="dash-insight d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 mt-3">
                        <div>
                            <div class="small fw-semibold">Persetujuan manusia</div>
                            <div class="dash-subtle">{{ $pendingGymCount }} draf menunggu keputusanmu.</div>
                        </div>
                        <a class="vita-nav-link btn-db-primary" style="height: 34px; font-size: 0.78rem; padding-inline: 14px;" href="{{ route('approvals.index') }}">Tinjau draf</a>
                    </div>
                </article>
            </div>
        </section>
    </div>

    <script data-vita-page-script="dashboard-timeline-height">
        (() => {
            window.vitaDashboardHeightObserver?.disconnect();
            const donutAllocationCard = document.getElementById('donutAllocationCard');
            const timelineScheduleCard = document.getElementById('timelineScheduleCard');
            if (!donutAllocationCard || !timelineScheduleCard) return;

            const syncHeight = () => {
                if (window.innerWidth >= 1200) {
                    timelineScheduleCard.style.height = `${donutAllocationCard.offsetHeight}px`;
                } else {
                    timelineScheduleCard.style.height = 'auto';
                }
            };

            syncHeight();
            if (typeof ResizeObserver === 'function') {
                const observer = new ResizeObserver(syncHeight);
                observer.observe(donutAllocationCard);
                window.vitaDashboardHeightObserver = observer;
            }
            window.addEventListener('resize', syncHeight, { passive: true });
        })();
    </script>
@endsection
