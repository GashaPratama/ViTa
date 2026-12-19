@extends('layouts.app')

@section('title', 'Aktivitas Harian')

@section('content')
    @php
        $weekdays = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
        $weeklyLeisureMinutes = $weeklyLeisureMinutes ?? 0;
        $resolveActivityMeta = static function ($schedule): array {
            $text = mb_strtolower(trim(($schedule->focus_area ?? '').' '.$schedule->title));
            if ($schedule->category === 'leisure') {
                if (str_contains($text, 'pribadi') || str_contains($text, 'keluarga') || str_contains($text, 'belanja') || str_contains($text, 'urusan') || str_contains($text, 'ibadah')) {
                    return [
                        'key' => 'personal',
                        'label' => 'Pribadi / Lainnya',
                        'icon' => 'bi-person-heart',
                        'badgeStyle' => 'background-color: #E0F2FE; color: #0369A1;',
                    ];
                }

                return [
                    'key' => 'leisure',
                    'label' => 'Istirahat / Santai',
                    'icon' => 'bi-cup-hot',
                    'badgeStyle' => 'background-color: #F3E8FF; color: #6B21A8;',
                ];
            }

            if (str_contains($text, 'kuliah') || str_contains($text, 'belajar') || str_contains($text, 'skripsi') || str_contains($text, 'kampus') || str_contains($text, 'matkul') || str_contains($text, 'sistem informasi') || str_contains($text, 'ujian') || str_contains($text, 'riset')) {
                return [
                    'key' => 'study',
                    'label' => 'Kuliah / Belajar',
                    'icon' => 'bi-mortarboard',
                    'badgeStyle' => 'background-color: #E0E7FF; color: #3730A3;',
                ];
            }

            return [
                'key' => 'work',
                'label' => 'Kerja / Fokus',
                'icon' => 'bi-briefcase',
                'badgeStyle' => 'background-color: #DBEAFE; color: #1D4ED8;',
            ];
        };
    @endphp
    <style>
        .vita-cat-hidden { display: none !important; }
    </style>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <div class="section-eyebrow">Manajemen waktu &amp; keseimbangan</div>
            <h1 class="h2 fw-bold mb-1">Aktivitas Harian</h1>
            <p class="text-secondary mb-0">Kelola aktivitas kuliah, pekerjaan, fokus harian, dan waktu santai dalam satu jadwal terpadu.</p>
        </div>
    </div>

    <section class="row g-3 mb-4" aria-label="Metrik produktivitas dan keseimbangan energi">
        <div class="col-md-4"><div class="vita-card p-4 h-100">
            <div class="small text-secondary fw-semibold">Beban Fokus Hari Ini</div>
            <div class="h4 fw-bold mt-2 mb-1">{{ number_format($todayFocusMinutes / 60, 1, ',', '.') }} / 6,0 jam</div>
            <div class="small text-secondary">Aktivitas produktif disetujui hari ini; 6 jam adalah target perencanaan, bukan batas aman.</div>
        </div></div>
        <div class="col-md-4"><div class="vita-card p-4 h-100">
            <div class="small text-secondary fw-semibold">Total Aktivitas Produktif &amp; Santai</div>
            <div class="h4 fw-bold text-primary mt-2 mb-1">{{ intdiv($weeklyFocusMinutes, 60) }} jam {{ $weeklyFocusMinutes % 60 }} menit</div>
            <div class="small text-secondary">Aktivitas produktif aktif · Waktu santai terjadwal: {{ intdiv($weeklyLeisureMinutes, 60) }} jam {{ $weeklyLeisureMinutes % 60 }} menit.</div>
        </div></div>
        <div class="col-md-4"><div class="vita-card p-4 h-100">
            <div class="small text-secondary fw-semibold">Status Perisai Burnout</div>
            <div class="h4 fw-bold mt-2 mb-1">{{ $activeRecoveryCount ? $activeRecoveryCount.' sesi pemulihan aktif' : 'Belum ada sesi pemulihan aktif' }}</div>
            <div class="small text-secondary">Olahraga selesai minggu ini: {{ intdiv($weeklyRecoveryMinutes, 60) }} jam {{ $weeklyRecoveryMinutes % 60 }} menit. Data belum cukup untuk menilai burnout; ini informasi jadwal, bukan penilaian kesehatan.</div>
        </div></div>
    </section>

    @if (session('offer_workload_analysis'))
        <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <strong>Periksa beban dan waktu pemulihan</strong>
                <div class="small text-secondary">Jika dipilih, konteks tugas dan kesehatan akan dikirim ke penyedia AI.</div>
            </div>
            <button class="btn btn-outline-primary btn-sm" type="button" data-vita-prompt="Analisis tugas yang baru saya tambahkan dengan ID {{ session('offer_workload_analysis') }}. Gunakan get_pending_work_tasks dan get_all_user_schedules untuk meninjau prioritas, durasi, tanggal dan jam deadline, beban tugas dan jadwal aktif saya, serta informasi kelelahan digital yang tersedia. Jika beban padat, sarankan pemulihan fisik. Jangan membuat jadwal atau draf apa pun hanya dari permintaan analisis ini; tanyakan terlebih dahulu jika saya ingin menyusun draf.">Minta VITA analisis beban dan pemulihan</button>
        </div>
    @endif

    <section class="vita-card p-3 p-lg-4 mb-4" aria-labelledby="work-tasks-heading">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
            <div>
                <div class="section-eyebrow">Menunggu Penjadwalan</div>
                <div class="d-flex align-items-center gap-2 mt-1 mb-1">
                    <h2 class="h5 fw-bold mb-0" id="work-tasks-heading">Tugas &amp; Aktivitas Pending</h2>
                    <button
                        type="button"
                        class="btn btn-sm btn-light border rounded-circle d-inline-flex align-items-center justify-content-center p-0"
                        style="width: 24px; height: 24px;"
                        data-bs-toggle="collapse"
                        data-bs-target="#pendingWorkInfoBox"
                        aria-expanded="false"
                        aria-controls="pendingWorkInfoBox"
                        aria-label="Informasi tentang status pending"
                        title="Apa itu status pending?"
                    >
                        <i class="bi bi-info text-secondary" style="font-size: 0.95rem;"></i>
                    </button>
                </div>
                <p class="small text-secondary mb-0">Semua pembuatan tugas dan aktivitas harian dikelola melalui VITA Assistant atau ViBOT.</p>
            </div>
            <button class="btn btn-primary" type="button" data-vita-prompt="Analisis tugas pending, prioritas, deadline, durasi, kelelahan digital, jam makan, dan aktivitas harian aktif saya. Gunakan draft_work_schedule atau draft_leisure_schedule untuk menyusun aktivitas harian sebagai draf yang menunggu persetujuan saya.">
                <i class="bi bi-stars me-2"></i>Susun Aktivitas via VITA
            </button>
        </div>
        <div class="collapse mb-3" id="pendingWorkInfoBox">
            <div class="alert alert-light border small mb-0">
                <div class="fw-semibold text-dark mb-1"><i class="bi bi-info-circle text-primary me-1"></i>Apa itu Tugas &amp; Aktivitas Pending?</div>
                <div class="text-secondary">
                    Status <strong>Pending</strong> berarti tugas sudah tercatat di VITA namun belum memiliki slot jam di Aktivitas Harian aktif (termasuk tugas yang jadwal sebelumnya sudah terlewat). Klik <strong>Atur Jadwal</strong> atau perintahkan <strong>VITA Assistant</strong> untuk menjadwalkannya ke Pusat Persetujuan.
                </div>
            </div>
        </div>

        <div class="d-grid gap-2">
            @forelse ($workTasks as $task)
                <div class="border rounded-3 p-3 d-flex flex-wrap align-items-center gap-3">
                    <form method="post" action="{{ route('work-tasks.toggle', $task) }}">
                        @csrf
                        @method('PATCH')
                        <input class="form-check-input m-0" type="checkbox" aria-label="Tandai {{ $task->title }} selesai" @checked($task->status === 'completed') @disabled($task->status === 'scheduled') onchange="this.form.requestSubmit()">
                        <noscript><button class="btn btn-sm btn-outline-secondary" type="submit" @disabled($task->status === 'scheduled')>Ubah status</button></noscript>
                    </form>
                    <div class="flex-grow-1">
                        <div class="fw-semibold {{ $task->status === 'completed' ? 'text-decoration-line-through text-secondary' : '' }}">{{ $task->title }}</div>
                        <div class="small text-secondary">{{ number_format((float) $task->estimated_hours, 1, ',', '.') }} jam @if ($task->deadlineLabel()) · Deadline {{ $task->deadlineLabel() }} @endif</div>
                    </div>
                    <span class="badge rounded-pill {{ $task->priority === 'high' ? 'text-bg-danger' : ($task->priority === 'medium' ? 'text-bg-warning' : 'text-bg-secondary') }}">{{ ['high' => 'Tinggi', 'medium' => 'Sedang', 'low' => 'Rendah'][$task->priority] }}</span>
                    @if ($task->status === 'scheduled')
                        <span class="badge text-bg-light">Terjadwal</span>
                    @elseif ($task->status === 'pending')
                        <span class="badge text-bg-warning-subtle text-warning-emphasis">Menunggu jadwal</span>
                        <button
                            class="btn btn-sm btn-outline-primary"
                            type="button"
                            data-bs-toggle="modal"
                            data-bs-target="#scheduleWorkTaskModal"
                            data-task-schedule-trigger
                            data-action="{{ route('work-tasks.schedule', $task) }}"
                            data-title="{{ $task->title }}"
                            data-duration="{{ min(180, max(15, (int) round((float) $task->estimated_hours * 60))) }}"
                        >
                            <i class="bi bi-calendar-plus me-1"></i>Atur Jadwal
                        </button>
                    @endif
                    <form method="post" action="{{ route('work-tasks.destroy', $task) }}" data-vita-confirm="Hapus tugas '{{ $task->title }}'?" data-vita-confirm-title="Hapus Tugas" data-vita-confirm-ok="Ya, Hapus">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus {{ $task->title }}"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
            @empty
                <p class="small text-secondary text-center py-3 mb-0">Tidak ada tugas atau aktivitas pending. Gunakan tombol di atas atau VITA Assistant untuk menyusun aktivitas baru.</p>
            @endforelse
        </div>
    </section>

    <section class="vita-card p-3 p-lg-4 mb-4" data-vita-auto-archive data-server-now="{{ now(config('app.timezone'))->toIso8601String() }}" data-schedule-day-container>
        <div class="section-eyebrow">Disetujui</div>
        <h2 class="h5 fw-bold mt-1 mb-2">Daftar Aktivitas Harian Aktif</h2>
        <p class="small text-secondary">Semua aktivitas produktif maupun santai dalam satu timeline. Aktivitas yang melewati waktu mulai dipindahkan ke riwayat sebagai terlewat.</p>
        @include('partials.schedule-day-filter', ['schedules' => $workSchedules])
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <span class="small text-secondary fw-semibold"><i class="bi bi-funnel me-1"></i>Kategori:</span>
            <div class="d-inline-flex flex-wrap align-items-center gap-1 bg-body-tertiary rounded-3 p-1 border border-light-subtle" role="group" aria-label="Filter kategori aktivitas harian" id="activityCategoryFilter">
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
                        class="btn btn-sm rounded-2 border-0 px-2 py-1 {{ $isCatActive ? 'bg-white text-dark shadow-sm fw-semibold' : 'bg-transparent text-secondary' }}"
                        style="font-size: 0.8rem;"
                        data-cat-filter="{{ $catBtn['key'] }}"
                        aria-pressed="{{ $isCatActive ? 'true' : 'false' }}"
                    >
                        @if ($catBtn['icon'])<i class="bi {{ $catBtn['icon'] }} me-1"></i>@endif{{ $catBtn['label'] }}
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
            <article class="border rounded-3 p-3 mb-2 d-flex flex-wrap align-items-center gap-3 {{ $schedule->day_of_week !== now(config('app.timezone'))->format('l') ? 'd-none' : '' }} {{ $initialCategory !== 'all' && $initialCategory !== $meta['key'] ? 'vita-cat-hidden' : '' }}" data-archive-at="{{ $schedule->plannedOccurrence()->toIso8601String() }}" data-schedule-card data-day="{{ $schedule->day_of_week }}" data-activity-category="{{ $meta['key'] }}">
                <span class="kpi-icon"><i class="bi {{ $meta['icon'] }}"></i></span>
                <div class="flex-grow-1">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="fw-semibold">{{ $schedule->title }}</span>
                        <span class="badge rounded-pill" style="{{ $meta['badgeStyle'] }}">{{ $meta['label'] }}</span>
                    </div>
                    <div class="small text-secondary">{{ $currentOccurrence->locale('id')->isoFormat('dddd, D MMM YYYY') }}@if ($timeRange) · {{ $timeRange }}@endif @if ($schedule->location) · {{ $schedule->location }} @endif</div>
                    @if ($isRecurring)
                        <div class="text-muted small mt-1"><i class="bi bi-calendar-event me-1"></i>Jadwal berikutnya: {{ $schedule->nextOccurrence()->locale('id')->isoFormat('dddd, D MMM YYYY') }}</div>
                    @endif
                </div>
                <span class="badge rounded-pill {{ $schedule->is_completed ? 'text-bg-success' : ($isPast ? 'text-bg-warning' : 'text-bg-light text-secondary') }}">
                    {{ $schedule->is_completed ? 'Selesai dilakukan ✓' : ($isPast ? 'Sudah terlewat' : 'Terjadwal') }}
                </span>
                <span class="badge rounded-pill text-bg-light text-secondary">{{ $isRecurring ? 'Rutin Mingguan' : 'Sekali' }}</span>
                @include('partials.schedule-actions', ['schedule' => $schedule, 'compact' => true, 'canComplete' => ! $isPast && ! $schedule->is_completed])
            </article>
        @empty
            <p class="small text-secondary mb-0">Belum ada aktivitas harian yang disetujui. <a href="{{ route('approvals.index') }}">Tinjau draf</a>.</p>
        @endforelse
        @if ($workSchedules->isNotEmpty())
            <p class="small text-secondary text-center py-3 mb-0" data-schedule-filter-empty hidden>Tidak ada aktivitas pada hari dan kategori terpilih.</p>
        @endif
    </section>
    <section class="vita-card p-3 p-lg-4" aria-labelledby="work-history-heading">
        <div class="section-eyebrow">Riwayat</div>
        <h2 class="h5 fw-bold mt-1 mb-3" id="work-history-heading">Riwayat Aktivitas Harian</h2>
        <div style="max-height: 360px; overflow-y: auto; scrollbar-width: thin; padding-right: 4px;">
        @forelse ($workHistory as $schedule)
            @php
                $historyMeta = $resolveActivityMeta($schedule);
                $historyTimeRange = $schedule->formattedTimeRange();
            @endphp
            <article class="border rounded-3 p-3 mb-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="fw-semibold">{{ $schedule->title }}</span>
                    <span class="badge rounded-pill" style="{{ $historyMeta['badgeStyle'] }}">{{ $historyMeta['label'] }}</span>
                </div>
                <div class="small text-secondary">{{ $weekdays[$schedule->day_of_week] ?? $schedule->day_of_week }}@if ($historyTimeRange) · {{ $historyTimeRange }}@endif</div>
                <span class="badge rounded-pill {{ $schedule->missed_at ? 'text-bg-warning' : 'text-bg-success' }}">{{ $schedule->missed_at ? 'Terlewat' : 'Selesai' }}</span>
                <div class="small text-secondary">{{ $schedule->missed_at ? 'Terlewat' : 'Selesai' }}: {{ ($schedule->missed_at ?? $schedule->completed_at)?->format('d/m/Y H:i') ?? 'Tanggal tidak tersedia' }}</div>
            </article>
        @empty
            <p class="small text-secondary mb-0">Belum ada riwayat aktivitas harian.</p>
        @endforelse
        </div>
        {{ $workHistory->links('pagination::bootstrap-5') }}
    </section>

    <div class="modal fade" id="scheduleWorkTaskModal" tabindex="-1" aria-labelledby="scheduleWorkTaskModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form method="post" id="scheduleWorkTaskForm" action="">
                    @csrf
                    <div class="modal-header border-0 pb-1">
                        <div>
                            <div class="section-eyebrow">Atur Slot Aktivitas</div>
                            <h3 class="h5 fw-bold mt-1 mb-0" id="scheduleWorkTaskModalLabel">Atur Jadwal Aktivitas</h3>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body pt-2">
                        <div class="p-3 rounded-3 bg-body-tertiary mb-3">
                            <div class="small text-secondary">Tugas yang dijadwalkan</div>
                            <div class="fw-semibold" id="scheduleWorkTaskTitle">-</div>
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold" for="scheduleDayOfWeek">Hari</label>
                                <select class="form-select" id="scheduleDayOfWeek" name="day_of_week" required>
                                    @php $defaultDay = now(config('app.timezone'))->format('l'); @endphp
                                    @foreach ($weekdays as $dayKey => $dayLabel)
                                        <option value="{{ $dayKey }}" @selected($dayKey === $defaultDay)>{{ $dayLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold" for="scheduleStartTime">Jam Mulai (Opsional)</label>
                                <input class="form-control" type="time" id="scheduleStartTime" name="start_time" value="{{ now(config('app.timezone'))->addHour()->format('H:00') }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold" for="scheduleDurationMinutes">Durasi dalam menit (Opsional)</label>
                                <input class="form-control" type="number" id="scheduleDurationMinutes" name="duration_minutes" min="15" max="180" step="15" value="60">
                                <div class="form-text">Jadwal akan langsung aktif di Daftar Aktivitas Harian Aktif (tanpa perlu Pusat Persetujuan).</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2-circle me-1"></i>Simpan &amp; Aktifkan Jadwal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

