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
            <p class="text-secondary mb-0">Sesi olahraga yang telah kamu setujui, berulang setiap minggu.</p>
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
        <div class="h4 fw-bold text-primary">{{ $sportSchedules->filter(fn ($schedule) => $schedule->completedThisWeek())->count() }}/{{ $sportSchedules->count() }} sesi selesai</div>
        <p class="small text-secondary mb-1">Digital Fatigue terbaru: {{ $assessment ? $assessment->fatigue_score.'/100' : 'belum ada analisis' }}.</p>
        <p class="small text-secondary mb-0">Indikator kebiasaan ini bukan diagnosis medis atau ukuran langsung pemulihan fisik.</p>
    </section>

    <section class="vita-card p-3 p-lg-4">
        <div class="section-eyebrow">Disetujui</div>
        <h2 class="h5 fw-bold mt-1 mb-3">Jadwal Olahraga Aktif</h2>
        @forelse ($sportSchedules as $schedule)
            <article class="border rounded-3 p-3 mb-2 d-flex flex-wrap align-items-center gap-3">
                <span class="kpi-icon"><i class="bi bi-heart-pulse"></i></span>
                <div class="flex-grow-1">
                    <div class="fw-semibold">{{ $schedule->title }}</div>
                    <div class="small text-secondary">{{ $weekdays[$schedule->day_of_week] ?? $schedule->day_of_week }} · {{ substr($schedule->start_time, 0, 5) }} · {{ $schedule->duration_minutes }} menit</div>
                    <div class="d-flex flex-wrap gap-2 mt-2 small">
                        <div class="bg-light rounded-3 px-3 py-2 text-break"><i class="bi bi-bullseye text-primary me-2" aria-hidden="true"></i><span class="fw-semibold">Fokus Latihan:</span> {{ $schedule->focus_area ?? 'Belum ditentukan' }}</div>
                        <div class="bg-light rounded-3 px-3 py-2 text-break"><i class="bi bi-geo-alt-fill text-primary me-2" aria-hidden="true"></i><span class="fw-semibold">Lokasi:</span> {{ $schedule->location ?? 'Belum ditentukan' }}</div>
                    </div>
                </div>
                @if ($schedule->completedThisWeek())
                    <span class="badge text-bg-success">Selesai minggu ini</span>
                @else
                    <form method="post" action="{{ route('schedules.complete', $schedule) }}">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-outline-primary btn-sm" type="submit">Tandai selesai</button>
                    </form>
                @endif
            </article>
        @empty
            <p class="small text-secondary mb-0">Belum ada sesi olahraga yang disetujui. <a href="{{ route('approvals.index') }}">Tinjau draf</a>.</p>
        @endforelse
    </section>
@endsection
