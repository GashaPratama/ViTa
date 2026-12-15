@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $bmiLabels = [
            'underweight' => 'Berat kurang',
            'normal' => 'Ideal',
            'overweight' => 'Berlebih',
            'obesity' => 'Obesitas',
        ];
        $mealPatternLabels = [
            'regular' => 'Teratur',
            'irregular' => 'Perlu diperbaiki',
        ];
        $mealLabels = [
            'breakfast' => 'Sarapan',
            'lunch' => 'Makan siang',
            'dinner' => 'Makan malam',
        ];
        $weekdayLabels = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];
        $budgetRemaining = max(0, $dailyFoodBudget - $mealTotalCost);
    @endphp

    @if (!$setupComplete || $needsPersonalization)
        <section class="vita-card overflow-hidden mb-4">
            <div class="p-4 p-lg-5">
                <div class="section-eyebrow mb-2">Mulai dari sini</div>
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <h1 class="h3 fw-bold mb-2">Checklist Persiapan &amp; Personalisasi VITA</h1>
                        <p class="text-secondary mb-0">{{ $needsPersonalization && $hasAssessment ? 'Profilmu telah diperbarui. Jalankan personalisasi ulang agar rekomendasi sesuai dengan data terbaru.' : 'Lengkapi tiga langkah agar VITA dapat menyiapkan rekomendasi yang sesuai dengan rutinitasmu.' }}</p>
                    </div>
                    <span class="badge rounded-pill soft-crimson fs-6">{{ $setupProgress }}% selesai</span>
                </div>

                <div class="progress mt-4 mb-4" role="progressbar" aria-label="Progres persiapan VITA" aria-valuenow="{{ $setupProgress }}" aria-valuemin="0" aria-valuemax="100" style="height: .65rem">
                    <div class="progress-bar bg-vita-red" style="width: {{ $setupProgress }}%"></div>
                </div>

                <div class="d-grid gap-3">
                    <div class="d-flex flex-column flex-md-row align-items-md-center gap-3 border rounded-4 p-3">
                        <span class="kpi-icon flex-shrink-0">
                            <i class="bi {{ $hasProfile ? 'bi-check-lg text-success' : 'bi-1-circle' }}"></i>
                        </span>
                        <div class="flex-grow-1">
                            <h2 class="h6 fw-bold mb-1">1. Lengkapi profil &amp; kebiasaan</h2>
                            <p class="small text-secondary mb-0">Isi biometrik, jam tidur, screen time, jadwal makan, dan budget harian.</p>
                        </div>
                        <a class="btn {{ $hasProfile ? 'btn-outline-secondary' : 'btn-outline-primary' }} flex-shrink-0" href="{{ route('profile.edit') }}">
                            {{ $hasProfile ? 'Perbarui profil' : 'Lengkapi profil' }}
                        </a>
                    </div>

                    <div class="d-flex flex-column flex-md-row flex-wrap align-items-md-center gap-3 border rounded-4 p-3">
                        <span class="kpi-icon flex-shrink-0">
                            <i class="bi {{ $hasAssessment && !$needsPersonalization ? 'bi-check-lg text-success' : 'bi-2-circle' }}"></i>
                        </span>
                        <div class="flex-grow-1">
                            <h2 class="h6 fw-bold mb-1">2. Jalankan personalisasi AI VITA{{ $needsPersonalization && $hasAssessment ? ' ulang' : '' }}</h2>
                            <p class="small text-secondary mb-0">VITA menganalisis kesehatan, menyusun menu hemat, dan membuat draf jadwal gym untuk ditinjau.</p>
                        </div>
                        @if ($hasAssessment && !$needsPersonalization)
                            <span class="badge text-bg-success rounded-pill flex-shrink-0">Selesai</span>
                        @elseif ($hasProfile)
                            <form method="post" action="{{ route('agent.personalize') }}" id="vita-personalize-form">
                                @csrf
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-stars me-2"></i>Jalankan Personalisasi AI VITA{{ $needsPersonalization && $hasAssessment ? ' Ulang' : '' }}
                                </button>
                            </form>
                            <div id="vita-personalize-status" class="w-100 small" role="status" aria-live="polite"></div>
                        @else
                            <a class="btn btn-outline-secondary flex-shrink-0" href="{{ route('profile.edit') }}">Lengkapi profil dahulu</a>
                        @endif
                    </div>

                    <div class="d-flex flex-column flex-md-row align-items-md-center gap-3 border rounded-4 p-3">
                        <span class="kpi-icon flex-shrink-0">
                            <i class="bi {{ $hasApprovedSchedule ? 'bi-check-lg text-success' : 'bi-3-circle' }}"></i>
                        </span>
                        <div class="flex-grow-1">
                            <h2 class="h6 fw-bold mb-1">3. Setujui jadwal latihan</h2>
                            <p class="small text-secondary mb-0">Tinjau dan setujui minimal satu draf agar jadwal masuk ke agenda aktifmu.</p>
                        </div>
                        @if ($hasApprovedSchedule)
                            <span class="badge text-bg-success rounded-pill flex-shrink-0">Selesai</span>
                        @elseif ($hasAssessment)
                            <a class="btn btn-outline-primary flex-shrink-0" href="{{ route('approvals.index') }}">Buka Pusat Persetujuan</a>
                        @else
                            <span class="btn btn-light text-secondary flex-shrink-0" aria-disabled="true">Menunggu personalisasi</span>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endif
    @if ($setupComplete)
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <div class="section-eyebrow mb-2">Ringkasan harian · {{ $weekdayLabels[$today] ?? $today }}</div>
            <h1 class="h2 fw-bold mb-1">Halo, {{ auth()->user()->name }}</h1>
            <p class="text-secondary mb-0">Kolaborasi kecil hari ini, kebiasaan sehat untuk jangka panjang.</p>
        </div>
    </div>

    <section class="row g-3 mb-4" aria-label="KPI kesehatan dan produktivitas">
        <div class="col-sm-6 col-xl-3">
            <article class="vita-card p-3 p-lg-4 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="small text-secondary fw-semibold">BMI &amp; Status Berat Ideal</div><div class="kpi-value mt-3">{{ $assessment?->bmi_value ?? '—' }}</div></div>
                    <span class="kpi-icon"><i class="bi bi-person-arms-up"></i></span>
                </div>
                <span class="badge rounded-pill {{ $assessment?->bmi_status === 'normal' ? 'text-bg-success' : 'soft-crimson' }} mt-2">
                    {{ $assessment ? ($bmiLabels[$assessment->bmi_status] ?? $assessment->bmi_status) : 'Belum dinilai' }}
                </span>
            </article>
        </div>
        <div class="col-sm-6 col-xl-3">
            <article class="vita-card p-3 p-lg-4 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="small text-secondary fw-semibold">Digital Fatigue Score</div><div class="kpi-value mt-3">{{ $assessment?->fatigue_score ?? '—' }}<small class="fs-6 text-secondary">/100</small></div></div>
                    <span class="kpi-icon"><i class="bi bi-battery-half"></i></span>
                </div>
                <div class="progress mt-3" role="progressbar" aria-label="Digital fatigue" aria-valuenow="{{ $assessment?->fatigue_score ?? 0 }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-vita-red" style="width: {{ min(100, $assessment?->fatigue_score ?? 0) }}%"></div>
                </div>
                <div class="small text-secondary mt-2">{{ $assessment?->screen_hours ?? '—' }} jam screen time · {{ $assessment?->sleep_hours ?? '—' }} jam tidur</div>
            </article>
        </div>
        <div class="col-sm-6 col-xl-3">
            <article class="vita-card p-3 p-lg-4 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="small text-secondary fw-semibold">Status Pola Makan</div><div class="h4 fw-bold mt-3 mb-0">{{ $assessment ? ($mealPatternLabels[$assessment->meal_pattern_status] ?? $assessment->meal_pattern_status) : 'Belum dinilai' }}</div></div>
                    <span class="kpi-icon"><i class="bi bi-egg-fried"></i></span>
                </div>
                <div class="small text-secondary mt-3">Rekomendasi {{ $assessment?->recommended_calories ?? '—' }} kkal / hari</div>
            </article>
        </div>
        <div class="col-sm-6 col-xl-3">
            <article class="vita-card p-3 p-lg-4 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div><div class="small text-secondary fw-semibold">Efisiensi Budget Makan</div><div class="kpi-value mt-3">{{ $budgetEfficiency }}<small class="fs-6 text-secondary">%</small></div></div>
                    <span class="kpi-icon"><i class="bi bi-wallet2"></i></span>
                </div>
                <div class="small text-secondary mt-2">Rp{{ number_format($mealTotalCost, 0, ',', '.') }} dari Rp{{ number_format($dailyFoodBudget, 0, ',', '.') }}</div>
                <div class="small fw-semibold text-success mt-1">Sisa Rp{{ number_format($budgetRemaining, 0, ',', '.') }}</div>
            </article>
        </div>
    </section>

    @if ($assessment?->ai_summary)
        <div class="alert alert-danger-subtle border-0 d-flex gap-3 align-items-start mb-4">
            <i class="bi bi-lightbulb-fill text-danger fs-5"></i>
            <div><strong>Insight VITA</strong><div class="small mt-1">{{ $assessment->ai_summary }}</div></div>
        </div>
    @endif

    <section class="row g-4">
        <div class="col-xl-7">
            <article class="vita-card p-3 p-lg-4 h-100">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div><div class="section-eyebrow">Agenda</div><h2 class="h5 fw-bold mt-1 mb-0">Aktif hari ini</h2></div>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('calendar.download') }}"><i class="bi bi-calendar-plus me-1"></i>Export .ics</a>
                </div>
                @forelse ($activeSchedules as $schedule)
                    <div class="d-flex align-items-center gap-3 border rounded-3 p-3 mb-2">
                        <div class="kpi-icon flex-shrink-0"><i class="bi {{ $schedule->category === 'gym' ? 'bi-heart-pulse' : 'bi-alarm' }}"></i></div>
                        <div class="flex-grow-1">
                            <div class="fw-bold">{{ $schedule->title }}</div>
                            <div class="small text-secondary">{{ substr($schedule->start_time, 0, 5) }} · {{ $schedule->duration_minutes }} menit · {{ ucfirst(str_replace('_', ' ', $schedule->category)) }}</div>
                        </div>
                        <span class="badge {{ (in_array($schedule->category, ['gym', 'deep_work'], true) ? $schedule->completedThisWeek() : $schedule->is_completed) ? 'text-bg-success' : 'text-bg-light text-dark' }}">{{ (in_array($schedule->category, ['gym', 'deep_work'], true) ? $schedule->completedThisWeek() : $schedule->is_completed) ? 'Selesai' : 'Terjadwal' }}</span>
                    </div>
                @empty
                    <div class="text-center py-5">
                        <i class="bi bi-calendar2-check display-5 text-secondary opacity-50"></i>
                        <p class="text-secondary mt-3 mb-0">Belum ada agenda aktif untuk hari ini.</p>
                        <a class="btn btn-sm btn-outline-primary mt-3" href="{{ route('approvals.index') }}">Tinjau rekomendasi</a>
                    </div>
                @endforelse
            </article>
        </div>
        <div class="col-xl-5">
            <article class="vita-card p-3 p-lg-4 h-100">
                <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                    <div><div class="section-eyebrow">Nutrisimu</div><h2 class="h5 fw-bold mt-1 mb-0">Rekomendasi menu</h2></div>
                    <span class="kpi-icon"><i class="bi bi-basket2"></i></span>
                </div>
                @forelse ($mealPlans as $meal)
                    <div class="d-flex gap-3 py-3 border-bottom">
                        <div class="text-primary pt-1"><i class="bi {{ $meal->meal_type === 'breakfast' ? 'bi-sunrise' : ($meal->meal_type === 'lunch' ? 'bi-sun' : 'bi-moon-stars') }} fs-5"></i></div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="small fw-bold text-uppercase text-secondary">{{ $mealLabels[$meal->meal_type] ?? $meal->meal_type }}</div>
                            <div class="fw-semibold">{{ $meal->menu_name }}</div>
                            <div class="small text-secondary">{{ $meal->calories }} kkal · {{ $meal->nutrition_notes }}</div>
                        </div>
                        <div class="small fw-bold text-nowrap">Rp{{ number_format($meal->estimated_cost, 0, ',', '.') }}</div>
                    </div>
                @empty
                    <div class="text-center py-4">
                        <p class="text-secondary">Belum ada menu untuk hari ini. Minta VITA membuat rencana sesuai budget.</p>
                        <button class="btn btn-sm btn-outline-primary" type="button" data-vita-prompt="Buat rencana makan hari ini yang sesuai anggaran harian saya.">Susun menu</button>
                    </div>
                @endforelse
                <div class="d-flex justify-content-between fw-bold pt-3">
                    <span>Total · {{ $mealTotalCalories }} kkal</span>
                    <span>Rp{{ number_format($mealTotalCost, 0, ',', '.') }}</span>
                </div>
                <div class="small text-secondary text-end">Budget harian Rp{{ number_format($dailyFoodBudget, 0, ',', '.') }}</div>
            </article>
        </div>
    </section>

    <section class="vita-card p-3 p-lg-4 mt-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <span class="kpi-icon"><i class="bi bi-person-check-fill"></i></span>
                <div><h2 class="h6 fw-bold mb-1">Human-in-the-loop Approval Center</h2><p class="small text-secondary mb-0">{{ $pendingGymCount }} draf aktivitas menunggu keputusanmu.</p></div>
            </div>
            <a class="btn btn-primary" href="{{ route('approvals.index') }}">Buka approval center <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
    </section>
    @endif

    <section class="vita-card p-3 p-lg-4 mt-4" aria-label="Nilai produktivitas terjaga">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <div class="section-eyebrow">Ekonomi digital</div>
                <h2 class="h5 fw-bold mt-1 mb-2">Nilai Produktivitas Terjaga</h2>
                <div class="h3 fw-bold text-primary mb-1">Rp{{ number_format($totalEconomicValue, 0, ',', '.') }}</div>
                <div class="small text-secondary">Estimasi nilai {{ number_format($totalWorkHours, 1, ',', '.') }} jam tugas belum selesai, termasuk tugas terjadwal.</div>
            </div>
            <span class="kpi-icon"><i class="bi bi-graph-up-arrow"></i></span>
        </div>
        <div class="small mt-3">
            <i class="bi bi-calendar-check text-primary me-1"></i>
            Blok kerja fokus disetujui hari ini: <strong>{{ intdiv($approvedFocusMinutes, 60) }} jam {{ $approvedFocusMinutes % 60 }} menit</strong>.
            <span class="text-secondary">Ini bukan batas aman atau penilaian risiko burnout.</span>
        </div>
    </section>

    <div class="mt-3"><a class="btn btn-outline-primary" href="{{ route('schedules.work') }}">Kelola tugas &amp; jadwal pekerjaan</a></div>
@endsection

