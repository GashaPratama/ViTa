@extends('layouts.app')

@section('title', 'Pusat Persetujuan')

@section('content')
    @php
        $weekdays = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];
        $triggerLabels = [
            'voice' => 'Voice',
            'chat' => 'Chat',
            'profile_update' => 'Pembaruan profil',
            'hitl_approval' => 'Persetujuan HITL',
        ];
        $categoryLabels = [
            'deep_work' => 'Aktivitas Harian (Fokus / Kuliah / Kerja)',
            'gym' => 'Jadwal Olahraga & Pemulihan',
            'leisure' => 'Aktivitas Harian (Istirahat / Santai)',
            'eye_break' => 'Jeda Mata',
            'meal_reminder' => 'Pengingat Makan',
        ];
    @endphp

    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <div class="section-eyebrow">Human-in-the-loop</div>
            <h1 class="h2 fw-bold mb-1">Pusat Persetujuan</h1>
            <p class="text-secondary mb-0">VITA menyiapkan rekomendasi. Kamu memutuskan apa yang masuk ke jadwal aktif.</p>
        </div>
    </div>

    <section class="vita-card p-3 p-lg-4 mb-4" aria-label="Beban fokus dan keseimbangan energi">
        <div class="d-flex flex-wrap gap-4">
            <div><div class="small text-secondary fw-semibold">Beban Fokus (Jam)</div><div class="fw-bold">{{ intdiv($weeklyFocusMinutes, 60) }} jam {{ $weeklyFocusMinutes % 60 }} menit terjadwal per minggu</div></div>
            <div><div class="small text-secondary fw-semibold">Status Keseimbangan Energi</div><div class="fw-bold">Data belum cukup</div><div class="small text-secondary">Olahraga selesai minggu ini: {{ intdiv($weeklyRecoveryMinutes, 60) }} jam {{ $weeklyRecoveryMinutes % 60 }} menit. Bukan penilaian kesehatan.</div></div>
        </div>
    </section>

    <section class="vita-card p-3 p-lg-4 mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div><div class="section-eyebrow">Butuh keputusanmu</div><h2 class="h5 fw-bold mt-1 mb-0">Draf rekomendasi aktivitas</h2></div>
            <span class="badge rounded-pill text-bg-danger">{{ $pendingRecommendationCount }} pending</span>
        </div>

        <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Filter draf rekomendasi">
            <a class="btn btn-sm {{ $selectedCategory === null ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('approvals.index') }}" @if ($selectedCategory === null) aria-current="page" @endif>Semua</a>
            <a class="btn btn-sm {{ $selectedCategory === 'deep_work' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('approvals.index', ['category' => 'deep_work']) }}" @if ($selectedCategory === 'deep_work') aria-current="page" @endif>Pekerjaan</a>
            <a class="btn btn-sm {{ $selectedCategory === 'gym' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('approvals.index', ['category' => 'gym']) }}" @if ($selectedCategory === 'gym') aria-current="page" @endif>Olahraga</a>
            <a class="btn btn-sm {{ $selectedCategory === 'leisure' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('approvals.index', ['category' => 'leisure']) }}" @if ($selectedCategory === 'leisure') aria-current="page" @endif>Santai</a>
            <a class="btn btn-sm {{ $selectedCategory === 'eye_break' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('approvals.index', ['category' => 'eye_break']) }}" @if ($selectedCategory === 'eye_break') aria-current="page" @endif>Jeda Mata</a>
            <a class="btn btn-sm {{ $selectedCategory === 'meal_reminder' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('approvals.index', ['category' => 'meal_reminder']) }}" @if ($selectedCategory === 'meal_reminder') aria-current="page" @endif>Pengingat Makan</a>
        </nav>
        <div style="max-height: 480px; overflow-y: auto; scrollbar-width: thin; padding-right: 4px;">
        <div class="row g-3 m-0">
            @forelse ($pendingGroups as $group)
                @php
                    $recommendation = $group['recommendation'];
                    $collapseId = 'routine-'.$recommendation->id;
                @endphp
                <div class="col-12">
                    <article class="border rounded-4 p-3 p-lg-4">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                            <div class="d-flex align-items-start gap-3">
                                <span class="kpi-icon flex-shrink-0"><i class="bi {{ $recommendation->activity_category === 'deep_work' ? 'bi-laptop' : ($recommendation->activity_category === 'leisure' ? 'bi-cup-hot' : 'bi-activity') }}"></i></span>
                                <div>
                                    <span class="badge rounded-pill {{ $recommendation->activity_category === 'deep_work' ? 'text-bg-dark' : ($recommendation->activity_category === 'leisure' ? 'text-white' : 'bg-vita-red text-white') }} mb-2" @if ($recommendation->activity_category === 'leisure') style="background-color: #8B5CF6;" @endif>
                                        {{ $categoryLabels[$recommendation->activity_category] ?? $recommendation->activity_category }}
                                    </span>
                                    @if ($group['burnout_shield'])
                                        <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis mb-2">
                                            <i class="bi bi-shield-exclamation me-1"></i>Burnout Shield · Di Luar Jam/Hari Kerja
                                        </span>
                                    @endif
                                    @if ($recommendation->is_revision)
                                        <span class="badge rounded-pill text-bg-info mb-2">Perubahan jadwal aktif</span>
                                        <div class="small text-secondary mb-2">
                                            @if ($recommendation->replacedSchedule)
                                                Menggantikan {{ $recommendation->replacedSchedule->title }}: {{ $weekdays[$recommendation->replacedSchedule->day_of_week] ?? $recommendation->replacedSchedule->day_of_week }}@if ($recommendation->replacedSchedule->formattedTimeRange()) · {{ $recommendation->replacedSchedule->formattedTimeRange() }}@endif
                                            @else
                                                Jadwal aktif asal tidak lagi tersedia; perubahan tidak dapat diterapkan.
                                            @endif
                                        </div>
                                    @endif
                                    <h3 class="h6 fw-bold mb-1">{{ $recommendation->workout_type }}</h3>
                                    <div class="small text-secondary">
                                        <i class="bi bi-calendar3 me-1"></i>{{ $group['day_summary'] }}
                                        @if ($recommendation->formattedTimeRange())
                                            <span class="mx-1">·</span><i class="bi bi-clock me-1"></i>{{ $recommendation->formattedTimeRange() }}
                                        @endif
                                    </div>
                                    @if (! $group['is_routine'] && isset($weekdays[$recommendation->day_of_week]))
                                        <div class="small text-secondary mt-1">Jadwal berikutnya jika disetujui: {{ $recommendation->nextOccurrence()->locale('id')->isoFormat('dddd, D MMM YYYY') }}{{ in_array($recommendation->activity_category, ['eye_break', 'meal_reminder'], true) ? ' · berulang mingguan' : '' }}</div>
                                    @elseif (! isset($weekdays[$recommendation->day_of_week]))
                                        <div class="small text-danger mt-1">Hari jadwal tidak dikenal. Edit detail sebelum menyetujui.</div>
                                    @endif
                                    @if ($group['conflict_messages'] !== [])
                                        <div class="mt-2">
                                            <span class="badge rounded-pill text-bg-warning text-wrap text-start fw-normal">
                                                <i class="bi bi-info-circle me-1"></i>
                                                Info bentrok: {{ \Illuminate\Support\Str::limit($group['conflict_messages'][0], 90) }}
                                                @if (count($group['conflict_messages']) > 1)
                                                    · +{{ count($group['conflict_messages']) - 1 }} lainnya
                                                @endif
                                            </span>
                                        </div>
                                    @endif
                                    @if ($recommendation->activity_category === 'deep_work' && $recommendation->duration_minutes)
                                        <div class="small fw-semibold mt-2">Beban fokus draf: {{ number_format($recommendation->duration_minutes / 60, 2, ',', '.') }} jam · belum disetujui</div>
                                    @endif
                                    @if ($recommendation->activity_category === 'gym' || $recommendation->focus_area !== null || $recommendation->location !== null)
                                        <div class="d-flex flex-wrap gap-2 mt-3 small">
                                            @if ($recommendation->activity_category === 'gym' || $recommendation->focus_area !== null)
                                                <div class="bg-light rounded-3 px-3 py-2 text-break"><i class="bi bi-bullseye text-primary me-2" aria-hidden="true"></i><span class="fw-semibold">Fokus Latihan:</span> {{ $recommendation->focus_area ?? 'Belum ditentukan' }}</div>
                                            @endif
                                            @if ($recommendation->activity_category === 'gym' || $recommendation->location !== null)
                                                <div class="bg-light rounded-3 px-3 py-2 text-break"><i class="bi bi-geo-alt-fill text-primary me-2" aria-hidden="true"></i><span class="fw-semibold">Lokasi:</span> {{ $recommendation->location ?? 'Belum ditentukan' }}</div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex flex-column align-items-end gap-2">
                                @if ($group['is_routine'])
                                    <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis"><i class="bi bi-repeat me-1"></i>Rangkaian Rutin · {{ $group['days_count'] }} Hari</span>
                                @endif
                                <span class="badge rounded-pill text-bg-warning"><i class="bi bi-hourglass-split me-1"></i>Menunggu persetujuan</span>
                            </div>
                        </div>

                        @php
                            $reasonText = $recommendation->ai_reasoning ?? 'Alasan belum tersedia.';
                            $isShieldOverride = ($group['is_burnout_shield'] ?? false) || str_contains($reasonText, '[Burnout Shield]');
                        @endphp
                        <div class="rounded-3 border p-3 mt-3 mb-3 {{ $isShieldOverride ? 'border-warning-subtle bg-warning-subtle' : 'border-success-subtle bg-success-subtle' }}">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                <span class="small fw-bold {{ $isShieldOverride ? 'text-warning-emphasis' : 'text-success-emphasis' }}">
                                    <i class="bi {{ $isShieldOverride ? 'bi-shield-exclamation' : 'bi-stars' }} me-1"></i>Alasan Keputusan VITA
                                </span>
                                <span class="badge rounded-pill {{ $isShieldOverride ? 'bg-danger-subtle text-danger-emphasis border border-danger-subtle' : 'bg-white text-success-emphasis border border-success-subtle' }}" style="font-size: 0.7rem;">
                                    <i class="bi {{ $isShieldOverride ? 'bi-lightning-charge' : 'bi-battery-charging' }} me-1"></i>{{ $isShieldOverride ? 'Alasan & Dampak Energi · Override' : 'Alasan & Dampak Energi · Slot Aman' }}
                                </span>
                            </div>
                            <div class="small text-body">{{ $reasonText }}</div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            @if ($group['is_routine'])
                                <form method="post" action="{{ route('approvals.batch-approve') }}" data-approval-form>
                                    @csrf
                                    @foreach ($group['item_ids'] as $itemId)
                                        <input type="hidden" name="ids[]" value="{{ $itemId }}">
                                    @endforeach
                                    <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-2"></i>Setujui &amp; Terapkan Semua ({{ $group['days_count'] }} Hari)</button>
                                </form>
                                <form method="post" action="{{ route('approvals.batch-reject') }}" data-approval-form data-vita-confirm="Tolak seluruh rangkaian jadwal ini?" data-vita-confirm-title="Tolak Rangkaian" data-vita-confirm-ok="Ya, Tolak">
                                    @csrf
                                    @foreach ($group['item_ids'] as $itemId)
                                        <input type="hidden" name="ids[]" value="{{ $itemId }}">
                                    @endforeach
                                    <button class="btn btn-outline-danger" type="submit"><i class="bi bi-x-circle me-2"></i>Tolak Semua</button>
                                </form>
                                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $collapseId }}" aria-expanded="false" aria-controls="{{ $collapseId }}">
                                    <i class="bi bi-list-ul me-1"></i>Rincian per Hari
                                </button>
                            @else
                                <form method="post" action="{{ route('gym-approvals.approve', $recommendation) }}" data-approval-form>
                                    @csrf
                                    <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-2"></i>Setujui &amp; Terapkan</button>
                                </form>
                                <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#editGym{{ $recommendation->id }}">
                                    <i class="bi bi-pencil-square me-2"></i>{{ $recommendation->activity_category === 'gym' ? 'Edit Detail' : 'Edit Hari/Jam' }}
                                </button>
                                <form method="post" action="{{ route('gym-approvals.reject', $recommendation) }}" data-approval-form data-vita-confirm="Tolak rekomendasi aktivitas ini?" data-vita-confirm-title="Tolak Rekomendasi" data-vita-confirm-ok="Ya, Tolak">
                                    @csrf
                                    <button class="btn btn-outline-danger" type="submit"><i class="bi bi-x-circle me-2"></i>Tolak</button>
                                </form>
                            @endif
                        </div>

                        @if ($group['is_routine'])
                            <div class="collapse mt-3" id="{{ $collapseId }}">
                                <div class="vstack gap-2 border-top pt-3">
                                    @foreach ($group['items'] as $item)
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 bg-light rounded-3 p-2 p-lg-3">
                                            <div class="small">
                                                <span class="fw-semibold">{{ $weekdays[$item->day_of_week] ?? $item->day_of_week }}</span>
                                                @if ($item->formattedTimeRange())<span class="text-secondary"> · {{ $item->formattedTimeRange() }}</span>@endif
                                            </div>
                                            <div class="d-flex flex-wrap gap-2">
                                                <form method="post" action="{{ route('gym-approvals.approve', $item) }}" data-approval-form>
                                                    @csrf
                                                    <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Setujui</button>
                                                </form>
                                                <form method="post" action="{{ route('gym-approvals.reject', $item) }}" data-approval-form data-vita-confirm="Tolak rekomendasi hari ini?" data-vita-confirm-title="Tolak Rekomendasi" data-vita-confirm-ok="Ya, Tolak">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-danger" type="submit">Tolak</button>
                                                </form>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </article>
                </div>

                @if (! $group['is_routine'])
                    <div class="modal fade" id="editGym{{ $recommendation->id }}" tabindex="-1" aria-labelledby="editGymLabel{{ $recommendation->id }}" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content border-0 shadow">
                                <form method="post" action="{{ route('gym-approvals.approve', $recommendation) }}" data-approval-form>
                                    @csrf
                                    <div class="modal-header">
                                        <div><div class="section-eyebrow">Tinjau rekomendasi</div><h2 class="modal-title fs-5 fw-bold" id="editGymLabel{{ $recommendation->id }}">Edit sebelum menyetujui</h2></div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold" for="day{{ $recommendation->id }}">Hari</label>
                                            <select class="form-select" id="day{{ $recommendation->id }}" name="day_of_week" required>
                                                @foreach ($weekdays as $day => $label)
                                                    <option value="{{ $day }}" @selected($recommendation->day_of_week === $day)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold" for="time{{ $recommendation->id }}">Jam mulai (Opsional)</label>
                                            <input class="form-control" id="time{{ $recommendation->id }}" name="start_time" type="time" value="{{ $recommendation->start_time ? substr($recommendation->start_time, 0, 5) : '' }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold" for="duration{{ $recommendation->id }}">Durasi dalam menit (Opsional)</label>
                                            <input class="form-control" id="duration{{ $recommendation->id }}" name="duration_minutes" type="number" min="{{ in_array($recommendation->activity_category, ['eye_break', 'meal_reminder'], true) ? 1 : 15 }}" max="180" value="{{ $recommendation->duration_minutes }}">
                                        </div>
                                        <div @class(['mb-3' => in_array($recommendation->activity_category, ['gym', 'leisure'], true)])>
                                            <label class="form-label fw-semibold" for="workout{{ $recommendation->id }}">Nama aktivitas</label>
                                            <input class="form-control" id="workout{{ $recommendation->id }}" name="workout_type" type="text" maxlength="120" value="{{ $recommendation->workout_type }}" required>
                                        </div>
                                        @if ($recommendation->activity_category === 'gym')
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold" for="focus{{ $recommendation->id }}">Fokus Latihan <span class="text-secondary fw-normal">(opsional)</span></label>
                                                <input class="form-control" id="focus{{ $recommendation->id }}" name="focus_area" type="text" maxlength="255" value="{{ $recommendation->focus_area }}" placeholder="Contoh: Back & Biceps">
                                            </div>
                                        @endif
                                        @if (in_array($recommendation->activity_category, ['gym', 'leisure'], true))
                                            <div>
                                                <label class="form-label fw-semibold" for="location{{ $recommendation->id }}">Lokasi <span class="text-secondary fw-normal">(opsional)</span></label>
                                                <input class="form-control" id="location{{ $recommendation->id }}" name="location" type="text" maxlength="255" value="{{ $recommendation->location }}" placeholder="{{ $recommendation->activity_category === 'leisure' ? 'Contoh: Kafe Soeharto' : 'Contoh: Gym Kampus' }}">
                                            </div>
                                        @endif
                                    </div>
                                    <div class="modal-footer">
                                        <button class="btn btn-light" type="button" data-bs-dismiss="modal">Batal</button>
                                        <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-2"></i>Simpan, Setujui &amp; Terapkan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            @empty
                <div class="col-12 text-center py-5">
                    <i class="bi bi-check2-circle display-5 text-success"></i>
                    <h3 class="h6 fw-bold mt-3">Tidak ada draf untuk ditampilkan</h3>
                    <p class="small text-secondary mb-0">Tidak ada draf yang menunggu persetujuan pada pilihan ini.</p>
                </div>
            @endforelse
        </div>
        </div>
    </section>

    <section class="vita-card p-3 p-lg-4 mb-4">
        <div class="section-eyebrow">Riwayat keputusan</div>
        <h2 class="h5 fw-bold mt-1 mb-3">Rekomendasi yang sudah ditinjau</h2>
        <div class="table-responsive border rounded-3" style="max-height: 360px; overflow-y: auto; scrollbar-width: thin;">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light sticky-top">
                    <tr><th>Aktivitas</th><th>Hari &amp; Jam</th><th>Status</th><th>Ditinjau</th></tr>
                </thead>
                <tbody>
                    @forelse ($reviewedRecommendations as $recommendation)
                        <tr>
                            <td class="fw-semibold">
                                {{ $recommendation->workout_type }}
                                <div><span class="badge {{ $recommendation->activity_category === 'deep_work' ? 'text-bg-dark' : ($recommendation->activity_category === 'leisure' ? 'text-white' : 'bg-vita-red text-white') }}" @if ($recommendation->activity_category === 'leisure') style="background-color: #8B5CF6;" @endif>{{ $categoryLabels[$recommendation->activity_category] ?? $recommendation->activity_category }}</span></div>
                            </td>
                            <td>{{ $weekdays[$recommendation->day_of_week] ?? $recommendation->day_of_week }}@if ($recommendation->formattedTimeRange()) · {{ $recommendation->formattedTimeRange() }}@endif</td>
                            <td><span class="badge rounded-pill {{ $recommendation->status === 'approved' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $recommendation->status === 'approved' ? 'Disetujui' : 'Ditolak' }}</span></td>
                            <td class="small text-secondary">{{ $recommendation->reviewed_at?->format('d M Y, H:i') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td class="text-center text-secondary py-4" colspan="4">Belum ada riwayat persetujuan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="vita-card p-3 p-lg-4">
        <div class="d-flex align-items-center gap-2 mb-3">
            <span class="kpi-icon"><i class="bi bi-journal-code"></i></span>
            <div><div class="section-eyebrow">Transparansi Agentic AI</div><h2 class="h5 fw-bold mt-1 mb-0">Agent Execution Log</h2></div>
        </div>
        <div class="table-responsive border rounded-3" style="max-height: 360px; overflow-y: auto; scrollbar-width: thin;">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light sticky-top">
                    <tr><th>Waktu</th><th>Trigger</th><th>Prompt</th><th>Tools dipanggil</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($agentLogs as $log)
                        <tr>
                            <td class="small text-secondary text-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                            <td><span class="badge text-bg-light">{{ $triggerLabels[$log->trigger_source] ?? $log->trigger_source }}</span></td>
                            <td class="small" style="min-width: 180px">{{ $log->user_prompt }}</td>
                            <td style="min-width: 200px">
                                @forelse (($log->tools_called ?? []) as $tool)
                                    @php
                                        $toolName = is_array($tool) ? ($tool['name'] ?? 'Tool') : $tool;
                                    @endphp
                                    <span class="badge rounded-pill text-bg-danger-subtle text-danger-emphasis me-1 mb-1">{{ $toolName }}</span>
                                @empty
                                    <span class="small text-secondary">Tidak ada tool</span>
                                @endforelse
                            </td>
                            <td>
                                @php
                                    $executionLabels = [
                                        'success' => 'Sukses',
                                        'awaiting_approval' => 'Menunggu persetujuan',
                                        'failed' => 'Gagal',
                                    ];
                                @endphp
                                <span class="badge rounded-pill {{ $log->execution_status === 'failed' ? 'text-bg-danger' : ($log->execution_status === 'awaiting_approval' ? 'text-bg-warning' : 'text-bg-success') }}">
                                    {{ $executionLabels[$log->execution_status] ?? $log->execution_status }}
                                </span>
                                @if ($log->agent_response)
                                    <div class="small text-secondary mt-1" style="max-width: 260px">{{ $log->agent_response }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="text-center text-secondary py-4" colspan="5">Belum ada eksekusi agent tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
