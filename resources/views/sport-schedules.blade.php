@extends('layouts.app')

@section('title', 'Jadwal Olahraga')
@section('meta_description', 'Atur sesi olahraga dan pemulihan fisik mingguan di VITA, pantau progres kebugaran, dan ekspor jadwal langsung ke kalender (.ics).')

@section('content')
    @php
        $weekdays = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
    @endphp
    <style>
        @import url('https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600;700&display=swap');

        :root {
            --sp-bg: #FAF9F6;
            --sp-white: #FFFFFF;
            --sp-charcoal: #111315;
            --sp-ink: #1C1917;
            --sp-secondary: #57534E;
            --sp-muted: #78716C;
            --sp-border: #E7E5E4;
            --sp-border-strong: #D6D3D1;
            --sp-divider: #F5F5F4;
            --sp-accent: #E42313;
            --sp-accent-hover: #C81E10;
            --sp-ease: cubic-bezier(0.22, 1, 0.36, 1);
            --sp-shadow: 0 1px 2px rgba(28, 25, 23, 0.04), 0 4px 12px rgba(28, 25, 23, 0.03);
        }

        body:has(.sport-page) {
            background-color: var(--sp-bg) !important;
            color: var(--sp-ink);
        }

        .sp-mono {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
        }

        .sp-page-title {
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.15;
            color: var(--sp-ink);
            margin: 0 0 6px;
        }

        .sp-page-sub {
            font-size: 0.92rem;
            color: var(--sp-secondary);
            margin: 0;
        }

        .sp-card {
            background: var(--sp-white);
            border: 1px solid rgba(231, 229, 228, 0.95);
            border-radius: 14px;
            box-shadow: var(--sp-shadow);
        }

        .sp-section-title {
            font-size: 1.02rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--sp-ink);
            margin: 0;
        }

        .sp-subtle {
            font-size: 0.8rem;
            color: var(--sp-muted);
            line-height: 1.5;
        }

        .btn-sp-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 40px;
            padding-inline: 16px;
            border-radius: 8px;
            border: 1px solid var(--sp-accent);
            background: var(--sp-accent);
            color: var(--sp-white);
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(228, 35, 19, 0.2), 0 4px 10px rgba(228, 35, 19, 0.14);
            transition: background-color 160ms var(--sp-ease), border-color 160ms var(--sp-ease), transform 160ms var(--sp-ease);
        }

        .btn-sp-primary:hover {
            background: var(--sp-accent-hover);
            border-color: var(--sp-accent-hover);
            color: var(--sp-white);
            transform: translateY(-1px);
        }

        .btn-sp-outline {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 40px;
            padding-inline: 16px;
            border-radius: 8px;
            border: 1px solid var(--sp-border-strong);
            background: var(--sp-white);
            color: #292524;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(28, 25, 23, 0.03);
            transition: background-color 160ms var(--sp-ease), border-color 160ms var(--sp-ease), color 160ms var(--sp-ease);
        }

        .btn-sp-outline:hover {
            background: var(--sp-bg);
            border-color: #A8A29E;
            color: var(--sp-ink);
        }

        /* Readiness KPI Strip */
        .sp-readiness-value {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
            font-size: 1.35rem;
            font-weight: 700;
            letter-spacing: -0.03em;
            color: var(--sp-accent);
            margin: 8px 0 6px;
        }

        .sp-fatigue-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 8px;
            background: var(--sp-bg);
            border: 1px solid var(--sp-border);
            font-size: 0.8rem;
            color: var(--sp-secondary);
        }

        /* Segmented Day Filter */
        .sport-page .schedule-day-filter-track {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 3px;
            padding: 4px;
            border-radius: 10px;
            background: var(--sp-divider);
            border: 1px solid var(--sp-border);
        }

        .sport-page .schedule-day-chip {
            height: 30px;
            padding: 0 12px;
            border: 0;
            border-radius: 7px;
            background: transparent;
            color: var(--sp-secondary);
            font-size: 0.78rem;
            font-weight: 500;
            transition: background-color 150ms var(--sp-ease), color 150ms var(--sp-ease);
        }

        .sport-page .schedule-day-chip:hover {
            color: var(--sp-ink);
            background: rgba(28, 25, 23, 0.04);
        }

        .sport-page .schedule-day-chip.is-active {
            background: var(--sp-charcoal);
            color: var(--sp-white);
            font-weight: 600;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.12);
        }

        /* Rows & Badges */
        .sp-row-card {
            background: var(--sp-white);
            border: 1px solid var(--sp-border);
            border-radius: 10px;
            padding: 14px 16px;
            transition: border-color 150ms var(--sp-ease), background-color 150ms var(--sp-ease);
        }

        .sp-row-card:hover {
            border-color: var(--sp-border-strong);
            background: var(--sp-bg);
        }

        .sp-meta-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 8px;
            background: var(--sp-bg);
            border: 1px solid var(--sp-border);
            font-size: 0.78rem;
            color: var(--sp-secondary);
        }

        .sp-meta-chip strong {
            color: var(--sp-ink);
            font-weight: 600;
        }

        .sp-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 600;
            border: 1px solid var(--sp-border);
            background: var(--sp-bg);
            color: var(--sp-secondary);
            white-space: nowrap;
        }

        .sp-pill-done {
            background: #ECFDF5;
            color: #047857;
            border-color: #A7F3D0;
        }

        .sp-pill-warn {
            background: #FFFBEB;
            color: #92400E;
            border-color: #FDE68A;
        }

        .sp-empty {
            border: 1.5px dashed var(--sp-border-strong);
            background: var(--sp-bg);
            border-radius: 12px;
            padding: 28px 20px;
            text-align: center;
            font-size: 0.85rem;
            color: var(--sp-secondary);
        }

        .sp-empty a {
            color: var(--sp-accent);
            font-weight: 600;
            text-decoration: underline;
            text-decoration-color: rgba(228, 35, 19, 0.35);
            text-underline-offset: 3px;
        }

        .sp-empty a:hover {
            color: var(--sp-accent-hover);
            text-decoration-color: var(--sp-accent-hover);
        }

        .sp-history-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px 18px;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid var(--sp-divider);
            font-size: 0.8rem;
            color: var(--sp-secondary);
        }

        .sp-history-meta strong {
            color: var(--sp-ink);
            font-weight: 600;
        }
    </style>

    <div class="sport-page">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <h1 class="sp-page-title">Jadwal Olahraga</h1>
                <p class="sp-page-sub">Sesi yang melewati waktu mulai dipindahkan ke riwayat sebagai terlewat.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn-sp-outline" type="button" data-bs-toggle="modal" data-bs-target="#manualSportScheduleModal">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>
                    <span>Tambah Olahraga</span>
                </button>
                <button class="btn-sp-primary" type="button" data-vita-prompt="Pertimbangkan kelelahan digital, jam makan, blok kerja, dan jadwal aktif saya. Gunakan draft_gym_schedule untuk membuat draf jadwal olahraga yang menunggu persetujuan saya.">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 10v4"/><path d="M6 6v12"/><path d="M10 3v18"/><path d="M14 8v8"/><path d="M18 5v14"/><path d="M22 10v4"/></svg>
                    <span>Minta Draf Jadwal Olahraga ke VITA</span>
                </button>
                <a class="btn-sp-outline" href="{{ route('schedules.sport.calendar') }}">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                    <span>Unduh Kalender (.ics)</span>
                </a>
            </div>
        </div>

        <section class="sp-card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <h2 class="sp-section-title">Ringkasan Kesiapan Fisik</h2>
                    <div class="sp-readiness-value">{{ $completedThisWeek }} sesi selesai minggu ini</div>
                    <p class="sp-subtle mb-0">Indikator kebiasaan ini bukan diagnosis medis atau ukuran langsung pemulihan fisik.</p>
                </div>
                <div class="sp-fatigue-chip">
                    <span>Digital Fatigue terbaru:</span>
                    <strong class="sp-mono" style="color: var(--sp-ink);">{{ $assessment ? $assessment->fatigue_score.'/100' : 'belum ada analisis' }}</strong>
                </div>
            </div>
        </section>

        <section class="sp-card p-4 mb-4" data-vita-auto-archive data-server-now="{{ now(config('app.timezone'))->toIso8601String() }}" data-schedule-day-container>
            <div class="mb-3 pb-3 border-bottom" style="border-color: var(--sp-divider) !important;">
                <h2 class="sp-section-title">Jadwal Olahraga Aktif</h2>
            </div>

            @include('partials.schedule-day-filter', ['schedules' => $sportSchedules])

            @forelse ($sportSchedules as $schedule)
                @php
                    $currentOccurrence = $schedule->currentOccurrence();
                    $isRecurring = $schedule->scheduled_at === null;
                    $isPast = $currentOccurrence->lessThan(now(config('app.timezone')));
                    $sportTimeRange = $schedule->formattedTimeRange();
                @endphp
                <article class="sp-row-card mb-2 d-flex flex-wrap align-items-center gap-3 {{ $schedule->day_of_week !== now(config('app.timezone'))->format('l') ? 'd-none' : '' }}" data-archive-at="{{ $schedule->plannedOccurrence()->toIso8601String() }}" data-schedule-card data-day="{{ $schedule->day_of_week }}">
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold small" style="color: var(--sp-ink);">{{ $schedule->title }}</div>
                        <div class="sp-subtle sp-mono mt-1">{{ $currentOccurrence->locale('id')->isoFormat('dddd, D MMM YYYY') }}@if ($sportTimeRange) · {{ $sportTimeRange }}@endif</div>
                        @if ($isRecurring)
                            <div class="sp-subtle mt-1">Jadwal berikutnya: <span class="sp-mono">{{ $schedule->nextOccurrence()->locale('id')->isoFormat('dddd, D MMM YYYY') }}</span></div>
                        @endif
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <span class="sp-meta-chip"><strong>Fokus Latihan:</strong> {{ $schedule->focus_area ?? 'Belum ditentukan' }}</span>
                            <span class="sp-meta-chip"><strong>Lokasi:</strong> {{ $schedule->location ?? 'Belum ditentukan' }}</span>
                        </div>
                    </div>
                    <span class="sp-pill {{ $schedule->is_completed ? 'sp-pill-done' : ($isPast ? 'sp-pill-warn' : '') }}">
                        {{ $schedule->is_completed ? 'Selesai dilakukan ✓' : ($isPast ? 'Sudah terlewat' : 'Terjadwal') }}
                    </span>
                    <span class="sp-pill">{{ $isRecurring ? 'Rutin Mingguan' : 'Sekali' }}</span>
                    @include('partials.schedule-actions', ['schedule' => $schedule, 'compact' => true, 'canComplete' => ! $isPast && ! $schedule->is_completed])
                </article>
            @empty
                <div class="sp-empty">
                    Belum ada sesi olahraga yang disetujui. <a href="{{ route('approvals.index') }}">Tinjau draf</a>
                </div>
            @endforelse
            @if ($sportSchedules->isNotEmpty())
                <div class="sp-empty mt-2" data-schedule-filter-empty hidden>Tidak ada jadwal aktif pada hari terpilih.</div>
            @endif
            <p class="sp-subtle mt-3 mb-0">Kalender yang sudah diimpor sebelumnya tidak otomatis diperbarui saat sesi selesai.</p>
        </section>

        <section class="sp-card p-4 mb-4" aria-labelledby="sport-history-heading">
            <div class="mb-3 pb-3 border-bottom" style="border-color: var(--sp-divider) !important;">
                <h2 class="sp-section-title" id="sport-history-heading">Log Olahraga &amp; Kondisi</h2>
            </div>
            <div style="max-height: 360px; overflow-y: auto; scrollbar-width: thin; padding-right: 4px;">
                @forelse ($sportHistory as $schedule)
                    @php $sportHistoryTimeRange = $schedule->formattedTimeRange(); @endphp
                    <article class="sp-row-card mb-2">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                            <div class="min-w-0">
                                <div class="fw-semibold small" style="color: var(--sp-ink);">{{ $schedule->title }}</div>
                                <div class="sp-subtle sp-mono mt-1">
                                    {{ $weekdays[$schedule->day_of_week] ?? $schedule->day_of_week }}@if ($sportHistoryTimeRange) · {{ $sportHistoryTimeRange }}@endif
                                    · {{ $schedule->missed_at ? 'Terlewat' : 'Selesai' }}: {{ ($schedule->missed_at ?? $schedule->completed_at)?->format('d/m/Y H:i') ?? 'Tanggal tidak tersedia' }}
                                </div>
                            </div>
                            <span class="sp-pill {{ $schedule->missed_at ? 'sp-pill-warn' : 'sp-pill-done' }}">{{ $schedule->missed_at ? 'Terlewat' : 'Selesai' }}</span>
                        </div>
                        @if ($schedule->focus_area || $schedule->location || $schedule->health_note)
                            <div class="sp-history-meta">
                                @if ($schedule->focus_area) <span><strong>Fokus:</strong> {{ $schedule->focus_area }}</span> @endif
                                @if ($schedule->location) <span><strong>Lokasi:</strong> {{ $schedule->location }}</span> @endif
                                @if ($schedule->health_note) <span class="text-break w-100"><strong>Catatan kondisi:</strong> {{ $schedule->health_note }}</span> @endif
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="sp-empty">Belum ada riwayat olahraga.</div>
                @endforelse
            </div>
            {{ $sportHistory->links('pagination::bootstrap-5') }}
        </section>

        <section class="sp-card p-4" aria-labelledby="assessment-history-heading">
            <div class="mb-3 pb-3 border-bottom" style="border-color: var(--sp-divider) !important;">
                <h2 class="sp-section-title mb-1" id="assessment-history-heading">Riwayat Penilaian Kesehatan</h2>
                <p class="sp-subtle mb-0">Menampilkan hingga 10 penilaian terbaru; bukan diagnosis medis.</p>
            </div>
            <div style="max-height: 320px; overflow-y: auto; scrollbar-width: thin; padding-right: 4px;">
                @forelse ($assessmentHistory as $entry)
                    <div class="sc-row-card sp-row-card mb-2 d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                        <strong class="sp-mono" style="color: var(--sp-ink);">{{ $entry->created_at?->format('d/m/Y H:i') }}</strong>
                        <div class="d-flex flex-wrap gap-2 sp-mono" style="color: var(--sp-secondary);">
                            <span>Digital Fatigue <strong style="color: var(--sp-ink);">{{ $entry->fatigue_score }}/100</strong></span>
                            <span>· Tidur {{ $entry->sleep_hours }}j</span>
                            <span>· Layar {{ $entry->screen_hours }}j</span>
                        </div>
                    </div>
                @empty
                    <div class="sp-empty">Belum ada penilaian kesehatan.</div>
                @endforelse
            </div>
        </section>
    </div>

    <div class="modal fade" id="manualSportScheduleModal" tabindex="-1" aria-labelledby="manualSportScheduleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow" style="border: 1px solid var(--sp-border); border-radius: 16px;">
                <form method="post" action="{{ route('schedules.manual.store') }}">
                    @csrf
                    <input type="hidden" name="activity_type" value="gym">
                    <div class="modal-header border-bottom pb-3" style="border-color: var(--sp-divider) !important;">
                        <h3 class="h5 fw-bold mb-0" style="color: var(--sp-ink); letter-spacing: -0.02em;" id="manualSportScheduleModalLabel">Tambah Jadwal Olahraga</h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body pt-3">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold" for="manualSportTitle">Nama Sesi</label>
                                <input class="form-control" id="manualSportTitle" name="title" type="text" maxlength="120" placeholder="Contoh: Jogging Pagi atau Upper Body" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold" for="manualSportDay">Hari</label>
                                <select class="form-select" id="manualSportDay" name="day_of_week" required>
                                    @php $sportDefaultDay = now(config('app.timezone'))->format('l'); @endphp
                                    @foreach ($weekdays as $dayKey => $dayLabel)
                                        <option value="{{ $dayKey }}" @selected($dayKey === $sportDefaultDay)>{{ $dayLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold" for="manualSportStart">Jam Mulai</label>
                                <input class="form-control sp-mono" id="manualSportStart" name="start_time" type="time" value="17:00" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold" for="manualSportEnd">Jam Selesai</label>
                                <input class="form-control sp-mono" id="manualSportEnd" name="end_time" type="time" value="17:45">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold" for="manualSportFocus">Fokus <span style="color: var(--sp-muted); font-weight: 400;">(opsional)</span></label>
                                <input class="form-control" id="manualSportFocus" name="focus_area" type="text" maxlength="255" placeholder="Contoh: Kardio & Peregangan">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label small fw-semibold" for="manualSportLocation">Lokasi <span style="color: var(--sp-muted); font-weight: 400;">(opsional)</span></label>
                                <input class="form-control" id="manualSportLocation" name="location" type="text" maxlength="255" placeholder="Contoh: Taman Kota / Gym">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn-sp-outline" style="height: 38px;" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn-sp-primary" style="height: 38px;">Simpan Olahraga</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
