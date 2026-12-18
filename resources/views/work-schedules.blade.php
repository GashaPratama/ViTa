@extends('layouts.app')

@section('title', 'Jadwal Pekerjaan')

@section('content')
    @php
        $weekdays = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
    @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <div class="section-eyebrow">Produktivitas digital</div>
            <h1 class="h2 fw-bold mb-1">Jadwal Pekerjaan</h1>
            <p class="text-secondary mb-0">Kelola tugas dan blok kerja fokus yang telah disetujui.</p>
        </div>
    </div>

    <section class="row g-3 mb-4" aria-label="Metrik produktivitas dan keseimbangan energi">
        <div class="col-md-4"><div class="vita-card p-4 h-100">
            <div class="small text-secondary fw-semibold">Beban Fokus Digital</div>
            <div class="h4 fw-bold mt-2 mb-1">{{ number_format($todayFocusMinutes / 60, 1, ',', '.') }} / 6,0 jam</div>
            <div class="small text-secondary">Blok disetujui hari ini; 6 jam adalah target perencanaan, bukan batas aman.</div>
        </div></div>
        <div class="col-md-4"><div class="vita-card p-4 h-100">
            <div class="small text-secondary fw-semibold">Blok Deep Work Terlindungi</div>
            <div class="h4 fw-bold text-primary mt-2 mb-1">{{ intdiv($weeklyFocusMinutes, 60) }} jam {{ $weeklyFocusMinutes % 60 }} menit</div>
            <div class="small text-secondary">Total blok fokus disetujui yang belum selesai.</div>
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
                    <h2 class="h5 fw-bold mb-0" id="work-tasks-heading">Jadwal Kerja Pending</h2>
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
                <p class="small text-secondary mb-0">Semua pembuatan tugas dan jadwal dikelola melalui VITA Assistant atau ViBOT.</p>
            </div>
            <button class="btn btn-primary" type="button" data-vita-prompt="Analisis tugas kerja pending, prioritas, deadline, durasi, kelelahan digital, jam makan, dan jadwal aktif saya. Gunakan draft_work_schedule untuk menyusun blok kerja sebagai draf yang menunggu persetujuan saya.">
                <i class="bi bi-stars me-2"></i>Susun Blok Kerja via VITA
            </button>
        </div>
        <div class="collapse mb-3" id="pendingWorkInfoBox">
            <div class="alert alert-light border small mb-0">
                <div class="fw-semibold text-dark mb-1"><i class="bi bi-info-circle text-primary me-1"></i>Apa itu Jadwal Kerja Pending?</div>
                <div class="text-secondary">
                    Status <strong>Pending</strong> berarti tugas kerja sudah tercatat di VITA namun belum memiliki slot jam di jadwal aktif (termasuk tugas yang jadwal sebelumnya sudah terlewat). Klik <strong>Atur Jadwal</strong> atau perintahkan <strong>VITA Assistant</strong> untuk menjadwalkannya ke Pusat Persetujuan.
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
                <p class="small text-secondary text-center py-3 mb-0">Tidak ada jadwal kerja pending. Gunakan tombol di atas atau VITA Assistant untuk menyusun blok kerja baru.</p>
            @endforelse
        </div>
    </section>

    <section class="vita-card p-3 p-lg-4 mb-4" data-vita-auto-archive data-server-now="{{ now(config('app.timezone'))->toIso8601String() }}" data-schedule-day-container>
        <div class="section-eyebrow">Disetujui</div>
        <h2 class="h5 fw-bold mt-1 mb-2">Jadwal Blok Kerja Aktif</h2>
        <p class="small text-secondary">Blok yang melewati waktu mulai dipindahkan ke riwayat sebagai terlewat.</p>
        @include('partials.schedule-day-filter', ['schedules' => $workSchedules])
        @forelse ($workSchedules as $schedule)
            @php
                $currentOccurrence = $schedule->currentOccurrence();
                $isRecurring = $schedule->scheduled_at === null;
                $isPast = $currentOccurrence->lessThan(now(config('app.timezone')));
            @endphp
            <article class="border rounded-3 p-3 mb-2 d-flex flex-wrap align-items-center gap-3 {{ $schedule->day_of_week !== now(config('app.timezone'))->format('l') ? 'd-none' : '' }}" data-archive-at="{{ $schedule->plannedOccurrence()->toIso8601String() }}" data-schedule-card data-day="{{ $schedule->day_of_week }}">
                <span class="kpi-icon"><i class="bi bi-briefcase"></i></span>
                <div class="flex-grow-1">
                    <div class="fw-semibold">{{ $schedule->title }}</div>
                    <div class="small text-secondary">{{ $currentOccurrence->locale('id')->isoFormat('dddd, D MMM YYYY') }} · {{ $currentOccurrence->format('H:i') }} · {{ $schedule->duration_minutes }} menit</div>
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
            <p class="small text-secondary mb-0">Belum ada blok kerja yang disetujui. <a href="{{ route('approvals.index') }}">Tinjau draf</a>.</p>
        @endforelse
        @if ($workSchedules->isNotEmpty())
            <p class="small text-secondary text-center py-3 mb-0" data-schedule-filter-empty hidden>Tidak ada jadwal aktif pada hari terpilih.</p>
        @endif
    </section>
    <section class="vita-card p-3 p-lg-4" aria-labelledby="work-history-heading">
        <div class="section-eyebrow">Riwayat</div>
        <h2 class="h5 fw-bold mt-1 mb-3" id="work-history-heading">Log Pekerjaan</h2>
        @forelse ($workHistory as $schedule)
            <article class="border rounded-3 p-3 mb-2">
                <div class="fw-semibold">{{ $schedule->title }}</div>
                <div class="small text-secondary">{{ $weekdays[$schedule->day_of_week] ?? $schedule->day_of_week }} · {{ substr($schedule->start_time, 0, 5) }} · {{ $schedule->duration_minutes }} menit</div>
                <span class="badge rounded-pill {{ $schedule->missed_at ? 'text-bg-warning' : 'text-bg-success' }}">{{ $schedule->missed_at ? 'Terlewat' : 'Selesai' }}</span>
                <div class="small text-secondary">{{ $schedule->missed_at ? 'Terlewat' : 'Selesai' }}: {{ ($schedule->missed_at ?? $schedule->completed_at)?->format('d/m/Y H:i') ?? 'Tanggal tidak tersedia' }}</div>
            </article>
        @empty
            <p class="small text-secondary mb-0">Belum ada riwayat blok kerja.</p>
        @endforelse
        {{ $workHistory->links('pagination::bootstrap-5') }}
    </section>

    <div class="modal fade" id="scheduleWorkTaskModal" tabindex="-1" aria-labelledby="scheduleWorkTaskModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form method="post" id="scheduleWorkTaskForm" action="">
                    @csrf
                    <div class="modal-header border-0 pb-1">
                        <div>
                            <div class="section-eyebrow">Atur Slot Kerja</div>
                            <h3 class="h5 fw-bold mt-1 mb-0" id="scheduleWorkTaskModalLabel">Atur Jadwal Tugas</h3>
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
                                <label class="form-label fw-semibold" for="scheduleStartTime">Jam Mulai</label>
                                <input class="form-control" type="time" id="scheduleStartTime" name="start_time" value="{{ now(config('app.timezone'))->addHour()->format('H:00') }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold" for="scheduleDurationMinutes">Durasi (menit)</label>
                                <input class="form-control" type="number" id="scheduleDurationMinutes" name="duration_minutes" min="15" max="180" step="15" value="60" required>
                                <div class="form-text">Jadwal akan langsung aktif di Jadwal Blok Kerja Aktif (tanpa perlu Pusat Persetujuan).</div>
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

