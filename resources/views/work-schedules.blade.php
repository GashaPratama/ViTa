@extends('layouts.app')

@section('title', 'Aktivitas Harian')
@section('meta_description', 'Kelola jadwal kerja, blok fokus, dan tugas prioritas harianmu di VITA dengan perlindungan Burnout Shield agar tetap produktif tanpa kelelahan.')

@section('content')
    @php
        $weekdays = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
        $weeklyLeisureMinutes = $weeklyLeisureMinutes ?? 0;
        $resolveActivityMeta = static function ($schedule): array {
            $text = mb_strtolower(trim(($schedule->focus_area ?? '').' '.$schedule->title));
            if ($schedule->category === 'eye_break') {
                return [
                    'key' => 'leisure',
                    'label' => 'Jeda Pemulihan',
                    'icon' => 'bi-cup-hot',
                    'dotColor' => '#E42313',
                ];
            }

            if ($schedule->category === 'leisure') {
                if (str_contains($text, 'pribadi') || str_contains($text, 'keluarga') || str_contains($text, 'belanja') || str_contains($text, 'urusan') || str_contains($text, 'ibadah')) {
                    return [
                        'key' => 'personal',
                        'label' => 'Pribadi / Lainnya',
                        'icon' => 'bi-person-heart',
                        'dotColor' => '#0284C7',
                    ];
                }

                return [
                    'key' => 'leisure',
                    'label' => 'Istirahat / Santai',
                    'icon' => 'bi-cup-hot',
                    'dotColor' => '#1F6F4A',
                ];
            }

            if (str_contains($text, 'kuliah') || str_contains($text, 'belajar') || str_contains($text, 'skripsi') || str_contains($text, 'kampus') || str_contains($text, 'matkul') || str_contains($text, 'sistem informasi') || str_contains($text, 'ujian') || str_contains($text, 'riset')) {
                return [
                    'key' => 'study',
                    'label' => 'Kuliah / Belajar',
                    'icon' => 'bi-mortarboard',
                    'dotColor' => '#4E5D8C',
                ];
            }

            return [
                'key' => 'work',
                'label' => 'Kerja / Fokus',
                'icon' => 'bi-briefcase',
                'dotColor' => '#111315',
            ];
        };
    @endphp
    <style>
        @import url('https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600;700&display=swap');

        :root {
            --sc-bg: #FAF9F6;
            --sc-white: #FFFFFF;
            --sc-charcoal: #111315;
            --sc-ink: #1C1917;
            --sc-secondary: #57534E;
            --sc-muted: #78716C;
            --sc-border: #E7E5E4;
            --sc-border-strong: #D6D3D1;
            --sc-divider: #F5F5F4;
            --sc-accent: #E42313;
            --sc-accent-hover: #C81E10;
            --sc-ease: cubic-bezier(0.22, 1, 0.36, 1);
            --sc-shadow: 0 1px 2px rgba(28, 25, 23, 0.04), 0 4px 12px rgba(28, 25, 23, 0.03);
        }

        body:has(.sched-page) {
            background-color: var(--sc-bg) !important;
            color: var(--sc-ink);
        }

        .vita-cat-hidden { display: none !important; }

        .sc-mono {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
        }

        /* Header */
        .sc-page-title {
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.15;
            color: var(--sc-ink);
            margin: 0 0 6px;
        }

        .sc-page-sub {
            font-size: 0.92rem;
            color: var(--sc-secondary);
            margin: 0;
        }

        /* Cards */
        .sc-card {
            background: var(--sc-white);
            border: 1px solid rgba(231, 229, 228, 0.95);
            border-radius: 14px;
            box-shadow: var(--sc-shadow);
        }

        .sc-section-title {
            font-size: 1.02rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--sc-ink);
            margin: 0;
        }

        .sc-subtle {
            font-size: 0.8rem;
            color: var(--sc-muted);
            line-height: 1.5;
        }

        /* KPI Cards */
        .sc-kpi-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--sc-secondary);
        }

        .sc-kpi-value {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
            font-size: 1.2rem;
            font-weight: 700;
            letter-spacing: -0.03em;
            color: var(--sc-ink);
            margin: 8px 0 6px;
        }

        .sc-kpi-value.is-accent { color: var(--sc-accent); }

        /* Buttons */
        .btn-sc-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 40px;
            padding-inline: 16px;
            border-radius: 8px;
            border: 1px solid var(--sc-accent);
            background: var(--sc-accent);
            color: var(--sc-white);
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(228, 35, 19, 0.2), 0 4px 10px rgba(228, 35, 19, 0.14);
            transition: background-color 160ms var(--sc-ease), border-color 160ms var(--sc-ease), transform 160ms var(--sc-ease);
        }

        .btn-sc-primary:hover {
            background: var(--sc-accent-hover);
            border-color: var(--sc-accent-hover);
            color: var(--sc-white);
            transform: translateY(-1px);
        }

        .btn-sc-outline {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 34px;
            padding-inline: 12px;
            border-radius: 8px;
            border: 1px solid var(--sc-border-strong);
            background: var(--sc-white);
            color: #292524;
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 160ms var(--sc-ease), border-color 160ms var(--sc-ease);
        }

        .btn-sc-outline:hover {
            background: var(--sc-bg);
            border-color: #A8A29E;
            color: var(--sc-ink);
        }

        /* Segmented Day Filter */
        .sched-page .schedule-day-filter-track {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 3px;
            padding: 4px;
            border-radius: 10px;
            background: var(--sc-divider);
            border: 1px solid var(--sc-border);
        }

        .sched-page .schedule-day-chip {
            height: 30px;
            padding: 0 12px;
            border: 0;
            border-radius: 7px;
            background: transparent;
            color: var(--sc-secondary);
            font-size: 0.78rem;
            font-weight: 500;
            transition: background-color 150ms var(--sc-ease), color 150ms var(--sc-ease);
        }

        .sched-page .schedule-day-chip:hover {
            color: var(--sc-ink);
            background: rgba(28, 25, 23, 0.04);
        }

        .sched-page .schedule-day-chip.is-active {
            background: var(--sc-charcoal);
            color: var(--sc-white);
            font-weight: 600;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.12);
        }

        /* Category Filter Pills */
        .sc-cat-bar {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
        }

        .sc-cat-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 30px;
            padding: 0 12px;
            border-radius: 999px;
            border: 1px solid var(--sc-border);
            background: var(--sc-white);
            color: var(--sc-secondary);
            font-size: 0.78rem;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 150ms var(--sc-ease), border-color 150ms var(--sc-ease), color 150ms var(--sc-ease);
        }

        .sc-cat-btn:hover {
            border-color: var(--sc-border-strong);
            color: var(--sc-ink);
            background: var(--sc-bg);
        }

        .sc-cat-btn.bg-white.fw-semibold,
        .sc-cat-btn[aria-pressed="true"] {
            background: var(--sc-charcoal) !important;
            border-color: var(--sc-charcoal) !important;
            color: var(--sc-white) !important;
            font-weight: 600;
            box-shadow: none !important;
        }

        /* List Items & History */
        .sc-row-card {
            background: var(--sc-white);
            border: 1px solid var(--sc-border);
            border-radius: 10px;
            padding: 14px 16px;
            transition: border-color 150ms var(--sc-ease), background-color 150ms var(--sc-ease);
        }

        .sc-row-card:hover {
            border-color: var(--sc-border-strong);
            background: var(--sc-bg);
        }

        .sc-dot {
            width: 8px;
            height: 8px;
            border-radius: 2px;
            flex-shrink: 0;
        }

        .sc-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 600;
            border: 1px solid var(--sc-border);
            background: var(--sc-bg);
            color: var(--sc-secondary);
        }

        .sc-pill-done {
            background: #ECFDF5;
            color: #047857;
            border-color: #A7F3D0;
        }

        .sc-pill-warn {
            background: #FFFBEB;
            color: #92400E;
            border-color: #FDE68A;
        }

        .sc-pill-danger {
            background: #FEF2F2;
            color: #B91C1C;
            border-color: #FECACA;
        }

        /* Dashed Empty State */
        .sc-empty {
            border: 1.5px dashed var(--sc-border-strong);
            background: var(--sc-bg);
            border-radius: 12px;
            padding: 28px 20px;
            text-align: center;
            font-size: 0.85rem;
            color: var(--sc-secondary);
        }

        .sc-empty a {
            color: var(--sc-accent);
            font-weight: 600;
            text-decoration: underline;
            text-decoration-color: rgba(228, 35, 19, 0.35);
            text-underline-offset: 3px;
        }

        .sc-empty a:hover {
            color: var(--sc-accent-hover);
            text-decoration-color: var(--sc-accent-hover);
        }

        /* Info Banner */
        .sc-info-banner {
            background: var(--sc-bg);
            border: 1px solid var(--sc-border);
            border-left: 3px solid var(--sc-charcoal);
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 0.82rem;
            color: var(--sc-secondary);
        }

        /* Modal Polish */
        #scheduleWorkTaskModal .modal-content {
            border: 1px solid var(--sc-border);
            border-radius: 16px;
            background: var(--sc-white);
        }

        #scheduleWorkTaskModal .form-control,
        #scheduleWorkTaskModal .form-select {
            border: 1px solid var(--sc-border);
            border-radius: 8px;
            height: 42px;
        }

        #scheduleWorkTaskModal .form-control:focus,
        #scheduleWorkTaskModal .form-select:focus {
            border-color: var(--sc-accent);
            box-shadow: 0 0 0 3px rgba(228, 35, 19, 0.12);
        }
    </style>

    <div class="sched-page">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <h1 class="sc-page-title">Aktivitas Harian</h1>
                <p class="sc-page-sub">Kelola aktivitas kuliah, pekerjaan, fokus harian, dan waktu santai dalam satu jadwal terpadu.</p>
            </div>
        </div>

        <section class="row g-3 mb-4" aria-label="Metrik produktivitas dan keseimbangan energi">
            <div class="col-md-4">
                <div class="sc-card p-4 h-100 d-flex flex-column">
                    <div class="sc-kpi-label">Beban Fokus Hari Ini</div>
                    <div class="sc-kpi-value">{{ number_format($todayFocusMinutes / 60, 1, ',', '.') }} / 6,0 jam</div>
                    <div class="sc-subtle mt-auto">Aktivitas produktif disetujui hari ini; 6 jam adalah target perencanaan, bukan batas aman.</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sc-card p-4 h-100 d-flex flex-column">
                    <div class="sc-kpi-label">Total Aktivitas Produktif &amp; Santai</div>
                    <div class="sc-kpi-value is-accent">{{ intdiv($weeklyFocusMinutes, 60) }} jam {{ $weeklyFocusMinutes % 60 }} menit</div>
                    <div class="sc-subtle mt-auto">Aktivitas produktif aktif · Waktu santai terjadwal: <span class="sc-mono">{{ intdiv($weeklyLeisureMinutes, 60) }}j {{ $weeklyLeisureMinutes % 60 }}m</span>.</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sc-card p-4 h-100 d-flex flex-column">
                    <div class="sc-kpi-label">Status Perisai Burnout</div>
                    <div class="sc-kpi-value">{{ $activeRecoveryCount ? $activeRecoveryCount.' sesi aktif' : '0 sesi aktif' }}</div>
                    <div class="sc-subtle mt-auto">Olahraga selesai minggu ini: <span class="sc-mono">{{ intdiv($weeklyRecoveryMinutes, 60) }}j {{ $weeklyRecoveryMinutes % 60 }}m</span>. Informasi jadwal, bukan penilaian kesehatan.</div>
                </div>
            </div>
        </section>

        @if (session('offer_workload_analysis'))
            <div class="sc-card p-3 p-lg-4 d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <strong class="small" style="color: var(--sc-ink);">Periksa beban dan waktu pemulihan</strong>
                    <div class="sc-subtle">Jika dipilih, konteks tugas dan kesehatan akan dikirim ke penyedia AI.</div>
                </div>
                <button class="btn-sc-outline" type="button" data-vita-prompt="Analisis tugas yang baru saya tambahkan dengan ID {{ session('offer_workload_analysis') }}. Gunakan get_pending_work_tasks dan get_all_user_schedules untuk meninjau prioritas, durasi, tanggal dan jam deadline, beban tugas dan jadwal aktif saya, serta informasi kelelahan digital yang tersedia. Jika beban padat, sarankan pemulihan fisik. Jangan membuat jadwal atau draf apa pun hanya dari permintaan analisis ini; tanyakan terlebih dahulu jika saya ingin menyusun draf.">Minta VITA analisis beban dan pemulihan</button>
            </div>
        @endif

        <section class="sc-card p-4 mb-4" aria-labelledby="work-tasks-heading">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3 pb-3 border-bottom" style="border-color: var(--sc-divider) !important;">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <h2 class="sc-section-title" id="work-tasks-heading">Tugas &amp; Aktivitas Pending</h2>
                        <button
                            type="button"
                            class="btn btn-sm rounded-circle d-inline-flex align-items-center justify-content-center p-0"
                            style="width: 22px; height: 22px; border: 1px solid var(--sc-border); background: var(--sc-bg); color: var(--sc-muted);"
                            data-bs-toggle="collapse"
                            data-bs-target="#pendingWorkInfoBox"
                            aria-expanded="false"
                            aria-controls="pendingWorkInfoBox"
                            aria-label="Informasi tentang status pending"
                            title="Apa itu status pending?"
                        >
                            <i class="bi bi-info" style="font-size: 0.9rem;"></i>
                        </button>
                    </div>
                    <p class="sc-subtle mb-0">Semua pembuatan tugas dan aktivitas harian dikelola melalui VITA Assistant atau ViBOT.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn-sc-outline" style="height: 40px; padding-inline: 14px; font-size: 0.85rem;" type="button" data-bs-toggle="modal" data-bs-target="#manualWorkScheduleModal">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>
                        <span>Tambah Kegiatan</span>
                    </button>
                    <button class="btn-sc-primary" type="button" data-vita-prompt="Analisis tugas pending, prioritas, deadline, durasi, kelelahan digital, jam makan, dan aktivitas harian aktif saya. Gunakan draft_work_schedule atau draft_leisure_schedule untuk menyusun aktivitas harian sebagai draf yang menunggu persetujuan saya.">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 10v4"/><path d="M6 6v12"/><path d="M10 3v18"/><path d="M14 8v8"/><path d="M18 5v14"/><path d="M22 10v4"/></svg>
                        <span>Susun Aktivitas via VITA</span>
                    </button>
                </div>
            </div>

            <div class="collapse mb-3" id="pendingWorkInfoBox">
                <div class="sc-info-banner">
                    <div class="fw-semibold mb-1" style="color: var(--sc-ink);">Apa itu Tugas &amp; Aktivitas Pending?</div>
                    <div>
                        Status <strong>Pending</strong> berarti tugas sudah tercatat di VITA namun belum memiliki slot jam di Aktivitas Harian aktif (termasuk tugas yang jadwal sebelumnya sudah terlewat). Klik <strong>Atur Jadwal</strong> atau perintahkan <strong>VITA Assistant</strong> untuk menjadwalkannya ke Pusat Persetujuan.
                    </div>
                </div>
            </div>

            <div class="d-grid gap-2">
                @forelse ($workTasks as $task)
                    <div class="sc-row-card d-flex flex-wrap align-items-center gap-3">
                        <form method="post" action="{{ route('work-tasks.toggle', $task) }}">
                            @csrf
                            @method('PATCH')
                            <input class="form-check-input m-0" type="checkbox" aria-label="Tandai {{ $task->title }} selesai" @checked($task->status === 'completed') @disabled($task->status === 'scheduled') onchange="this.form.requestSubmit()">
                            <noscript><button class="btn-sc-outline" type="submit" @disabled($task->status === 'scheduled')>Ubah status</button></noscript>
                        </form>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold small {{ $task->status === 'completed' ? 'text-decoration-line-through' : '' }}" style="color: {{ $task->status === 'completed' ? 'var(--sc-muted)' : 'var(--sc-ink)' }};">{{ $task->title }}</div>
                            <div class="sc-subtle"><span class="sc-mono">{{ number_format((float) $task->estimated_hours, 1, ',', '.') }} jam</span>@if ($task->deadlineLabel()) · Deadline {{ $task->deadlineLabel() }}@endif</div>
                        </div>
                        <span class="sc-pill {{ $task->priority === 'high' ? 'sc-pill-danger' : ($task->priority === 'medium' ? 'sc-pill-warn' : '') }}">{{ ['high' => 'Tinggi', 'medium' => 'Sedang', 'low' => 'Rendah'][$task->priority] }}</span>
                        @if ($task->status === 'scheduled')
                            <span class="sc-pill">Terjadwal</span>
                        @elseif ($task->status === 'pending')
                            <span class="sc-pill sc-pill-warn">Menunggu jadwal</span>
                            <button
                                class="btn-sc-outline"
                                type="button"
                                data-bs-toggle="modal"
                                data-bs-target="#scheduleWorkTaskModal"
                                data-task-schedule-trigger
                                data-action="{{ route('work-tasks.schedule', $task) }}"
                                data-title="{{ $task->title }}"
                                data-duration="{{ min(180, max(15, (int) round((float) $task->estimated_hours * 60))) }}"
                            >
                                <i class="bi bi-calendar-plus"></i><span>Atur Jadwal</span>
                            </button>
                        @endif
                        <form method="post" action="{{ route('work-tasks.destroy', $task) }}" data-vita-confirm="Hapus tugas '{{ $task->title }}'?" data-vita-confirm-title="Hapus Tugas" data-vita-confirm-ok="Ya, Hapus">
                            @csrf
                            @method('DELETE')
                            <button class="btn-sc-outline" style="color: #B91C1C; border-color: #FECACA; padding-inline: 10px;" type="submit" aria-label="Hapus {{ $task->title }}"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                @empty
                    <div class="sc-empty">
                        Tidak ada tugas atau aktivitas pending. Gunakan tombol <strong>Susun Aktivitas via VITA</strong> di atas untuk menyusun aktivitas baru.
                    </div>
                @endforelse
            </div>
        </section>

        <section class="sc-card p-4 mb-4" data-vita-auto-archive data-server-now="{{ now(config('app.timezone'))->toIso8601String() }}" data-schedule-day-container>
            <div class="mb-3 pb-3 border-bottom" style="border-color: var(--sc-divider) !important;">
                <h2 class="sc-section-title mb-1">Daftar Aktivitas Harian Aktif</h2>
                <p class="sc-subtle mb-0">Semua aktivitas produktif maupun santai dalam satu timeline. Aktivitas yang melewati waktu mulai dipindahkan ke riwayat sebagai terlewat.</p>
            </div>

            @include('partials.schedule-day-filter', ['schedules' => $workSchedules])

            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <span class="sc-subtle fw-semibold">Kategori:</span>
                <div class="sc-cat-bar" role="group" aria-label="Filter kategori aktivitas harian" id="activityCategoryFilter">
                    @php
                        $initialCategory = request('category', 'all');
                        $catButtons = [
                            ['key' => 'all', 'label' => 'Semua', 'icon' => null],
                            ['key' => 'work', 'label' => 'Kerja / Fokus', 'icon' => 'bi-briefcase'],
                            ['key' => 'study', 'label' => 'Kuliah / Belajar', 'icon' => 'bi-mortarboard'],
                            ['key' => 'leisure', 'label' => 'Istirahat / Santai', 'icon' => 'bi-cup-hot'],
                            ['key' => 'personal', 'label' => 'Pribadi / Lainnya', 'icon' => 'bi-person-heart'],
                        ];
                    @endphp
                    @foreach ($catButtons as $catBtn)
                        @php $isCatActive = $initialCategory === $catBtn['key']; @endphp
                        <button
                            type="button"
                            class="sc-cat-btn {{ $isCatActive ? 'bg-white text-dark shadow-sm fw-semibold' : 'bg-transparent text-secondary' }}"
                            data-cat-filter="{{ $catBtn['key'] }}"
                            aria-pressed="{{ $isCatActive ? 'true' : 'false' }}"
                        >
                            @if ($catBtn['icon'])<i class="bi {{ $catBtn['icon'] }}" aria-hidden="true"></i>@endif<span>{{ $catBtn['label'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            @forelse ($workSchedules as $schedule)
                @php
                    $currentOccurrence = $schedule->currentOccurrence();
                    $isRecurring = $schedule->scheduled_at === null;
                    $isPast = $currentOccurrence->lessThan(now(config('app.timezone')));
                    $meta = $resolveActivityMeta($schedule);
                    $timeRange = $schedule->formattedTimeRange();
                @endphp
                <article class="sc-row-card mb-2 d-flex flex-wrap align-items-center gap-3 {{ $schedule->day_of_week !== now(config('app.timezone'))->format('l') ? 'd-none' : '' }} {{ $initialCategory !== 'all' && $initialCategory !== $meta['key'] ? 'vita-cat-hidden' : '' }}" data-archive-at="{{ $schedule->plannedOccurrence()->toIso8601String() }}" data-schedule-card data-day="{{ $schedule->day_of_week }}" data-activity-category="{{ $meta['key'] }}">
                    <span class="sc-dot" style="background: {{ $meta['dotColor'] }};" aria-hidden="true"></span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="fw-semibold small" style="color: var(--sc-ink);">{{ $schedule->title }}</span>
                            <span class="sc-pill">{{ $meta['label'] }}</span>
                        </div>
                        <div class="sc-subtle mt-1">
                            <span class="sc-mono">{{ $currentOccurrence->locale('id')->isoFormat('dddd, D MMM YYYY') }}@if ($timeRange) · {{ $timeRange }}@endif</span>
                            @if ($schedule->location) · {{ $schedule->location }} @endif
                        </div>
                        @if ($isRecurring)
                            <div class="sc-subtle mt-1">Jadwal berikutnya: <span class="sc-mono">{{ $schedule->nextOccurrence()->locale('id')->isoFormat('dddd, D MMM YYYY') }}</span></div>
                        @endif
                    </div>
                    <span class="sc-pill {{ $schedule->is_completed ? 'sc-pill-done' : ($isPast ? 'sc-pill-warn' : '') }}">
                        {{ $schedule->is_completed ? 'Selesai dilakukan ✓' : ($isPast ? 'Sudah terlewat' : 'Terjadwal') }}
                    </span>
                    <span class="sc-pill">{{ $isRecurring ? 'Rutin Mingguan' : 'Sekali' }}</span>
                    @include('partials.schedule-actions', ['schedule' => $schedule, 'compact' => true, 'canComplete' => ! $isPast && ! $schedule->is_completed && $schedule->category !== 'eye_break'])
                </article>
            @empty
                <div class="sc-empty">
                    Belum ada aktivitas harian yang disetujui. <a href="{{ route('approvals.index') }}">Tinjau draf</a>
                </div>
            @endforelse
            @if ($workSchedules->isNotEmpty())
                <div class="sc-empty mt-2" data-schedule-filter-empty hidden>Tidak ada aktivitas pada hari dan kategori terpilih.</div>
            @endif
        </section>

        <section class="sc-card p-4" aria-labelledby="work-history-heading">
            <div class="mb-3 pb-3 border-bottom" style="border-color: var(--sc-divider) !important;">
                <h2 class="sc-section-title" id="work-history-heading">Riwayat Aktivitas Harian</h2>
            </div>
            <div style="max-height: 360px; overflow-y: auto; scrollbar-width: thin; padding-right: 4px;">
                @forelse ($workHistory as $schedule)
                    @php
                        $historyMeta = $resolveActivityMeta($schedule);
                        $historyTimeRange = $schedule->formattedTimeRange();
                    @endphp
                    <article class="sc-row-card mb-2 d-flex flex-wrap align-items-start justify-content-between gap-2">
                        <div class="min-w-0 flex-grow-1">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="sc-dot" style="background: {{ $historyMeta['dotColor'] }};" aria-hidden="true"></span>
                                <span class="fw-semibold small" style="color: var(--sc-ink);">{{ $schedule->title }}</span>
                                <span class="sc-pill">{{ $historyMeta['label'] }}</span>
                            </div>
                            <div class="sc-subtle sc-mono">
                                {{ $weekdays[$schedule->day_of_week] ?? $schedule->day_of_week }}@if ($historyTimeRange) · {{ $historyTimeRange }}@endif
                                · {{ $schedule->missed_at ? 'Terlewat' : 'Selesai' }}: {{ ($schedule->missed_at ?? $schedule->completed_at)?->format('d/m/Y H:i') ?? 'Tanggal tidak tersedia' }}
                            </div>
                        </div>
                        <span class="sc-pill {{ $schedule->missed_at ? 'sc-pill-warn' : 'sc-pill-done' }}">{{ $schedule->missed_at ? 'Terlewat' : 'Selesai' }}</span>
                    </article>
                @empty
                    <div class="sc-empty">Belum ada riwayat aktivitas harian.</div>
                @endforelse
            </div>
            {{ $workHistory->links('pagination::bootstrap-5') }}
        </section>
    </div>

    <div class="modal fade" id="manualWorkScheduleModal" tabindex="-1" aria-labelledby="manualWorkScheduleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow" style="border: 1px solid var(--sc-border); border-radius: 16px;">
                <form method="post" action="{{ route('schedules.manual.store') }}">
                    @csrf
                    <div class="modal-header border-bottom pb-3" style="border-color: var(--sc-divider) !important;">
                        <h3 class="h5 fw-bold mb-0" style="color: var(--sc-ink); letter-spacing: -0.02em;" id="manualWorkScheduleModalLabel">Tambah Kegiatan Manual</h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body pt-3">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold" for="manualWorkTitle">Judul Kegiatan</label>
                                <input class="form-control" id="manualWorkTitle" name="title" type="text" maxlength="120" placeholder="Contoh: Review PR atau Kuliah Basis Data" required>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold" for="manualWorkType">Kategori</label>
                                <select class="form-select" id="manualWorkType" name="activity_type" required>
                                    <option value="work">Kerja / Fokus</option>
                                    <option value="study">Kuliah / Belajar</option>
                                    <option value="leisure">Istirahat / Santai</option>
                                    <option value="personal">Pribadi / Lainnya</option>
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold" for="manualWorkDay">Hari</label>
                                <select class="form-select" id="manualWorkDay" name="day_of_week" required>
                                    @php $manualDefaultDay = now(config('app.timezone'))->format('l'); @endphp
                                    @foreach ($weekdays as $dayKey => $dayLabel)
                                        <option value="{{ $dayKey }}" @selected($dayKey === $manualDefaultDay)>{{ $dayLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold" for="manualWorkStart">Jam Mulai</label>
                                <input class="form-control sc-mono" id="manualWorkStart" name="start_time" type="time" value="{{ now(config('app.timezone'))->addHour()->format('H:00') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold" for="manualWorkEnd">Jam Selesai</label>
                                <input class="form-control sc-mono" id="manualWorkEnd" name="end_time" type="time" value="{{ now(config('app.timezone'))->addHours(2)->format('H:00') }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold" for="manualWorkNotes">Catatan <span style="color: var(--sc-muted); font-weight: 400;">(opsional)</span></label>
                                <input class="form-control" id="manualWorkNotes" name="notes" type="text" maxlength="255" placeholder="Catatan singkat atau lokasi kegiatan">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn-sc-outline" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn-sc-primary">Simpan Kegiatan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="scheduleWorkTaskModal" tabindex="-1" aria-labelledby="scheduleWorkTaskModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow">
                <form method="post" id="scheduleWorkTaskForm" action="">
                    @csrf
                    <div class="modal-header border-bottom pb-3" style="border-color: var(--sc-divider) !important;">
                        <h3 class="h5 fw-bold mb-0" style="color: var(--sc-ink); letter-spacing: -0.02em;" id="scheduleWorkTaskModalLabel">Atur Jadwal Aktivitas</h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body pt-3">
                        <div class="p-3 rounded-3 mb-3" style="background: var(--sc-bg); border: 1px solid var(--sc-border);">
                            <div class="sc-subtle">Tugas yang dijadwalkan</div>
                            <div class="fw-semibold small" style="color: var(--sc-ink);" id="scheduleWorkTaskTitle">-</div>
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold" for="scheduleDayOfWeek">Hari</label>
                                <select class="form-select" id="scheduleDayOfWeek" name="day_of_week" required>
                                    @php $defaultDay = now(config('app.timezone'))->format('l'); @endphp
                                    @foreach ($weekdays as $dayKey => $dayLabel)
                                        <option value="{{ $dayKey }}" @selected($dayKey === $defaultDay)>{{ $dayLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold" for="scheduleStartTime">Jam Mulai (Opsional)</label>
                                <input class="form-control sc-mono" type="time" id="scheduleStartTime" name="start_time" value="{{ now(config('app.timezone'))->addHour()->format('H:00') }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold" for="scheduleDurationMinutes">Durasi dalam menit (Opsional)</label>
                                <input class="form-control sc-mono" type="number" id="scheduleDurationMinutes" name="duration_minutes" min="15" max="180" step="15" value="60">
                                <div class="form-text">Jadwal akan langsung aktif di Daftar Aktivitas Harian Aktif (tanpa perlu Pusat Persetujuan).</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn-sc-outline" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn-sc-primary">Simpan &amp; Aktifkan Jadwal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
