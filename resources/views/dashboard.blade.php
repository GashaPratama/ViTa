@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $weekdays = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
        $mealTypes = ['breakfast' => ['Pagi', 'bi-sunrise'], 'lunch' => ['Siang', 'bi-sun'], 'dinner' => ['Malam', 'bi-moon-stars']];
        $focusPercent = (int) round($approvedFocusMinutes / 360 * 100);
        $budgetPercent = $dailyFoodBudget > 0 && $mealPlans->isNotEmpty() ? (int) round($mealTotalCost / $dailyFoodBudget * 100) : null;
        $sportPercent = $sportPlanCount > 0 ? (int) round($completedSportCount / $sportPlanCount * 100) : null;
        $fatigue = $assessment ? max(0, min(100, (int) $assessment->fatigue_score)) : null;
        $rings = [
            ['title' => 'Digital Fatigue', 'value' => $fatigue === null ? 'Belum ada data' : $fatigue.'/100', 'caption' => 'Skor terbaru, bukan diagnosis.', 'percent' => $fatigue, 'color' => '#E42313', 'icon' => 'bi-activity'],
            ['title' => 'Beban Fokus Digital', 'value' => number_format($approvedFocusMinutes / 60, 1, ',', '.').' / 6,0 jam', 'caption' => 'Target perencanaan, bukan batas aman.', 'percent' => $focusPercent, 'color' => '#2563EB', 'icon' => 'bi-laptop'],
            ['title' => 'Efisiensi Anggaran Makan', 'value' => $dailyFoodBudget > 0 ? 'Rp'.number_format($mealTotalCost, 0, ',', '.').' / Rp'.number_format($dailyFoodBudget, 0, ',', '.') : 'Belum ada anggaran', 'caption' => $mealPlans->isEmpty() ? 'Belum ada menu hari ini.' : 'Estimasi menu terhadap anggaran.', 'percent' => $budgetPercent, 'color' => '#10B981', 'icon' => 'bi-wallet2'],
            ['title' => 'Pemulihan Fisik', 'value' => $completedSportCount.' / '.$sportPlanCount.' sesi', 'caption' => 'Selesai minggu ini / selesai + aktif.', 'percent' => $sportPercent, 'color' => '#F59E0B', 'icon' => 'bi-heart-pulse'],
        ];
        $formatDuration = static fn (int $minutes): string => intdiv($minutes, 60).'j '.($minutes % 60).'m';
        $chartTotal = 1440 - $unallocatedMinutes;
        $chartLabels = [
            'Tugas Terjadwal (Dalam Jam Kerja)',
            'Sisa Jam Kerja',
            'Tugas di Luar Jam Kerja',
            'Olahraga & Pemulihan',
            'Jadwal Santai',
            'Tidur',
            'Istirahat Makan',
            'Waktu Luang / Transisi',
        ];
    @endphp
    <style>
        .dash { --dash-muted: #64748b; color: #1e293b; }
        .dash .dash-card { background: #fff; border: 1px solid #e8edf3; border-radius: 16px; box-shadow: 0 8px 26px rgba(30,41,59,.045); }
        .dash .dash-allocation-card { height: auto; display: flex; flex-direction: column; padding: 1.25rem !important; }
        .dash-allocation-card .dash-chart { width: min(160px, 100%); margin: .35rem auto; }
        .dash-allocation-card .dash-legend-row { min-height: 1.45rem; font-size: .72rem; line-height: 1.25; }
        .dash-timeline-card { overflow: hidden; }
        .dash-timeline-scroll { min-height: 0; overflow-x: hidden; overscroll-behavior: contain; scrollbar-width: thin; scrollbar-color: #cbd5e1 transparent; }
        .dash-timeline-scroll::-webkit-scrollbar { width: 6px; }
        .dash-timeline-scroll::-webkit-scrollbar-track { background: transparent; }
        .dash-timeline-scroll::-webkit-scrollbar-thumb { border-radius: 999px; background: #cbd5e1; }
        .dash-hero { position: relative; overflow: hidden; background: linear-gradient(115deg,#fff 8%,#fff7f6 76%,#ffe8e5); }
        .dash-hero::after { content: ''; position: absolute; width: 280px; height: 280px; right: -80px; top: -150px; border: 45px solid #e4231309; border-radius: 50%; pointer-events: none; }
        .dash-eyebrow { font-size: .68rem; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; color: #e42313; }
        .dash-hero h1 { font-size: clamp(1.7rem,3vw,2.4rem); letter-spacing: -.055em; }
        .dash-pill { display: inline-flex; align-items: center; gap: .45rem; border-radius: 999px; padding: .5rem .75rem; background: linear-gradient(135deg,#e42313,#b91c1c); color: white; font-size: .7rem; font-weight: 800; }
        .dash-kpi { transition: transform .18s ease, box-shadow .18s ease; }
        .dash-kpi:hover { transform: translateY(-4px); box-shadow: 0 16px 30px rgba(30,41,59,.09); }
        .dash-icon { display: inline-grid; place-items: center; width: 2.25rem; height: 2.25rem; border-radius: .75rem; background: color-mix(in srgb, var(--ring-color) 10%, white); color: var(--ring-color); }
        .dash-ring { position: relative; width: 72px; height: 72px; flex: 0 0 72px; }
        .dash-ring svg { width: 100%; height: 100%; transform: rotate(-90deg); }
        .dash-ring circle { fill: none; stroke-width: 7; }
        .dash-ring .track { stroke: #f1f5f9; }
        .dash-ring .progress-ring { stroke: var(--ring-color); stroke-linecap: round; }
        .dash-ring span { position: absolute; inset: 0; display: grid; place-items: center; font-size: .71rem; font-weight: 800; }
        .dash-kpi-value { font-size: clamp(1rem, 1.15vw, 1.25rem); font-weight: 800; letter-spacing: -.035em; overflow-wrap: anywhere; }
        .dash-subtle { color: #64748b; font-size: .75rem; line-height: 1.55; }
        .dash-section-title { font-weight: 800; letter-spacing: -.035em; }
        .dash-chart { position: relative; width: min(230px, 100%); aspect-ratio: 1; margin: 0 auto; }
        .dash-chart-center { position: absolute; inset: 25%; display: grid; place-content: center; text-align: center; pointer-events: none; }
        .dash-chart-center strong { font-size: 1.5rem; letter-spacing: -.06em; }
        .dash-dot { width: .62rem; height: .62rem; border-radius: 50%; flex: 0 0 .62rem; }
        .dash-timeline { position: relative; }
        .dash-timeline::before { content: ''; position: absolute; top: .7rem; bottom: 1.5rem; left: 3.9rem; width: 1px; background: #e2e8f0; }
        .dash-event { position: relative; display: grid; grid-template-columns: 2.75rem 1.4rem minmax(0,1fr); gap: .5rem; padding-bottom: 1rem; }
        .dash-event:last-child { padding-bottom: 0; }
        .dash-event-dot { z-index: 1; width: .7rem; height: .7rem; margin: .35rem auto; border: 2px solid #fff; border-radius: 50%; background: var(--event-color); box-shadow: 0 0 0 2px var(--event-color); }
        .dash-event-body { border: 1px solid #edf1f5; border-radius: 12px; background: #fafbfd; }
        .dash-event-body.is-routine-past { opacity: .65; }
        .dash-event-content { flex-direction: column; }
        .dash-event-actions { width: 100%; }
        .dash-status-past { background: #e2e8f0; color: #475569; }
        .dash-status-overdue { background: #fff7ed; color: #9a3412; }
        .dash-status-done { background: #dcfce7; color: #166534; }
        .dash-tag { display: inline-block; color: var(--event-color); font-size: .64rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; }
        .dash-meal { flex: 1 1 10rem; min-width: 0; overflow-wrap: anywhere; border: 1px solid #edf1f5; border-radius: 12px; background: #fbfcfe; }
        .dash-insight { border-radius: 12px; background: #fff5f3; color: #9f2d25; }
        @media (prefers-reduced-motion: reduce) { .dash-kpi { transition: none; } }
        @media (max-width: 991.98px) {
            .dash .dash-allocation-card, .dash .dash-timeline-card { height: auto; min-height: 0; }
            .dash-timeline-scroll { max-height: 460px; }
        }
    </style>

    <div class="dash">
        <section class="dash-card dash-hero p-4 p-lg-5 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-4 position-relative">
                <div>
                    <span class="dash-pill"><i class="bi bi-stars"></i> VITA DAILY COMMAND</span>
                    <p class="dash-eyebrow mt-4 mb-2">{{ $weekdays[$today] ?? $today }} · Ringkasan harian</p>
                    <h1 class="fw-bold mb-2">Halo, {{ auth()->user()->name }}!</h1>
                    <p class="fw-semibold mb-2">AI Co-Pilot Produktivitas &amp; Perisai Burnout untuk Talenta Ekonomi Digital</p>
                    <p class="text-secondary mb-2">{{ $assessment?->ai_summary ? \Illuminate\Support\Str::limit($assessment->ai_summary, 150) : 'Atur fokus, makan, dan pemulihanmu dalam satu tempat.' }}</p>
                    <div class="small fw-semibold text-secondary"><i class="bi bi-heart-pulse me-1 text-primary"></i>Status Keseimbangan Energi: Data belum cukup
                        @if ($assessment) · Digital Fatigue {{ $fatigue }}/100 @endif
                    </div>
                    <div class="small fw-semibold text-primary mt-2">
                        <i class="bi bi-shield-check me-1"></i>Burnout Shield: Aktif ·
                        {{ $burnoutShieldCount > 0 ? $burnoutShieldCount.' sesi perlindungan dalam 7 hari terakhir' : 'Siap melindungi jam istirahatmu' }}
                    </div>
                </div>
                <span class="rounded-circle bg-white p-3 shadow-sm text-primary fs-3 d-none d-md-inline-flex"><i class="bi bi-activity"></i></span>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-4 position-relative">
                <button class="btn btn-primary px-3" type="button" data-vita-prompt="Bantu susun jadwal harian saya dengan mempertimbangkan tugas, olahraga, waktu makan, dan jadwal aktif. Buat rekomendasi baru sebagai draf untuk saya setujui."><i class="bi bi-stars me-2"></i>Susun Jadwal Harian via VITA</button>
                <a class="vita-nav-link btn btn-light border px-3" href="{{ route('approvals.index') }}">Tinjau Antrean Persetujuan ({{ $pendingGymCount }}) <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        </section>

        @if (! $setupComplete)
            <section class="dash-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                    <div><div class="dash-eyebrow">Mulai dari sini</div><h2 class="h5 dash-section-title mt-2 mb-1">Checklist Persiapan &amp; Personalisasi VITA</h2><p class="dash-subtle mb-0">{{ $needsPersonalization && $hasAssessment ? 'Profil diperbarui; jalankan personalisasi ulang agar rekomendasi tetap sesuai.' : 'Lengkapi tiga langkah untuk rekomendasi yang sesuai rutinitasmu.' }}</p></div>
                    <span class="badge rounded-pill soft-crimson align-self-start">{{ $setupProgress }}% selesai</span>
                </div>
                <div class="progress mb-3" role="progressbar" aria-label="Progres persiapan VITA" aria-valuenow="{{ $setupProgress }}" aria-valuemin="0" aria-valuemax="100" style="height: .45rem"><div class="progress-bar bg-vita-red" style="width: {{ $setupProgress }}%"></div></div>
                <div class="d-grid gap-2">
                    <div class="border rounded-3 p-3 d-flex flex-wrap align-items-center gap-3"><i class="bi {{ $hasProfile ? 'bi-check-circle-fill text-success' : 'bi-1-circle text-primary' }} fs-5"></i><div class="flex-grow-1"><strong>Lengkapi profil &amp; kebiasaan</strong><div class="dash-subtle">Isi biometrik, rutinitas, dan anggaran makan.</div></div><a class="vita-nav-link btn btn-sm btn-outline-primary" href="{{ route('profile.edit') }}">{{ $hasProfile ? 'Lihat profil' : 'Lengkapi profil' }}</a></div>
                    <div class="border rounded-3 p-3 d-flex flex-wrap align-items-center gap-3"><i class="bi {{ $hasAssessment && ! $needsPersonalization ? 'bi-check-circle-fill text-success' : 'bi-2-circle text-primary' }} fs-5"></i><div class="flex-grow-1"><strong>Jalankan personalisasi AI VITA{{ $needsPersonalization && $hasAssessment ? ' ulang' : '' }}</strong><div class="dash-subtle">Analisis kebiasaan, menu, dan draf aktivitas.</div></div>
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

        <section class="row g-3 mb-4" aria-label="Ringkasan kesehatan dan produktivitas">
            @foreach ($rings as $ring)
                <div class="col-sm-6 col-xl-3"><article class="dash-card dash-kpi h-100 p-3 p-lg-4" style="--ring-color: {{ $ring['color'] }}">
                    <div class="d-flex justify-content-between gap-2">
                        <div class="flex-grow-1 min-w-0"><span class="dash-icon mb-3"><i class="bi {{ $ring['icon'] }}"></i></span><div class="dash-subtle fw-semibold">{{ $ring['title'] }}</div><div class="dash-kpi-value mt-1">{{ $ring['value'] }}</div></div>
                        <div class="dash-ring" aria-label="{{ $ring['title'] }}: {{ $ring['percent'] === null ? 'belum ada data' : ($loop->first ? $ring['percent'].' dari 100' : $ring['percent'].'%') }}">
                            <svg viewBox="0 0 100 100" aria-hidden="true"><circle class="track" cx="50" cy="50" r="43" pathLength="100"></circle><circle class="progress-ring" cx="50" cy="50" r="43" pathLength="100" stroke-dasharray="{{ min(100, $ring['percent'] ?? 0) }} 100"></circle></svg>
                            <span>{{ $ring['percent'] === null ? '—' : ($loop->first ? $ring['percent'].'/100' : $ring['percent'].'%') }}</span>
                        </div>
                    </div>
                    <div class="dash-subtle mt-3">{{ $ring['caption'] }}</div>
                </article></div>
            @endforeach
        </section>

        <section class="dash-schedule-row row g-4 mb-4 align-items-stretch">
            <div class="col-xl-5"><article id="donutAllocationCard" class="dash-card dash-allocation-card p-4">
                <div class="dash-eyebrow">Gambaran harian</div><h2 class="h5 dash-section-title mt-2 mb-1">Alokasi Waktu &amp; Energi Harian</h2>
                <p class="dash-subtle mb-3">Agenda aktif, jam tidur, dan tiga waktu makan hari ini; menit yang bertabrakan dihitung satu kali.</p>
                <div class="dash-chart">
                    <canvas id="vita-allocation-chart" role="img" aria-label="Alokasi waktu hari ini; rincian tersedia pada legenda di bawah." data-values="{{ implode(',', array_values($chartMinutes)) }}" data-chart-labels='{{ json_encode($chartLabels) }}'></canvas>
                    <div class="dash-chart-center"><strong>{{ number_format($chartTotal / 60, 1, ',', '.') }}<small class="fs-6"> jam</small></strong><span class="dash-subtle">dialokasikan</span></div>
                </div>
                <div id="vita-chart-error" class="alert alert-warning small mt-3 mb-0" role="status" hidden>Grafik tidak tersedia; rincian waktu tetap terlihat di bawah.</div>
                <div class="d-grid gap-1 mt-2">
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#3B82F6"></span><span class="flex-grow-1">Jam Kerja (Profil)</span><strong class="text-dark text-nowrap">{{ $formatDuration($workHoursTotalMinutes) }}</strong></div>
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle ps-3"><span class="dash-dot" style="background:#1E293B"></span><span class="flex-grow-1"><span class="me-1">↳</span>Tugas Terjadwal (Dalam Jam Kerja)</span><strong class="text-dark text-nowrap">{{ $formatDuration($scheduledInWorkMinutes) }}</strong></div>
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#F59E0B"></span><span class="flex-grow-1">Tugas di Luar Jam Kerja</span><strong class="text-dark text-nowrap">{{ $formatDuration($scheduledOutsideWorkMinutes) }}</strong></div>
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#E42313"></span><span class="flex-grow-1">Olahraga &amp; Pemulihan</span><strong class="text-dark text-nowrap">{{ $formatDuration($recoveryMinutes) }}</strong></div>
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#8B5CF6"></span><span class="flex-grow-1">Jadwal Santai</span><strong class="text-dark text-nowrap">{{ $formatDuration($leisureMinutes) }}</strong></div>
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#0D9488"></span><span class="flex-grow-1">Tidur</span><strong class="text-dark text-nowrap">{{ $formatDuration($sleepMinutes) }}</strong></div>
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#10B981"></span><span class="flex-grow-1">Istirahat Makan</span><strong class="text-dark text-nowrap">{{ $formatDuration($mealMinutes) }}</strong></div>
                    <div class="dash-legend-row d-flex align-items-center gap-2 dash-subtle"><span class="dash-dot" style="background:#E2E8F0"></span><span class="flex-grow-1">Waktu Luang / Transisi</span><strong class="text-dark text-nowrap">{{ $formatDuration($unallocatedMinutes) }}</strong></div>
                </div>
            </article></div>
            <div class="col-xl-7"><article id="timelineScheduleCard" class="dash-card dash-timeline-card d-flex flex-column p-4">
                <div class="dash-timeline-header flex-shrink-0 d-flex flex-wrap justify-content-between gap-2 mb-3"><div><div class="dash-eyebrow">Rencana hari ini</div><h2 class="h5 dash-section-title mt-2 mb-1">Timeline Jadwal Terpadu</h2><p class="dash-subtle mb-0">Agenda disetujui dan kebiasaan makan dari profil.</p></div><a href="{{ route('calendar.download') }}" class="btn btn-sm btn-light border align-self-start"><i class="bi bi-calendar-plus me-1"></i>Kalender</a></div>
                <div class="dash-timeline-scroll flex-grow-1 overflow-y-auto pe-2 pb-2">
                @if ($activeSchedules->isEmpty() && $completedToday->isEmpty())
                    <div class="text-center py-4"><div class="fs-1 text-secondary opacity-50"><i class="bi bi-calendar2-heart"></i></div><p class="text-secondary mt-2">Belum ada agenda disetujui untuk hari ini.</p><button class="btn btn-outline-primary btn-sm" type="button" data-vita-prompt="Bantu rancang jadwal hari ini dengan mempertimbangkan tugas, olahraga, dan waktu makan. Buat draf untuk persetujuan saya.">Minta VITA Rancang Jadwal Hari Ini</button></div>
                @endif
                <div class="{{ $timeline->isNotEmpty() ? 'dash-timeline' : '' }}" data-vita-timeline data-vita-auto-archive data-server-now="{{ $timelineNow->toIso8601String() }}" data-day-end="{{ $timelineNow->copy()->addDay()->startOfDay()->toIso8601String() }}">
                        @foreach ($timeline as $item)
                            @php
                                $schedule = $item['schedule'];
                                $eventColor = match($item['category']) { 'deep_work' => '#2563EB', 'gym' => '#E42313', 'leisure' => '#8B5CF6', default => '#10B981' };
                                $eventLabel = match($item['category']) { 'deep_work' => 'Blok Kerja', 'gym' => 'Olahraga & Pemulihan', 'leisure' => 'Jadwal Santai', 'meal_profile' => 'Kebiasaan Makan', 'meal_reminder' => 'Pengingat Makan', default => 'Istirahat' };
                            @endphp
                            <div class="dash-event" style="--event-color: {{ $eventColor }}" data-timeline-event data-start-at="{{ $item['starts_at']->toIso8601String() }}" data-manual="{{ $item['is_manual'] ? 'true' : 'false' }}" data-completed="{{ $item['is_completed'] ? 'true' : 'false' }}" @if ($item['is_manual'] && ! $item['is_completed'] && ! $item['is_missed']) data-archive-at="{{ $item['starts_at']->toIso8601String() }}" @endif>
                                <span class="small fw-bold pt-1">{{ $item['start_time'] }}</span><span class="dash-event-dot"></span>
                                <div class="dash-event-body p-3 {{ ! $item['is_manual'] && $item['is_past'] ? 'is-routine-past' : '' }}"><span class="dash-tag">{{ $eventLabel }}</span><div class="dash-event-content d-flex flex-wrap justify-content-between gap-2 mt-1"><div class="flex-grow-1"><div class="fw-bold small">{{ $item['title'] }}</div>
                                    @if ($schedule)<div class="dash-subtle">{{ $schedule->duration_minutes }} menit @if ($schedule->focus_area) · Fokus: {{ $schedule->focus_area }} @endif @if ($schedule->location) · {{ $schedule->location }} @endif</div>@else<div class="dash-subtle">Waktu dari profil; durasi belum ditentukan.</div>@endif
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

        <section class="row g-4">
            <div class="col-xl-6"><article class="dash-card p-4">
                <div class="d-flex justify-content-between gap-2 mb-4"><div><div class="dash-eyebrow">Nutrisi harian</div><h2 class="h5 dash-section-title mt-2 mb-1">Menu Makan Hemat</h2><p class="dash-subtle mb-0">Rencana hari ini sesuai data VITA.</p></div><span class="dash-icon" style="--ring-color:#10B981"><i class="bi bi-basket2"></i></span></div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($mealTypes as $type => [$label, $icon])
                        @php($meal = $mealPlans->firstWhere('meal_type', $type))
                        <div class="dash-meal p-3">
                            <div class="text-primary mb-2"><i class="bi {{ $icon }}"></i> <span class="small fw-bold">{{ $label }}</span></div>
                            @if ($meal)
                                <div class="small fw-bold">{{ $meal->menu_name }}</div>
                                <div class="dash-subtle d-flex flex-wrap column-gap-2 mt-1"><span>{{ $meal->calories }} kkal</span><span>Rp{{ number_format($meal->estimated_cost, 0, ',', '.') }}</span></div>
                                <div class="dash-subtle mt-2">{{ $meal->nutrition_notes ?: 'Catatan nutrisi belum tersedia.' }}</div>
                            @else
                                <div class="dash-subtle">Belum ada menu.</div>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="d-flex flex-wrap justify-content-between gap-2 border-top mt-3 pt-3 small"><span class="text-secondary">Total · {{ $mealTotalCalories }} kkal</span><strong>Rp{{ number_format($mealTotalCost, 0, ',', '.') }}</strong></div>
                @if ($dailyFoodBudget > 0)<div class="dash-subtle mt-1">Anggaran harian Rp{{ number_format($dailyFoodBudget, 0, ',', '.') }}{{ $mealTotalCost > $dailyFoodBudget ? ' · Melebihi anggaran' : '' }}</div>@endif
                @if ($hasProfile)<p class="dash-subtle mt-2 mb-0">Untuk menyusun menu otomatis, anggaran, tujuan kebugaran, dan rekomendasi kalori yang tersedia dikirim ke penyedia AI.</p>@endif
                @if ($mealPlans->isEmpty() && $hasProfile)
                    <p class="dash-subtle mt-3 mb-0" role="status" data-daily-meal-auto data-url="{{ route('agent.daily-meal-plan') }}" data-date="{{ today()->toDateString() }}">VITA sedang menyiapkan menu hari ini secara otomatis...</p>
                @elseif ($mealPlans->isEmpty())
                    <p class="dash-subtle mt-3 mb-0">Lengkapi <a class="vita-nav-link" href="{{ route('profile.edit') }}">profil kesehatan</a> agar VITA dapat menyusun menu harian.</p>
                @elseif ($mealPlans->count() < 3)
                    <p class="dash-subtle mt-3 mb-0">Menu yang tersimpan belum lengkap. Minta VITA menyusunnya kembali jika diperlukan.</p>
                @endif
            </article></div>
            <div class="col-xl-6"><article class="dash-card p-4">
                <div class="d-flex justify-content-between gap-2 mb-3"><div><div class="dash-eyebrow">Tetap pada prioritas</div><h2 class="h5 dash-section-title mt-2 mb-1">Radar Tugas Prioritas</h2><p class="dash-subtle mb-0">{{ number_format($activeWorkHours, 1, ',', '.') }} jam tugas aktif · diurutkan berdasarkan tenggat.</p></div><a class="vita-nav-link btn btn-sm btn-light border align-self-start" href="{{ route('schedules.work') }}">Lihat semua <i class="bi bi-arrow-right"></i></a></div>
                @forelse ($priorityTasks as $task)
                    <div class="d-flex align-items-center gap-3 py-3 border-bottom"><span class="dash-icon" style="--ring-color:#2563EB"><i class="bi bi-briefcase"></i></span><div class="flex-grow-1 min-w-0"><div class="small fw-bold text-break">{{ $task->title }}</div><div class="dash-subtle">{{ $task->deadlineLabel() ? 'Tenggat '.$task->deadlineLabel() : 'Tanpa tenggat' }} · {{ number_format((float) $task->estimated_hours, 1, ',', '.') }} jam</div></div>
                        @if ($task->pending_recommendations_count)<span class="badge rounded-pill text-bg-danger">Draf menunggu</span>@else<span class="badge rounded-pill text-bg-light text-secondary">{{ $task->status === 'scheduled' ? 'Terjadwal' : 'Belum terjadwal' }}</span>@endif
                    </div>
                @empty
                    <p class="dash-subtle py-3">Belum ada tugas aktif.</p>
                @endforelse
                <div class="dash-insight d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 mt-3"><div><div class="small fw-bold"><i class="bi bi-shield-check me-1"></i> Persetujuan manusia</div><div class="dash-subtle">{{ $pendingGymCount }} draf menunggu keputusanmu.</div></div><a class="vita-nav-link btn btn-sm btn-primary" href="{{ route('approvals.index') }}">Tinjau draf <i class="bi bi-arrow-right ms-1"></i></a></div>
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
                if (window.innerWidth >= 992) {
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
