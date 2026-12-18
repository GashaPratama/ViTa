@php
    $compact = $compact ?? false;
    $canComplete = $canComplete ?? true;
    $size = $compact ? ' btn-sm' : '';
    $rescheduleModalId = 'rescheduleSchedule'.$schedule->id;
    $completeModalId = 'completeSchedule'.$schedule->id;
@endphp

<div class="d-flex flex-wrap align-items-center gap-2 w-100 border-top pt-3" data-schedule-actions>
    @if ($canComplete)
        @if ($schedule->category === 'gym')
            <button class="btn btn-success{{ $size }}" type="button" data-schedule-complete-action data-bs-toggle="modal" data-bs-target="#{{ $completeModalId }}">
                <i class="bi bi-check2-circle me-1"></i>Selesai
            </button>
        @else
            <form method="post" action="{{ route('schedules.complete', $schedule) }}" data-schedule-action data-schedule-complete-action>
                @csrf
                @method('PATCH')
                <button class="btn btn-success{{ $size }}" type="submit"><i class="bi bi-check2-circle me-1"></i>Selesai</button>
            </form>
        @endif
    @endif
    <button class="btn btn-outline-secondary{{ $size }}" type="button" data-bs-toggle="modal" data-bs-target="#{{ $rescheduleModalId }}">
        <i class="bi bi-clock-history me-1"></i>Reschedule
    </button>
    <form method="post" action="{{ route('schedules.cancel', $schedule) }}" data-schedule-action data-vita-confirm="Batalkan jadwal '{{ $schedule->title }}'?" data-vita-confirm-title="Batalkan Jadwal" data-vita-confirm-ok="Ya, Batalkan">
        @csrf
        @method('DELETE')
        <button class="btn btn-outline-danger{{ $size }}" type="submit"><i class="bi bi-x-circle me-1"></i>Batalkan</button>
    </form>
</div>

@if ($canComplete && $schedule->category === 'gym')
    <div class="modal fade" id="{{ $completeModalId }}" tabindex="-1" aria-labelledby="{{ $completeModalId }}Label" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form method="post" action="{{ route('schedules.complete', $schedule) }}" data-schedule-action>
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <div><div class="section-eyebrow">Aktivitas selesai</div><h2 class="modal-title fs-5 fw-bold" id="{{ $completeModalId }}Label">Catat sesi olahraga</h2></div>
                        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label fw-semibold" for="{{ $completeModalId }}Note">Catatan kondisi (opsional)</label>
                        <textarea class="form-control" id="{{ $completeModalId }}Note" name="health_note" rows="3" maxlength="1000" placeholder="Contoh: tubuh terasa segar, tidak ada keluhan"></textarea>
                        <p class="small text-secondary mt-2 mb-0">Catatan dapat dikirim ke penyedia AI sebagai konteks VITA.</p>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-light" type="button" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-success" type="submit"><i class="bi bi-check2-circle me-1"></i>Simpan &amp; selesaikan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

<div class="modal fade" id="{{ $rescheduleModalId }}" tabindex="-1" aria-labelledby="{{ $rescheduleModalId }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="post" action="{{ route('schedules.reschedule', $schedule) }}" data-schedule-action>
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <div><div class="section-eyebrow">Atur ulang jadwal</div><h2 class="modal-title fs-5 fw-bold" id="{{ $rescheduleModalId }}Label">Reschedule {{ $schedule->title }}</h2></div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="{{ $rescheduleModalId }}Day">Hari</label>
                        <select class="form-select" id="{{ $rescheduleModalId }}Day" name="day_of_week">
                            @foreach (['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'] as $day => $label)
                                <option value="{{ $day }}" @selected($schedule->day_of_week === $day)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="{{ $rescheduleModalId }}Date">Tanggal tertentu <span class="fw-normal text-secondary">(opsional)</span></label>
                        <input class="form-control" id="{{ $rescheduleModalId }}Date" name="schedule_date" type="date" min="{{ today()->toDateString() }}">
                        <p class="small text-secondary mt-1 mb-0">Jika tanggal diisi, hari ditentukan otomatis dari tanggal tersebut.</p>
                    </div>
                    <div>
                        <label class="form-label fw-semibold" for="{{ $rescheduleModalId }}Time">Jam mulai baru (Opsional)</label>
                        <input class="form-control" id="{{ $rescheduleModalId }}Time" name="start_time" type="time" value="{{ $schedule->start_time ? substr($schedule->start_time, 0, 5) : '' }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light" type="button" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-clock-history me-1"></i>Simpan jadwal baru</button>
                </div>
            </form>
        </div>
    </div>
</div>
