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
                <h2 class="h5 fw-bold mb-1" id="work-tasks-heading">Daftar Tugas Kerja Digital</h2>
                <p class="small text-secondary mb-0">Tugas pending dan terjadwal dikelola VITA; daftar ini hanya menampilkan tugas selesai.</p>
            </div>
            <button class="btn btn-outline-primary" type="button" data-vita-prompt="Analisis tugas kerja pending, prioritas, deadline, durasi, kelelahan digital, jam makan, dan jadwal aktif saya. Gunakan draft_work_schedule untuk menyusun blok kerja sebagai draf yang menunggu persetujuan saya.">
                <i class="bi bi-stars me-2"></i>Susun Blok Kerja via VITA
            </button>
        </div>
        <form class="row g-2 align-items-end mb-4" method="post" action="{{ route('work-tasks.store') }}">
            @csrf
            <div class="col-12 col-lg-6">
                <label class="form-label small fw-semibold" for="task-title">Judul Proyek/Tugas</label>
                <input class="form-control @error('title') is-invalid @enderror" id="task-title" name="title" value="{{ old('title') }}" maxlength="255" required>
                @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-6 col-lg-3">
                <label class="form-label small fw-semibold" for="task-hours">Durasi (jam)</label>
                <input class="form-control @error('estimated_hours') is-invalid @enderror" id="task-hours" name="estimated_hours" type="number" min="0.1" max="999.9" step="0.1" value="{{ old('estimated_hours') }}" required>
                @error('estimated_hours') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label class="form-label small fw-semibold" for="task-priority">Prioritas</label>
                <select class="form-select @error('priority') is-invalid @enderror" id="task-priority" name="priority" required>
                    <option value="low" @selected(old('priority') === 'low')>Rendah</option>
                    <option value="medium" @selected(old('priority', 'medium') === 'medium')>Sedang</option>
                    <option value="high" @selected(old('priority') === 'high')>Tinggi</option>
                </select>
                @error('priority') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label class="form-label small fw-semibold" for="task-deadline-date">Tanggal deadline</label>
                <input class="form-control @error('deadline_date') is-invalid @enderror" id="task-deadline-date" name="deadline_date" type="date" value="{{ old('deadline_date', today()->toDateString()) }}">
                @error('deadline_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label class="form-label small fw-semibold" for="task-deadline">Jam deadline</label>
                <input class="form-control @error('deadline_time') is-invalid @enderror" id="task-deadline" name="deadline_time" type="time" value="{{ old('deadline_time') }}">
                @error('deadline_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 col-lg-3"><button class="btn btn-primary w-100" type="submit">Tambah</button></div>
        </form>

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
                    @if ($task->status === 'scheduled') <span class="badge text-bg-light">Terjadwal</span> @endif
                    <form method="post" action="{{ route('work-tasks.destroy', $task) }}" onsubmit="return confirm('Hapus tugas ini?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus {{ $task->title }}"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
            @empty
                <p class="small text-secondary text-center py-3 mb-0">Belum ada tugas selesai. Tugas baru langsung masuk ke antrean VITA untuk dijadwalkan.</p>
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
@endsection

