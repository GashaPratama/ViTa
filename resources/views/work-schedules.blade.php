@extends('layouts.app')

@section('title', 'Jadwal Pekerjaan')

@section('content')
    @php
        $weekdays = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
    @endphp
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <div class="section-eyebrow">Ekonomi digital</div>
            <h1 class="h2 fw-bold mb-1">Jadwal Pekerjaan</h1>
            <p class="text-secondary mb-0">Kelola tugas dan blok kerja fokus yang telah disetujui.</p>
        </div>
    </div>

    <section class="row g-3 mb-4" aria-label="Metrik ekonomi digital">
        <div class="col-md-4"><div class="vita-card p-4 h-100">
            <div class="small text-secondary fw-semibold">Total Valuasi Tugas (Rp)</div>
            <div class="h4 fw-bold mt-2 mb-1">Rp{{ number_format($totalProjectValue, 0, ',', '.') }}</div>
            <div class="small text-secondary">Total estimasi nilai seluruh tugas.</div>
        </div></div>
        <div class="col-md-4"><div class="vita-card p-4 h-100">
            <div class="small text-secondary fw-semibold">Pendapatan Terlindungi AI (Rp)</div>
            <div class="h4 fw-bold text-primary mt-2 mb-1">Rp{{ number_format($protectedIncome, 0, ',', '.') }}</div>
            <div class="small text-secondary">Estimasi nilai tugas belum selesai yang memiliki blok kerja disetujui. Bukan pendapatan yang dijamin.</div>
        </div></div>
        <div class="col-md-4"><div class="vita-card p-4 h-100">
            <div class="small text-secondary fw-semibold">Efisiensi Produktivitas (Rp/Jam)</div>
            <div class="h4 fw-bold mt-2 mb-1">{{ $productivityRate === null ? '—' : 'Rp'.number_format($productivityRate, 0, ',', '.').'/jam' }}</div>
            <div class="small text-secondary">Total estimasi nilai dibagi total estimasi jam seluruh tugas.</div>
        </div></div>
    </section>

    <section class="vita-card p-3 p-lg-4 mb-4" aria-labelledby="work-tasks-heading">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
            <div>
                <h2 class="h5 fw-bold mb-1" id="work-tasks-heading">Daftar Tugas Kerja Digital</h2>
                <p class="small text-secondary mb-0">Daftar memuat semua tugas, termasuk tugas dari hari sebelumnya.</p>
            </div>
            <button class="btn btn-outline-primary" type="button" data-vita-prompt="Analisis tugas kerja pending, nilai proyek, prioritas, deadline, kesehatan, jam makan, dan jadwal aktif saya. Gunakan draft_work_schedule untuk menyusun blok kerja sebagai draf yang menunggu persetujuan saya.">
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
            <div class="col-6 col-lg-3">
                <label class="form-label small fw-semibold" for="task-value">Valuasi Nilai Proyek (Rp)</label>
                <input class="form-control @error('economic_value') is-invalid @enderror" id="task-value" name="economic_value" type="number" min="0" max="4294967295" step="1" value="{{ old('economic_value', 0) }}" required>
                @error('economic_value') <div class="invalid-feedback">{{ $message }}</div> @enderror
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
                <label class="form-label small fw-semibold" for="task-deadline">Deadline</label>
                <input class="form-control @error('deadline_time') is-invalid @enderror" id="task-deadline" name="deadline_time" type="time" value="{{ old('deadline_time') }}">
                @error('deadline_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 col-lg-3 offset-lg-3"><button class="btn btn-primary w-100" type="submit">Tambah</button></div>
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
                        <div class="small text-secondary">{{ number_format((float) $task->estimated_hours, 1, ',', '.') }} jam · Rp{{ number_format($task->economic_value, 0, ',', '.') }} @if ($task->deadline_time) · Deadline {{ substr($task->deadline_time, 0, 5) }} @endif</div>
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
                <p class="small text-secondary text-center py-3 mb-0">Belum ada tugas kerja. Tambahkan tugas untuk mulai menyeimbangkan jadwalmu.</p>
            @endforelse
        </div>
    </section>

    <section class="vita-card p-3 p-lg-4">
        <div class="section-eyebrow">Disetujui</div>
        <h2 class="h5 fw-bold mt-1 mb-2">Jadwal Blok Kerja Aktif</h2>
        <p class="small text-secondary">Nilai tiap blok merupakan estimasi proporsional terhadap durasi dan nilai tugas terkait, bukan pendapatan terjamin. Blok berulang setiap minggu.</p>
        @forelse ($workSchedules as $schedule)
            <article class="border rounded-3 p-3 mb-2 d-flex flex-wrap align-items-center gap-3">
                <span class="kpi-icon"><i class="bi bi-briefcase"></i></span>
                <div class="flex-grow-1">
                    <div class="fw-semibold">{{ $schedule->title }}</div>
                    <div class="small text-secondary">{{ $weekdays[$schedule->day_of_week] ?? $schedule->day_of_week }} · {{ substr($schedule->start_time, 0, 5) }} · {{ $schedule->duration_minutes }} menit</div>
                    @php($blockValue = $schedule->estimatedWorkValue())
                    <div class="small fw-semibold text-primary mt-1">{{ $blockValue === null ? 'Nilai blok belum tersedia: data tugas terkait tidak lengkap.' : 'Estimasi nilai blok: Rp'.number_format($blockValue, 0, ',', '.') }}</div>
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
            <p class="small text-secondary mb-0">Belum ada blok kerja yang disetujui. <a href="{{ route('approvals.index') }}">Tinjau draf</a>.</p>
        @endforelse
    </section>
@endsection

