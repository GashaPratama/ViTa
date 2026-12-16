@php
    $dayLabels = [
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu',
        'Sunday' => 'Minggu',
    ];
    $today = now(config('app.timezone'))->format('l');
@endphp

<div class="schedule-day-filter mb-3" data-schedule-day-filter data-today-day="{{ $today }}">
    <div class="schedule-day-filter-track" role="group" aria-label="Filter jadwal berdasarkan hari">
        <button class="schedule-day-chip is-active" type="button" data-schedule-filter-day="today" aria-pressed="true">
            <span>Hari Ini</span>
        </button>
        @foreach ($dayLabels as $day => $label)
            <button class="schedule-day-chip" type="button" data-schedule-filter-day="{{ $day }}" aria-pressed="false">
                <span>{{ $label }}</span>
            </button>
        @endforeach
        <button class="schedule-day-chip" type="button" data-schedule-filter-day="all" aria-pressed="false">
            <span>Semua</span>
        </button>
    </div>
</div>
