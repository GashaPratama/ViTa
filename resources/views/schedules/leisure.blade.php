@extends('layouts.app')

@section('title', 'Jadwal Santai')

@section('content')
    @php
        $weekdays = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
    @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <div class="section-eyebrow">Me-time &amp; keseimbangan</div>
            <h1 class="h2 fw-bold mb-1">Jadwal Santai</h1>
            <p class="text-secondary mb-0">Agenda ngopi, istirahat, dan hobi yang disetujui; sesi yang melewati waktu mulai dipindahkan ke riwayat sebagai terlewat.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-primary" type="button" data-vita-prompt="Bantu buatkan draf jadwal santai atau me-time hari ini yang tidak bentrok dengan blok kerja, olahraga, dan jam makan saya.">
                <i class="bi bi-cup-hot me-2"></i>Minta Draf Jadwal Santai ke VITA
            </button>
        </div>
    </div>

    <section class="vita-card p-3 p-lg-4 mb-4">
        <div class="section-eyebrow">Ringkasan waktu santai</div>
        <h2 class="h5 fw-bold mt-1">Keseimbangan Aktivitas Santai</h2>
        <div class="d-flex flex-wrap gap-4 mt-2">
            <div>
                <div class="h4 fw-bold text-primary mb-0">{{ $completedThisWeek }} sesi selesai minggu ini</div>
                <p class="small text-secondary mb-0">Total jadwal santai yang sudah diselesaikan.</p>
            </div>
            <div>
                <div class="h4 fw-bold mb-0">{{ intdiv($weeklyLeisureMinutes, 60) }} jam {{ $weeklyLeisureMinutes % 60 }} menit</div>
                <p class="small text-secondary mb-0">Total durasi jadwal santai aktif yang terjadwal.</p>
            </div>
        </div>
    </section>

    <section class="vita-card p-3 p-lg-4 mb-4" data-vita-auto-archive data-server-now="{{ now(config('app.timezone'))->toIso8601String() }}" data-schedule-day-container>
        <div class="section-eyebrow">Disetujui</div>
        <h2 class="h5 fw-bold mt-1 mb-3">Jadwal Santai Aktif</h2>
        @include('partials.schedule-day-filter', ['schedules' => $leisureSchedules])
        @forelse ($leisureSchedules as $schedule)
            @php
                $currentOccurrence = $schedule->currentOccurrence();
                $isRecurring = $schedule->scheduled_at === null;
                $isPast = $currentOccurrence->lessThan(now(config('app.timezone')));
            @endphp
            <article class="border rounded-3 p-3 mb-2 d-flex flex-wrap align-items-center gap-3 {{ $schedule->day_of_week !== now(config('app.timezone'))->format('l') ? 'd-none' : '' }}" data-archive-at="{{ $schedule->plannedOccurrence()->toIso8601String() }}" data-schedule-card data-day="{{ $schedule->day_of_week }}">
                <span class="kpi-icon"><i class="bi bi-cup-hot"></i></span>
                <div class="flex-grow-1">
                    <div class="fw-semibold">{{ $schedule->title }}</div>
                    <div class="small text-secondary">{{ $currentOccurrence->locale('id')->isoFormat('dddd, D MMM YYYY') }} · {{ $currentOccurrence->format('H:i') }} · {{ $schedule->duration_minutes }} menit</div>
                    @if ($isRecurring)
                        <div class="text-muted small mt-1"><i class="bi bi-calendar-event me-1"></i>Jadwal berikutnya: {{ $schedule->nextOccurrence()->locale('id')->isoFormat('dddd, D MMM YYYY') }}</div>
                    @endif
                    @if ($schedule->location)
                        <div class="d-flex flex-wrap gap-2 mt-2 small">
                            <div class="bg-light rounded-3 px-3 py-2 text-break"><i class="bi bi-geo-alt-fill text-primary me-2" aria-hidden="true"></i><span class="fw-semibold">Lokasi:</span> {{ $schedule->location }}</div>
                        </div>
                    @endif
                </div>
                <span class="badge rounded-pill {{ $schedule->is_completed ? 'text-bg-success' : ($isPast ? 'text-bg-warning' : 'text-bg-light text-secondary') }}">
                    {{ $schedule->is_completed ? 'Selesai dilakukan ✓' : ($isPast ? 'Sudah terlewat' : 'Terjadwal') }}
                </span>
                <span class="badge rounded-pill text-bg-light text-secondary">{{ $isRecurring ? 'Rutin Mingguan' : 'Sekali' }}</span>
                @include('partials.schedule-actions', ['schedule' => $schedule, 'compact' => true, 'canComplete' => ! $isPast && ! $schedule->is_completed])
            </article>
        @empty
            <p class="small text-secondary mb-0">Belum ada jadwal santai yang disetujui. <a href="{{ route('approvals.index', ['category' => 'leisure']) }}">Tinjau draf</a>.</p>
        @endforelse
        @if ($leisureSchedules->isNotEmpty())
            <p class="small text-secondary text-center py-3 mb-0" data-schedule-filter-empty hidden>Tidak ada jadwal aktif pada hari terpilih.</p>
        @endif
    </section>

    <section class="vita-card p-3 p-lg-4" aria-labelledby="leisure-history-heading">
        <div class="section-eyebrow">Riwayat</div>
        <h2 class="h5 fw-bold mt-1 mb-3" id="leisure-history-heading">Log Jadwal Santai</h2>
        @forelse ($leisureHistory as $schedule)
            <article class="border rounded-3 p-3 mb-2">
                <div class="fw-semibold">{{ $schedule->title }}</div>
                <div class="small text-secondary">{{ $weekdays[$schedule->day_of_week] ?? $schedule->day_of_week }} · {{ substr($schedule->start_time, 0, 5) }} · {{ $schedule->duration_minutes }} menit</div>
                <span class="badge rounded-pill {{ $schedule->missed_at ? 'text-bg-warning' : 'text-bg-success' }}">{{ $schedule->missed_at ? 'Terlewat' : 'Selesai' }}</span>
                <div class="small text-secondary">{{ $schedule->missed_at ? 'Terlewat' : 'Selesai' }}: {{ ($schedule->missed_at ?? $schedule->completed_at)?->format('d/m/Y H:i') ?? 'Tanggal tidak tersedia' }}</div>
                @if ($schedule->location) <div class="small mt-1"><strong>Lokasi:</strong> {{ $schedule->location }}</div> @endif
            </article>
        @empty
            <p class="small text-secondary mb-0">Belum ada riwayat jadwal santai.</p>
        @endforelse
        {{ $leisureHistory->links('pagination::bootstrap-5') }}
    </section>
@endsection
