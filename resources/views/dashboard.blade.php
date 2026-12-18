@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $weekdays = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
        $mealTypes = ['breakfast' => ['Pagi', 'bi-sunrise', '#F59E0B'], 'lunch' => ['Siang', 'bi-sun', '#E42313'], 'dinner' => ['Malam', 'bi-moon-stars', '#6366F1']];
        $focusPercent = (int) round($approvedFocusMinutes / 360 * 100);
        $budgetPercent = $dailyFoodBudget > 0 && $mealPlans->isNotEmpty() ? (int) round($mealTotalCost / $dailyFoodBudget * 100) : null;
        $sportPercent = $sportPlanCount > 0 ? (int) round($completedSportCount / $sportPlanCount * 100) : null;
        $fatigue = $fatigueData['score'];
        $fatigueBreakdown = $fatigueData['breakdown'];
        $rings = [
            [
                'is_fatigue' => true,
                'title' => 'Digital Fatigue',
                'value' => $fatigue.'/100',
                'status_label' => $fatigueData['status'],
                'status_class' => $fatigueData['text_class'],
                'caption' => $fatigueData['micro_insight'],
                'percent' => $fatigue,
                'color' => $fatigueData['color'],
                'icon' => 'bi-activity',
            ],
            ['is_fatigue' => false, 'title' => 'Beban Fokus Digital', 'value' => number_format($approvedFocusMinutes / 60, 1, ',', '.').' / 6,0 jam', 'caption' => 'Target perencanaan, bukan batas aman.', 'percent' => $focusPercent, 'color' => '#2563EB', 'icon' => 'bi-laptop'],
            ['is_fatigue' => false, 'title' => 'Efisiensi Anggaran Makan', 'value' => $dailyFoodBudget > 0 ? 'Rp'.number_format($mealTotalCost, 0, ',', '.').' / Rp'.number_format($dailyFoodBudget, 0, ',', '.') : 'Belum ada anggaran', 'caption' => $mealPlans->isEmpty() ? 'Belum ada menu hari ini.' : 'Estimasi menu terhadap anggaran.', 'percent' => $budgetPercent, 'color' => '#10B981', 'icon' => 'bi-wallet2'],
            ['is_fatigue' => false, 'title' => 'Pemulihan Fisik', 'value' => $completedSportCount.' / '.$sportPlanCount.' sesi', 'caption' => 'Selesai minggu ini / selesai + aktif.', 'percent' => $sportPercent, 'color' => '#F59E0B', 'icon' => 'bi-heart-pulse'],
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
            ? 'bg-success-subtle text-success'
            : ($fatigue < 70 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-danger-subtle text-danger');
    @endphp
    <style>
        .dash { --dash-muted: #64748b; color: #0f172a; }
        .dash .dash-card {
            background: #ffffff;
            border: 1px solid rgba(15, 23, 42, .07);
            border-radius: 1.15rem;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .04);
        }
        .dash-hero {
            position: relative;
            overflow: hidden;
            background: radial-gradient(circle at 92% 14%, rgba(228, 35, 19, .06) 0%, rgba(228, 35, 19, 0) 46%), #ffffff;
            border: 1px solid rgba(15, 23, 42, .07);
            border-radius: 1.25rem;
            box-shadow: 0 12px 34px rgba(15, 23, 42, .045);
        }
        .dash-hero h1 { font-size: clamp(1.7rem, 2.8vw, 2.25rem); letter-spacing: -.04em; color: #0f172a; }
        .dash-pill {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            border-radius: 999px;
            padding: .35rem .75rem;
            background: #E42313;
            color: #ffffff;
            font-size: .68rem;
            font-weight: 800;
            letter-spacing: .05em;
        }
        .dash-live-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
        }
        .dash-eyebrow { font-size: .68rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: #E42313; }
        .dash-section-title { font-weight: 800; letter-spacing: -.03em; color: #0f172a; }
        .dash-subtle { color: #64748b; font-size: .76rem; line-height: 1.5; }
        .dash-kpi-row { position: relative; z-index: 20; }
        .dash-kpi {
            position: relative;
            border-top: 3px solid transparent;
            transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
        }
        .dash-kpi:hover {
            transform: translateY(-3px);
            border-top-color: var(--ring-color);
            box-shadow: 0 16px 32px rgba(15, 23, 42, .08);
        }
        .dash-kpi-fatigue { position: relative; cursor: pointer; }
        .dash-kpi-fatigue:hover,
        .dash-kpi-fatigue:focus-within { z-index: 1050; }
        .dash-fatigue-popover {
            position: absolute;
            top: calc(100% + .6rem);
            left: 0;
            z-index: 1050;
            width: min(340px, calc(100vw - 2.5rem));
            padding: 1rem;
            border: 1px solid #e2e8f0;
            border-top: 3px solid #E42313;
            border-radius: 1rem;
            background: #ffffff;
            box-shadow: 0 20px 45px rgba(15, 23, 42, .16);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-4px);
            pointer-events: none;
            transition: opacity .16s ease, transform .16s ease, visibility .16s ease;
        }
        .dash-kpi-fatigue:hover .dash-fatigue-popover,
        .dash-kpi-fatigue:focus-within .dash-fatigue-popover {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
            pointer-events: auto;
        }
        .dash-icon {
            display: inline-grid;
            place-items: center;
            width: 2.3rem;
            height: 2.3rem;
            border-radius: .75rem;
            background: color-mix(in srgb, var(--ring-color) 11%, white);
            color: var(--ring-color);
            font-size: 1rem;
        }
        .dash-ring { position: relative; width: 68px; height: 68px; flex: 0 0 68px; }
        .dash-ring svg { width: 100%; height: 100%; transform: rotate(-90deg); }
        .dash-ring circle { fill: none; stroke-width: 7; }
        .dash-ring .track { stroke: #f1f5f9; }
        .dash-ring .progress-ring { stroke: var(--ring-color); stroke-linecap: round; }
        .dash-ring span { position: absolute; inset: 0; display: grid; place-items: center; font-size: .7rem; font-weight: 800; color: #0f172a; }
        .dash-kpi-value { font-size: clamp(1rem, 1.15vw, 1.22rem); font-weight: 800; letter-spacing: -.03em; color: #0f172a; overflow-wrap: anywhere; }
        .dash .dash-allocation-card { height: auto; display: flex; flex-direction: column; }
        .dash-allocation-card .dash-chart { position: relative; width: min(176px, 100%); aspect-ratio: 1; margin: .25rem auto .75rem; }
        .dash-chart-center { position: absolute; inset: 24%; display: grid; place-content: center; text-align: center; pointer-events: none; }
        .dash-chart-center strong { font-size: 1.4rem; letter-spacing: -.05em; color: #0f172a; }
        .dash-allocation-card .dash-legend-row { min-height: 1.45rem; font-size: .74rem; line-height: 1.3; padding: .15rem .35rem; border-radius: .45rem; }
        .dash-allocation-card .dash-legend-row:hover { background: #f8fafc; }
        .dash-dot { width: .58rem; height: .58rem; border-radius: 50%; flex: 0 0 .58rem; }
        .dash-timeline-card { overflow: hidden; }
        .dash-timeline-scroll { min-height: 0; overflow-x: hidden; overscroll-behavior: contain; scrollbar-width: thin; scrollbar-color: #cbd5e1 transparent; }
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
        .dash-timeline-scroll::-webkit-scrollbar-thumb { border-radius: 999px; background: #cbd5e1; }
        .dash-timeline { position: relative; }
        .dash-timeline::before { content: ''; position: absolute; top: .75rem; bottom: 1.5rem; left: 3.9rem; width: 1px; background: #e2e8f0; }
        .dash-event { position: relative; display: grid; grid-template-columns: 2.75rem 1.4rem minmax(0,1fr); gap: .5rem; padding-bottom: .9rem; }
        .dash-event:last-child { padding-bottom: 0; }
        .dash-event-dot { z-index: 1; width: .68rem; height: .68rem; margin: .38rem auto; border: 2px solid #ffffff; border-radius: 50%; background: var(--event-color); box-shadow: 0 0 0 2px var(--event-color); }
        .dash-event-body {
            border: 1px solid #e9eef5;
            border-left: 3px solid var(--event-color);
            border-radius: .85rem;
            background: #fbfcfe;
            transition: background-color .15s ease;
        }
        .dash-event-body:hover { background: #f8fafc; }
        .dash-event-body.is-routine-past { opacity: .62; }
        .dash-event-content { flex-direction: column; }
        .dash-event-actions { width: 100%; }
        .dash-status-past { background: #e2e8f0; color: #475569; }
        .dash-status-overdue { background: #fff7ed; color: #9a3412; }
        .dash-status-done { background: #dcfce7; color: #166534; }
        .dash-tag { display: inline-block; color: var(--event-color); font-size: .64rem; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; }
        .dash-meal {
            height: 100%;
            min-width: 0;
            overflow-wrap: anywhere;
            border: 1px solid #e9eef5;
            border-radius: .95rem;
            background: #fbfcfe;
        }
        .dash-task-row { border-radius: .75rem; transition: background-color .15s ease; }
        .dash-task-row:hover { background: #f8fafc; }
        .dash-insight { border: 1px solid #fee2e2; border-radius: .95rem; background: #fff5f4; color: #991b1b; }
        @media (prefers-reduced-motion: reduce) { .dash-kpi { transition: none; } }
        @media (max-width: 1199.98px) {
            .dash .dash-allocation-card, .dash .dash-timeline-card { height: auto; min-height: 0; }
            .dash-timeline-scroll { max-height: 460px; }
        }
    </style>

    <div class="dash">
        <section class="dash-hero p-4 p-lg-5 mb-4">
            <div class="row g-4 align-items-center">
                <div class="col-lg-7">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="dash-pill"><i class="bi bi-stars"></i> VITA DAILY COMMAND</span>
                        <span class="badge rounded-pill bg-light text-secondary border fw-semibold px-3 py-2">{{ $weekdays[$today] ?? $today }} · Ringkasan Harian</span>
                    </div>
                    <h1 class="fw-bold mb-2">Halo, {{ auth()->user()->name }}!</h1>
                    <p class="text-secondary mb-0" style="max-width: 520px;">AI Co-Pilot Produktivitas &amp; Perisai Burnout untuk menata aktivitas harian, fokus, dan pemulihanmu.</p>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button class="btn btn-primary px-3 py-2 fw-semibold" type="button" data-vita-prompt="Bantu susun jadwal harian saya dengan mempertimbangkan tugas, olahraga, waktu makan, dan jadwal aktif. Buat rekomendasi baru sebagai draf untuk saya setujui.">
                            <i class="bi bi-stars me-2"></i>Susun Jadwal Harian via VITA
                        </button>
                        <a class="vita-nav-link btn btn-outline-secondary px-3 py-2 fw-semibold" href="{{ route('approvals.index') }}">
                            Tinjau Persetujuan ({{ $pendingGymCount }}) <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="dash-live-card p-3 p-xl-4">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <span class="small fw-semibold text-dark">Keseimbangan Energi</span>
                            <span class="fw-bold text-dark text-nowrap" style="font-size: 0.95rem;">{{ $fatigue }}<span class="text-muted fw-semibold" style="font-size: 0.78rem;">/100</span></span>
                        </div>
                        <div class="mb-2">
                            <span class="badge rounded-pill {{ $heroBadgeClass }}" style="font-size: 0.7rem;">{{ $fatigueData['status'] }}</span>
                        </div>
                        <div class="progress mb-3" role="progressbar" aria-label="Skor Digital Fatigue" aria-valuenow="{{ $fatigue }}" aria-valuemin="0" aria-valuemax="100" style="height: 6px;">
                            <div class="progress-bar" style="width: {{ $fatigue }}%; background-color: {{ $fatigueData['color'] }};"></div>
                        </div>
                        <div class="d-flex align-items-start gap-2 pt-2 border-top border-light-subtle">
                            <i class="bi bi-shield-check mt-1 flex-shrink-0 {{ $fatigue >= 70 ? 'text-danger' : 'text-success' }}"></i>
                            <div style="font-size: 0.8rem; line-height: 1.4;">
                                <span class="fw-semibold text-dark">Burnout Shield: Aktif</span>
                                <span class="text-secondary"> · Melindungi jam istirahatmu</span>
                            </div>
                        </div>
                        <p class="text-muted mt-2 mb-0" style="font-size: 0.7rem;">Panduan kebugaran umum, bukan diagnosis medis.</p>
                    </div>
                </div>
            </div>
        </section>

        @if (! $setupComplete)
            <section class="dash-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                    <div><div class="dash-eyebrow">Mulai dari sini</div><h2 class="h5 dash-section-title mt-1 mb-1">Checklist Persiapan &amp; Personalisasi VITA</h2><p class="dash-subtle mb-0">{{ $needsPersonalization && $hasAssessment ? 'Profil diperbarui; jalankan personalisasi ulang agar rekomendasi tetap sesuai.' : 'Lengkapi tiga langkah untuk rekomendasi yang sesuai rutinitasmu.' }}</p></div>
                    <span class="badge rounded-pill text-bg-light border align-self-start">{{ (int) $hasProfile + (int) ($hasAssessment && ! $needsPersonalization) + (int) $hasApprovedSchedule }} / 3 selesai</span>
                </div>
                <div class="d-grid gap-2">
                    <div class="border rounded-3 p-3 d-flex flex-wrap align-items-center gap-3"><i class="bi {{ $hasProfile ? 'bi-check-circle-fill text-success' : 'bi-1-circle text-primary' }} fs-5"></i><div class="flex-grow-1"><strong>Lengkapi profil kesehatan</strong><div class="dash-subtle">Berat badan, tinggi, jam tidur, jam layar, dan anggaran makan.</div></div>
                        @if ($hasProfile)<span class="badge text-bg-success">Selesai</span>@else<a class="vita-nav-link btn btn-sm btn-outline-primary" href="{{ route('profile.edit') }}">Isi profil</a>@endif
                    </div>
                    <div class="border rounded-3 p-3 d-flex flex-wrap align-items-center gap-3"><i class="bi {{ $hasAssessment && ! $needsPersonalization ? 'bi-check-circle-fill text-success' : 'bi-2-circle text-primary' }} fs-5"></i><div class="flex-grow-1"><strong>Personalisasi AI VITA</strong><div class="dash-subtle">Menghitung skor kelelahan awal serta menyusun draf olahraga dan menu makan.</div></div>
                        @if ($hasAssessment && ! $needsPersonalization)
                            <span class="badge text-bg-success">Selesai</span>
                        @elseif ($hasProfile)
                            <form method="post" action="{{ route('agent.personalize') }}" id="vita-personalize-form">@csrf<button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-stars me-1"></i>Jalankan Personalisasi AI VITA{{ $needsPersonalization && $hasAssessment ? ' Ulang' : '' }}</button></form>
                            <div id="vita-personalize-status" class="w-100 small" role="status" aria-live="polite"></div>
                        @else
                            <a class="vita-nav-link btn btn-sm btn-outline-secondary" href="{{ route('profile.edit') }}">Lengkapi profil dahulu</a>
                        @endif
                    </div>
                    <div class="border rounded-3 p-3 d-flex flex-wrap align-items-center gap-3"><i class="bi {{ $hasApprovedSchedule ? 'bi-check-circle-fill text-success' : 'bi-3-circle text-primary' }} fs-5"></i><div class="flex-grow-1"><strong>Setujui jadwal latihan</strong><div class="dash-subtle">Tinjau draf sebelum dimasukkan ke agenda.</div></div>
                        @if ($hasApprovedSchedule)
                            <span class="badge text-bg-success">Selesai</span>
                        @elseif ($hasAssessment)
                            <a class="vita-nav-link btn btn-sm btn-outline-primary" href="{{ route('approvals.index') }}">Buka Pusat Persetujuan</a>
                        @else
                            <span class="small text-secondary">Menunggu personalisasi</span>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        <section class="row g-3 mb-4 dash-kpi-row" aria-label="Ringkasan kesehatan dan produktivitas">
            @foreach ($rings as $ring)
                <div class="col-sm-6 col-xl-3"><article class="dash-card dash-kpi {{ $ring['is_fatigue'] ? 'dash-kpi-fatigue' : '' }} h-100 p-3 p-lg-4" style="--ring-color: {{ $ring['color'] }}" @if ($ring['is_fatigue']) tabindex="0" @endif>
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="flex-grow-1 min-w-0">
                            <span class="dash-icon mb-3"><i class="bi {{ $ring['icon'] }}"></i></span>
                            <div class="dash-subtle fw-semibold">
                                {{ $ring['title'] }}@if ($ring['is_fatigue']) <i class="bi bi-info-circle ms-1 text-secondary" aria-hidden="true"></i>@endif
                            </div>
                            <div class="dash-kpi-value mt-1">{{ $ring['value'] }}</div>
                            @if ($ring['is_fatigue'])
                                <div class="small fw-bold {{ $ring['status_class'] }} mt-1">{{ $ring['status_label'] }}</div>
                            @endif
                        </div>
                        <div class="dash-ring" aria-label="{{ $ring['title'] }}: {{ $ring['percent'] === null ? 'belum ada data' : ($loop->first ? $ring['percent'].' dari 100' : $ring['percent'].'%') }}">
                            <svg viewBox="0 0 100 100" aria-hidden="true"><circle class="track" cx="50" cy="50" r="43" pathLength="100"></circle><circle class="progress-ring" cx="50" cy="50" r="43" pathLength="100" stroke-dasharray="{{ min(100, $ring['percent'] ?? 0) }} 100"></circle></svg>
                            <span>{{ $ring['percent'] === null ? '—' : ($loop->first ? $ring['percent'].'/100' : $ring['percent'].'%') }}</span>
                        </div>
                    </div>
                    <div class="dash-subtle mt-3">
                        {{ $ring['caption'] }}
                        @if ($ring['is_fatigue'] && $fatigue !== null && $fatigue >= 70)
                            <div class="mt-2">
                                <button class="btn btn-sm btn-outline-danger py-0 px-2" type="button" data-vita-prompt="Skor kelelahan digital saya {{ $fatigue }}/100. Bantu buatkan draf jadwal santai atau jeda pemulihan hari ini.">
                                    <i class="bi bi-cup-hot me-1"></i>Jadwalkan Jeda
                                </button>
                            </div>
                        @endif
                    </div>
                    @if ($ring['is_fatigue'])
                        <div class="dash-fatigue-popover" role="tooltip">
                            <div class="small fw-bold text-dark mb-2 d-flex align-items-center gap-1">
                                <i class="bi bi-activity text-primary"></i>
                                <span>Mengapa skor ini segini?</span>
                            </div>
                            <div class="d-grid gap-2 small">
                                @foreach ($fatigueBreakdown as $item)
                                    <div class="d-flex align-items-start gap-2">
                                        <i class="bi {{ $item['icon'] }} text-primary mt-1 flex-shrink-0"></i>
                                        <div class="min-w-0 flex-grow-1">
                                            <div class="d-flex align-items-center justify-content-between gap-2 fw-semibold text-dark">
                                                <span>{{ $item['label'] }}</span>
                                                <span class="badge rounded-pill {{ $item['badge'] }}">{{ $item['delta'] }}</span>
                                            </div>
                                            <div class="text-secondary" style="font-size: .74rem;">{{ $item['detail'] }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="border-top pt-2 mt-2 text-secondary" style="font-size: .7rem;">
                                Base score + beban kerja &amp; pemulihan hari ini (bukan diagnosis medis).
                            </div>
                        </div>
                    @endif
                </article></div>
            @endforeach
        </section>

        <section class="dash-schedule-row row g-4 mb-4 align-items-stretch">
            <div class="col-xl-5"><article id="donutAllocationCard" class="dash-card dash-allocation-card p-4">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="dash-eyebrow">Gambaran harian</div>
                        <h2 class="h5 dash-section-title mt-1 mb-1">Alokasi Waktu &amp; Energi Harian</h2>
                        <p class="dash-subtle mb-0">Agenda aktif, jam tidur, dan waktu makan hari ini.</p>
                    </div>
                    <span class="dash-icon flex-shrink-0" style="--ring-color:#3B82F6"><i class="bi bi-pie-chart"></i></span>
                </div>
                <div class="dash-chart">
                    <canvas id="vita-allocation-chart" role="img" aria-label="Alokasi waktu hari ini; rincian tersedia pada legenda di bawah." data-values="{{ implode(',', array_values($chartMinutes)) }}" data-chart-labels='{{ json_encode($chartLabels) }}'></canvas>
                    <div class="dash-chart-center"><strong>{{ number_format($chartTotal / 60, 1, ',', '.') }}<small class="fs-6"> jam</small></strong><span class="dash-subtle">dialokasikan</span></div>
                </div>
                <div id="vita-chart-error" class="alert alert-warning small mt-2 mb-0" role="status" hidden>Grafik tidak tersedia; rincian waktu tetap terlihat di bawah.</div>
                <div class="d-grid gap-1 mt-1">
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#3B82F6"></span><span class="flex-grow-1">Jam Produktif (Profil)</span><strong class="text-dark text-nowrap">{{ $formatDuration($workHoursTotalMinutes) }}</strong></div>
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle ps-3"><span class="dash-dot" style="background:#1E293B"></span><span class="flex-grow-1"><span class="me-1">↳</span>Aktivitas Terjadwal (Jam Produktif)</span><strong class="text-dark text-nowrap">{{ $formatDuration($scheduledInWorkMinutes) }}</strong></div>
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#F59E0B"></span><span class="flex-grow-1">Aktivitas di Luar Jam Produktif</span><strong class="text-dark text-nowrap">{{ $formatDuration($scheduledOutsideWorkMinutes) }}</strong></div>
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#E42313"></span><span class="flex-grow-1">Olahraga &amp; Pemulihan</span><strong class="text-dark text-nowrap">{{ $formatDuration($recoveryMinutes) }}</strong></div>
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#8B5CF6"></span><span class="flex-grow-1">Istirahat / Santai</span><strong class="text-dark text-nowrap">{{ $formatDuration($leisureMinutes) }}</strong></div>
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#0D9488"></span><span class="flex-grow-1">Tidur</span><strong class="text-dark text-nowrap">{{ $formatDuration($sleepMinutes) }}</strong></div>
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#10B981"></span><span class="flex-grow-1">Istirahat Makan</span><strong class="text-dark text-nowrap">{{ $formatDuration($mealMinutes) }}</strong></div>
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#E2E8F0"></span><span class="flex-grow-1">Waktu Luang / Transisi</span><strong class="text-dark text-nowrap">{{ $formatDuration($unallocatedMinutes) }}</strong></div>
                </div>
            </article></div>
            <div class="col-xl-7"><article id="timelineScheduleCard" class="dash-card dash-timeline-card d-flex flex-column p-4">
                <div class="dash-timeline-header flex-shrink-0 d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="dash-eyebrow">Rencana hari ini</div>
                        <h2 class="h5 dash-section-title mt-1 mb-1">Timeline Jadwal Terpadu</h2>
                        <p class="dash-subtle mb-0">Agenda disetujui dan kebiasaan makan dari profil.</p>
                    </div>
                    <a href="{{ route('calendar.download') }}" class="btn btn-sm btn-light border align-self-start fw-semibold"><i class="bi bi-calendar-plus me-1"></i>Ekspor .ics</a>
                </div>
                <div class="dash-timeline-scroll flex-grow-1 overflow-y-auto pe-2 pb-2">
                @if ($activeSchedules->isEmpty() && $completedToday->isEmpty())
                    <div class="text-center py-4"><div class="fs-1 text-secondary opacity-50"><i class="bi bi-calendar2-heart"></i></div><p class="text-secondary mt-2">Belum ada agenda disetujui untuk hari ini.</p><button class="btn btn-outline-primary btn-sm" type="button" data-vita-prompt="Bantu rancang jadwal hari ini dengan mempertimbangkan tugas, olahraga, dan waktu makan. Buat draf untuk persetujuan saya.">Minta VITA Rancang Jadwal Hari Ini</button></div>
                @endif
                <div class="{{ $timeline->isNotEmpty() ? 'dash-timeline' : '' }}" data-vita-timeline data-vita-auto-archive data-server-now="{{ $timelineNow->toIso8601String() }}" data-day-end="{{ $timelineNow->copy()->addDay()->startOfDay()->toIso8601String() }}">
                        @foreach ($timeline as $item)
                            @php
                                $schedule = $item['schedule'];
                                $eventColor = match($item['category']) { 'deep_work' => '#2563EB', 'gym' => '#E42313', 'leisure' => '#8B5CF6', default => '#10B981' };
                                $eventLabel = match($item['category']) { 'deep_work' => 'Aktivitas Produktif', 'gym' => 'Olahraga & Pemulihan', 'leisure' => 'Istirahat / Santai', 'meal_profile' => 'Kebiasaan Makan', 'meal_reminder' => 'Pengingat Makan', default => 'Istirahat' };
                            @endphp
                            <div class="dash-event" style="--event-color: {{ $eventColor }}" data-timeline-event data-start-at="{{ $item['starts_at']->toIso8601String() }}" data-manual="{{ $item['is_manual'] ? 'true' : 'false' }}" data-completed="{{ $item['is_completed'] ? 'true' : 'false' }}" @if ($item['is_manual'] && ! $item['is_completed'] && ! $item['is_missed']) data-archive-at="{{ $item['starts_at']->toIso8601String() }}" @endif>
                                <span class="small fw-bold pt-1 text-dark">{{ $item['start_time'] ?? 'Hari ini' }}</span><span class="dash-event-dot"></span>
                                <div class="dash-event-body p-3 {{ ! $item['is_manual'] && $item['is_past'] ? 'is-routine-past' : '' }}"><span class="dash-tag">{{ $eventLabel }}</span><div class="dash-event-content d-flex flex-wrap justify-content-between gap-2 mt-1"><div class="flex-grow-1"><div class="fw-bold small text-dark">{{ $item['title'] }}</div>
                                    @if ($schedule)
                                        @php $dashTimeRange = $schedule->formattedTimeRange(); @endphp
                                        @if ($dashTimeRange || $schedule->focus_area || $schedule->location)
                                            <div class="dash-subtle">@if ($dashTimeRange){{ $dashTimeRange }}@endif @if ($schedule->focus_area){{ $dashTimeRange ? ' · ' : '' }}Fokus: {{ $schedule->focus_area }}@endif @if ($schedule->location){{ ($dashTimeRange || $schedule->focus_area) ? ' · ' : '' }}{{ $schedule->location }}@endif</div>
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
                                </div></div>
                            </div>
                        @endforeach
                </div>
                </div>
            </article></div>
        </section>

        <section class="row g-4" id="vita-daily-meals-section">
            <div class="col-xl-6"><article class="dash-card p-4 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="dash-eyebrow">Nutrisi harian</div>
                        <h2 class="h5 dash-section-title mt-1 mb-1">Menu Makan Hemat</h2>
                        <p class="dash-subtle mb-0">Rencana hari ini sesuai anggaran dan target kebugaran.</p>
                    </div>
                    <span class="dash-icon flex-shrink-0" style="--ring-color:#10B981"><i class="bi bi-basket2"></i></span>
                </div>
                <div class="d-grid gap-2 flex-grow-1">
                    @foreach ($mealTypes as $type => [$label, $icon, $mealColor])
                        @php($meal = $mealPlans->firstWhere('meal_type', $type))
                        <div class="dash-meal p-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                <div class="d-flex align-items-start gap-2 min-w-0 flex-grow-1">
                                    <span class="dash-icon flex-shrink-0" style="--ring-color:{{ $mealColor }}; width: 2rem; height: 2rem; font-size: .9rem;"><i class="bi {{ $icon }}"></i></span>
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="small fw-bold" style="color: {{ $mealColor }};">{{ $label }}</span>
                                        </div>
                                        @if ($meal)
                                            <div class="small fw-bold text-dark">{{ $meal->menu_name }}</div>
                                            <div class="dash-subtle mt-1">{{ $meal->nutrition_notes ?: 'Catatan nutrisi belum tersedia.' }}</div>
                                        @else
                                            <div class="dash-subtle">Belum ada menu.</div>
                                        @endif
                                    </div>
                                </div>
                                @if ($meal)
                                    <div class="d-flex flex-wrap align-items-center gap-1 flex-shrink-0">
                                        <span class="badge rounded-pill bg-light text-dark border text-nowrap">{{ $meal->calories }} kkal</span>
                                        <span class="badge rounded-pill bg-light text-dark border text-nowrap">Rp{{ number_format($meal->estimated_cost, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-top mt-3 pt-3 small">
                    <span class="text-secondary">Total · <strong class="text-dark">{{ $mealTotalCalories }} kkal</strong></span>
                    <div class="text-end">
                        <strong class="text-dark">Rp{{ number_format($mealTotalCost, 0, ',', '.') }}</strong>
                        @if ($dailyFoodBudget > 0)
                            <span class="text-secondary ms-1">/ Rp{{ number_format($dailyFoodBudget, 0, ',', '.') }}{{ $mealTotalCost > $dailyFoodBudget ? ' · Melebihi anggaran' : '' }}</span>
                        @endif
                    </div>
                </div>
                @if ($mealPlans->isEmpty() && $hasProfile)
                    <p class="dash-subtle mt-2 mb-0" role="status" data-daily-meal-auto data-url="{{ route('agent.daily-meal-plan') }}" data-date="{{ today()->toDateString() }}">VITA sedang menyiapkan menu hari ini secara otomatis...</p>
                @elseif ($mealPlans->isEmpty())
                    <p class="dash-subtle mt-2 mb-0">Lengkapi <a class="vita-nav-link" href="{{ route('profile.edit') }}">profil kesehatan</a> agar VITA dapat menyusun menu harian.</p>
                @elseif ($mealPlans->count() < 3)
                    <p class="dash-subtle mt-2 mb-0">Menu yang tersimpan belum lengkap. Minta VITA menyusunnya kembali jika diperlukan.</p>
                @endif
            </article></div>
            <div class="col-xl-6"><article class="dash-card p-4 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="dash-eyebrow">Tetap pada prioritas</div>
                        <h2 class="h5 dash-section-title mt-1 mb-1">Radar Tugas Prioritas</h2>
                        <p class="dash-subtle mb-0">{{ number_format($activeWorkHours, 1, ',', '.') }} jam tugas aktif · diurutkan berdasarkan tenggat.</p>
                    </div>
                    <a class="vita-nav-link btn btn-sm btn-light border align-self-start fw-semibold" href="{{ route('schedules.work') }}">Lihat semua <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
                <div class="flex-grow-1">
                    @forelse ($priorityTasks as $task)
                        <div class="dash-task-row d-flex align-items-center gap-3 p-2 border-bottom">
                            <span class="dash-icon flex-shrink-0" style="--ring-color:#2563EB"><i class="bi bi-briefcase"></i></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="small fw-bold text-dark text-break">{{ $task->title }}</div>
                                <div class="dash-subtle">{{ $task->deadlineLabel() ? 'Tenggat '.$task->deadlineLabel() : 'Tanpa tenggat' }} · {{ number_format((float) $task->estimated_hours, 1, ',', '.') }} jam</div>
                            </div>
                            @if ($task->pending_recommendations_count)
                                <span class="badge rounded-pill text-bg-danger">Draf menunggu</span>
                            @else
                                <span class="badge rounded-pill bg-light text-secondary border">{{ $task->status === 'scheduled' ? 'Terjadwal' : 'Belum terjadwal' }}</span>
                            @endif
                        </div>
                    @empty
                        <p class="dash-subtle py-3 mb-0">Belum ada tugas aktif.</p>
                    @endforelse
                </div>
                <div class="dash-insight d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 mt-3">
                    <div>
                        <div class="small fw-bold"><i class="bi bi-shield-check me-1"></i> Persetujuan manusia</div>
                        <div class="dash-subtle">{{ $pendingGymCount }} draf menunggu keputusanmu.</div>
                    </div>
                    <a class="vita-nav-link btn btn-sm btn-primary fw-semibold" href="{{ route('approvals.index') }}">Tinjau draf <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
            </article></div>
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
