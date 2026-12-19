@extends('layouts.app')

@section('title', 'Jadwal Olahraga')

@section('content')
    @php
        $weekdays = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
    @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <div class="section-eyebrow">Aktivitas &amp; pemulihan</div>
            <h1 class="h2 fw-bold mb-1">Jadwal Olahraga</h1>
            <p class="text-secondary mb-0">Sesi yang melewati waktu mulai dipindahkan ke riwayat sebagai terlewat.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-primary" type="button" data-vita-prompt="Pertimbangkan kelelahan digital, jam makan, blok kerja, dan jadwal aktif saya. Gunakan draft_gym_schedule untuk membuat draf jadwal olahraga yang menunggu persetujuan saya.">
                <i class="bi bi-stars me-2"></i>Minta Draf Jadwal Olahraga ke VITA
            </button>
            <a class="btn btn-outline-primary" href="{{ route('schedules.sport.calendar') }}"><i class="bi bi-download me-2"></i>Unduh Kalender (.ics)</a>
        </div>
    </div>

    <section class="vita-card p-3 p-lg-4 mb-4">
        <div class="section-eyebrow">Indikator pemulihan</div>
        <h2 class="h5 fw-bold mt-1">Ringkasan Kesiapan Fisik</h2>
        <div class="h4 fw-bold text-primary">{{ $completedThisWeek }} sesi selesai minggu ini</div>
        <p class="small text-secondary mb-1">Digital Fatigue terbaru: {{ $assessment ? $assessment->fatigue_score.'/100' : 'belum ada analisis' }}.</p>
        <p class="small text-secondary mb-0">Indikator kebiasaan ini bukan diagnosis medis atau ukuran langsung pemulihan fisik.</p>
    </section>

    <section class="vita-card p-3 p-lg-4 mb-4" data-vita-auto-archive data-server-now="{{ now(config('app.timezone'))->toIso8601String() }}" data-schedule-day-container>
        <div class="section-eyebrow">Disetujui</div>
        <h2 class="h5 fw-bold mt-1 mb-3">Jadwal Olahraga Aktif</h2>
        @include('partials.schedule-day-filter', ['schedules' => $sportSchedules])
        @forelse ($sportSchedules as $schedule)
            @php
                $currentOccurrence = $schedule->currentOccurrence();
                $isRecurring = $schedule->scheduled_at === null;
                $isPast = $currentOccurrence->lessThan(now(config('app.timezone')));
            @endphp
            <article class="border rounded-3 p-3 mb-2 d-flex flex-wrap align-items-center gap-3 {{ $schedule->day_of_week !== now(config('app.timezone'))->format('l') ? 'd-none' : '' }}" data-archive-at="{{ $schedule->plannedOccurrence()->toIso8601String() }}" data-schedule-card data-day="{{ $schedule->day_of_week }}">
                <span class="kpi-icon"><i class="bi bi-heart-pulse"></i></span>
                <div class="flex-grow-1">
                    <div class="fw-semibold">{{ $schedule->title }}</div>
                    @php $sportTimeRange = $schedule->formattedTimeRange(); @endphp
                    <div class="small text-secondary">{{ $currentOccurrence->locale('id')->isoFormat('dddd, D MMM YYYY') }}@if ($sportTimeRange) · {{ $sportTimeRange }}@endif</div>
                    @if ($isRecurring)
                        <div class="text-muted small mt-1"><i class="bi bi-calendar-event me-1"></i>Jadwal berikutnya: {{ $schedule->nextOccurrence()->locale('id')->isoFormat('dddd, D MMM YYYY') }}</div>
                    @endif
                    <div class="d-flex flex-wrap gap-2 mt-2 small">
                        <div class="bg-light rounded-3 px-3 py-2 text-break"><i class="bi bi-bullseye text-primary me-2" aria-hidden="true"></i><span class="fw-semibold">Fokus Latihan:</span> {{ $schedule->focus_area ?? 'Belum ditentukan' }}</div>
                        <div class="bg-light rounded-3 px-3 py-2 text-break"><i class="bi bi-geo-alt-fill text-primary me-2" aria-hidden="true"></i><span class="fw-semibold">Lokasi:</span> {{ $schedule->location ?? 'Belum ditentukan' }}</div>
                    </div>
                </div>
                <span class="badge rounded-pill {{ $schedule->is_completed ? 'text-bg-success' : ($isPast ? 'text-bg-warning' : 'text-bg-light text-secondary') }}">
                    {{ $schedule->is_completed ? 'Selesai dilakukan ✓' : ($isPast ? 'Sudah terlewat' : 'Terjadwal') }}
                </span>
                <span class="badge rounded-pill text-bg-light text-secondary">{{ $isRecurring ? 'Rutin Mingguan' : 'Sekali' }}</span>
                @include('partials.schedule-actions', ['schedule' => $schedule, 'compact' => true, 'canComplete' => ! $isPast && ! $schedule->is_completed])
            </article>
        @empty
            <p class="small text-secondary mb-0">Belum ada sesi olahraga yang disetujui. <a href="{{ route('approvals.index') }}">Tinjau draf</a>.</p>
        @endforelse
        @if ($sportSchedules->isNotEmpty())
            <p class="small text-secondary text-center py-3 mb-0" data-schedule-filter-empty hidden>Tidak ada jadwal aktif pada hari terpilih.</p>
        @endif
        <p class="small text-secondary mt-3 mb-0">Kalender yang sudah diimpor sebelumnya tidak otomatis diperbarui saat sesi selesai.</p>
    </section>
    <section class="vita-card p-3 p-lg-4 mb-4" aria-labelledby="sport-history-heading">
        <div class="section-eyebrow">Riwayat</div>
        <h2 class="h5 fw-bold mt-1 mb-3" id="sport-history-heading">Log Olahraga &amp; Kondisi</h2>
        <div style="max-height: 360px; overflow-y: auto; scrollbar-width: thin; padding-right: 4px;">
        @forelse ($sportHistory as $schedule)
            <article class="border rounded-3 p-3 mb-2">
                <div class="fw-semibold">{{ $schedule->title }}</div>
                @php $sportHistoryTimeRange = $schedule->formattedTimeRange(); @endphp
                <div class="small text-secondary">{{ $weekdays[$schedule->day_of_week] ?? $schedule->day_of_week }}@if ($sportHistoryTimeRange) · {{ $sportHistoryTimeRange }}@endif</div>
                <span class="badge rounded-pill {{ $schedule->missed_at ? 'text-bg-warning' : 'text-bg-success' }}">{{ $schedule->missed_at ? 'Terlewat' : 'Selesai' }}</span>
                <div class="small text-secondary">{{ $schedule->missed_at ? 'Terlewat' : 'Selesai' }}: {{ ($schedule->missed_at ?? $schedule->completed_at)?->format('d/m/Y H:i') ?? 'Tanggal tidak tersedia' }}</div>
                @if ($schedule->focus_area) <div class="small mt-1"><strong>Fokus:</strong> {{ $schedule->focus_area }}</div> @endif
                @if ($schedule->location) <div class="small"><strong>Lokasi:</strong> {{ $schedule->location }}</div> @endif
                @if ($schedule->health_note) <div class="small text-break mt-2"><strong>Catatan kondisi:</strong> {{ $schedule->health_note }}</div> @endif
            </article>
        @empty
            <p class="small text-secondary mb-0">Belum ada riwayat olahraga.</p>
        @endforelse
        </div>
        {{ $sportHistory->links('pagination::bootstrap-5') }}
    </section>
    <section class="vita-card p-3 p-lg-4" aria-labelledby="assessment-history-heading">
        <h2 class="h5 fw-bold mb-3" id="assessment-history-heading">Riwayat Penilaian Kesehatan</h2>
        <p class="small text-secondary">Menampilkan hingga 10 penilaian terbaru; bukan diagnosis medis.</p>
        <div style="max-height: 320px; overflow-y: auto; scrollbar-width: thin; padding-right: 4px;">
        @forelse ($assessmentHistory as $entry)
            <div class="border rounded-3 p-3 mb-2 small">
                <strong>{{ $entry->created_at?->format('d/m/Y H:i') }}</strong>
                · Digital Fatigue {{ $entry->fatigue_score }}/100
                · Tidur {{ $entry->sleep_hours }} jam · Waktu layar {{ $entry->screen_hours }} jam
            </div>
        @empty
            <p class="small text-secondary mb-0">Belum ada penilaian kesehatan.</p>
        @endforelse
        </div>
    </section>
@endsection
