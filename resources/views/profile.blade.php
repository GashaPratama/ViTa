@extends('layouts.app')

@section('title', 'Profil & Kebiasaan')

@section('content')
    <style>
        .profile-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 16px; box-shadow: 0 8px 24px rgba(30, 41, 59, .045); }
        .profile-avatar { width: 3.5rem; height: 3.5rem; display: grid; place-items: center; flex-shrink: 0; border-radius: 50%; background: #FEF2F2; color: #E42313; font-size: 1.35rem; font-weight: 800; }
        .profile-icon { width: 2.5rem; height: 2.5rem; display: grid; place-items: center; flex-shrink: 0; border-radius: .85rem; background: #FEF2F2; color: #E42313; font-size: 1.15rem; }
        .profile-metric { background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 12px; }
        .profile-info { background: #FEF2F2; border-radius: 12px; color: #7F1D1D; }
        .profile-identity { min-width: 0; flex: 1; }
        .profile-email { font-size: .78rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .profile-day { border-color: #CBD5E1; color: #475569; }
        .btn-check:checked + .profile-day { background: #E42313; border-color: #E42313; color: #fff; }
        .btn-check:focus-visible + .profile-day { outline: 3px solid #FCA5A5; outline-offset: 2px; }
        @media (min-width: 992px) {
            body:has(.profile-page) { height: 100dvh; overflow: hidden; }
            body:has(.profile-page) .app-main { height: 100dvh; overflow: hidden; }
            body:has(.profile-page) .page-content {
                height: 100%;
                display: flex;
                flex-direction: column;
                padding-top: 2rem !important;
                padding-bottom: 2rem !important;
            }
            body:has(.profile-page) #vita-main-content {
                flex: 1 1 auto;
                min-height: 0;
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }
            .profile-page {
                flex: 1 1 auto;
                min-height: 0;
                height: 100%;
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }
            .profile-header { flex-shrink: 0; }
            .profile-layout-row {
                flex: 1 1 auto;
                min-height: 0;
                overflow: hidden;
            }
            .profile-summary-col {
                height: 100%;
                min-height: 0;
                overflow: hidden;
            }
            .profile-summary {
                height: 100%;
                overflow-y: auto;
                scrollbar-width: thin;
                scrollbar-color: #cbd5e1 transparent;
            }
            .profile-form-col {
                height: 100%;
                min-height: 0;
                overflow-y: auto;
                padding-right: 6px;
                overscroll-behavior: contain;
                scrollbar-width: thin;
                scrollbar-color: #cbd5e1 transparent;
            }
            .profile-form-col::-webkit-scrollbar,
            .profile-summary::-webkit-scrollbar { width: 6px; }
            .profile-form-col::-webkit-scrollbar-track,
            .profile-summary::-webkit-scrollbar-track { background: transparent; }
            .profile-form-col::-webkit-scrollbar-thumb,
            .profile-summary::-webkit-scrollbar-thumb { border-radius: 999px; background: #cbd5e1; }
        }
        @media (min-width: 1200px) { .profile-routine-label { display: block; white-space: nowrap; font-size: .88rem; } }
    </style>

    <div class="profile-page">
        <div class="profile-header mb-3">
            <div class="section-eyebrow">Personalisasi kesehatan</div>
            <h1 class="h2 fw-bold mb-1">Profil &amp; Kebiasaan</h1>
            <p class="text-secondary mb-0">Perbarui data yang digunakan VITA untuk menghitung insight dan menyiapkan rekomendasi.</p>
        </div>

        <div class="row g-4 profile-layout-row">
            <aside class="col-lg-4 profile-summary-col" aria-label="Ringkasan profil">
                <div class="profile-card profile-summary d-flex flex-column p-4">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="profile-avatar" aria-hidden="true">{{ mb_substr(\Illuminate\Support\Str::initials(auth()->user()->name, true), 0, 2) }}</div>
                        <div class="profile-identity">
                            <h2 class="h5 fw-bold mb-1 text-truncate">{{ auth()->user()->name }}</h2>
                            <div class="profile-email text-secondary" title="{{ auth()->user()->email }}">{{ auth()->user()->email }}</div>
                            <span class="badge rounded-pill soft-crimson mt-2">{{ $profile ? 'Profil tersimpan' : 'Profil belum lengkap' }}</span>
                        </div>
                    </div>
                    <div class="d-grid gap-2 mb-4" aria-live="polite">
                        <div class="profile-metric p-3">
                            <div class="small text-secondary"><i class="bi bi-person-heart me-2 text-primary"></i>BMI &amp; Status Tubuh</div>
                            <div class="fw-bold mt-1" id="profile-bmi">—</div>
                            <div class="small text-secondary" id="profile-bmi-status">Isi berat dan tinggi badan</div>
                        </div>
                        <div class="profile-metric p-3">
                            <div class="small text-secondary"><i class="bi bi-moon-stars me-2 text-primary"></i>Durasi Istirahat / Tidur</div>
                            <div class="fw-bold mt-1" id="profile-sleep-duration">—</div>
                        </div>
                        <div class="profile-metric p-3">
                            <div class="small text-secondary"><i class="bi bi-display me-2 text-primary"></i>Jam Kerja &amp; Layar</div>
                            <div class="fw-bold mt-1" id="profile-screen-duration">—</div>
                        </div>
                    </div>
                    <div class="profile-info small p-3 mt-auto">
                        <strong><i class="bi bi-shield-heart me-1"></i> Burnout Shield</strong>
                        <p class="mb-0 mt-1">VITA menggunakan kebiasaan ini untuk membantu merencanakan fokus, jeda, dan olahraga. Ringkasan ini bukan diagnosis medis.</p>
                    </div>
                </div>
            </aside>

            <div class="col-lg-8 profile-form-col">
                <form id="vita-profile-form" method="post" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')

                    <section class="profile-card p-3 p-lg-4 mb-3" aria-labelledby="profile-identity-heading">
                        <div class="d-flex gap-3 mb-3">
                            <span class="profile-icon"><i class="bi bi-person-vcard"></i></span>
                            <div><h2 class="h5 fw-bold mb-1" id="profile-identity-heading">Identitas &amp; Biometrik</h2><p class="small text-secondary mb-0">Informasi dasar untuk rekomendasi yang lebih personal.</p></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold" for="name">Nama</label>
                                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" maxlength="255" value="{{ old('name', auth()->user()->name) }}" autocomplete="name" required>
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold" for="age">Umur</label>
                                <div class="input-group">
                                    <input class="form-control @error('age') is-invalid @enderror" id="age" name="age" type="number" min="13" max="120" value="{{ old('age', $profile?->age) }}" required>
                                    <span class="input-group-text">tahun</span>
                                    @error('age') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            @php
                                $currentPhone = old('phone_number', auth()->user()->phone_number);
                                $isPhoneVerified = auth()->user()->phone_verified_at !== null && filled(auth()->user()->phone_number) && $currentPhone === auth()->user()->phone_number;
                            @endphp
                            <div class="col-12">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                    <label class="form-label fw-semibold mb-0" for="phone_number">
                                        Nomor Handphone / WhatsApp <span class="text-secondary fw-normal small">(Opsional)</span>
                                    </label>
                                    <span id="wa-status-badge"
                                          class="badge rounded-pill {{ $isPhoneVerified ? 'text-bg-success' : (filled($currentPhone) ? 'text-bg-warning' : 'd-none') }}">
                                        {{ $isPhoneVerified ? 'Terverifikasi' : 'Belum Diverifikasi' }}
                                    </span>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-whatsapp text-success"></i></span>
                                    <input class="form-control @error('phone_number') is-invalid @enderror"
                                           id="phone_number"
                                           name="phone_number"
                                           type="text"
                                           inputmode="tel"
                                           maxlength="25"
                                           placeholder="081234567890 atau 6281234567890"
                                           value="{{ $currentPhone }}">
                                    <button class="btn btn-outline-danger fw-semibold {{ (! $isPhoneVerified && filled($currentPhone)) ? '' : 'd-none' }}"
                                            type="button"
                                            id="wa-verify-btn">
                                        Verifikasi
                                    </button>
                                    @error('phone_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-text">Hubungkan nomor WhatsApp untuk menerima pengingat jadwal -30 menit dan mengobrol langsung dengan VITA AI via WhatsApp.</div>
                                <div class="small text-success fw-semibold mt-1 d-none" id="wa-inline-verified-msg">
                                    <i class="bi bi-check-circle-fill me-1"></i>Nomor WhatsApp berhasil diverifikasi.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="weight_kg">Berat badan</label>
                                <div class="input-group">
                                    <input class="form-control @error('weight_kg') is-invalid @enderror" id="weight_kg" name="weight_kg" type="number" min="20" max="300" step="0.01" value="{{ old('weight_kg', $profile?->weight_kg) }}" required>
                                    <span class="input-group-text">kg</span>
                                    @error('weight_kg') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="height_cm">Tinggi badan</label>
                                <div class="input-group">
                                    <input class="form-control @error('height_cm') is-invalid @enderror" id="height_cm" name="height_cm" type="number" min="100" max="250" step="0.01" value="{{ old('height_cm', $profile?->height_cm) }}" required>
                                    <span class="input-group-text">cm</span>
                                    @error('height_cm') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="profile-card p-3 p-lg-4 mb-3" aria-labelledby="profile-routine-heading">
                        <div class="d-flex gap-3 mb-3">
                            <span class="profile-icon"><i class="bi bi-clock-history"></i></span>
                            <div><h2 class="h5 fw-bold mb-1" id="profile-routine-heading">Jam Aktivitas, Screen Time &amp; Istirahat</h2><p class="small text-secondary mb-0">Bantu VITA memahami ritme aktivitas harianmu.</p></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-sm-6 col-xl-3">
                                <label class="form-label fw-semibold profile-routine-label" for="wake_time">Jam bangun</label>
                                <input class="form-control @error('wake_time') is-invalid @enderror" id="wake_time" name="wake_time" type="time" value="{{ old('wake_time', $profile?->wake_time ? substr($profile->wake_time, 0, 5) : '') }}" required>
                                @error('wake_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <label class="form-label fw-semibold profile-routine-label" for="sleep_time">Jam tidur</label>
                                <input class="form-control @error('sleep_time') is-invalid @enderror" id="sleep_time" name="sleep_time" type="time" value="{{ old('sleep_time', $profile?->sleep_time ? substr($profile->sleep_time, 0, 5) : '') }}" required>
                                @error('sleep_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <label class="form-label fw-semibold profile-routine-label" for="screen_start">Mulai Aktivitas</label>
                                <input class="form-control @error('screen_start') is-invalid @enderror" id="screen_start" name="screen_start" type="time" value="{{ old('screen_start', $profile?->screen_start ? substr($profile->screen_start, 0, 5) : '') }}" required>
                                @error('screen_start') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <label class="form-label fw-semibold profile-routine-label" for="screen_end">Selesai Aktivitas</label>
                                <input class="form-control @error('screen_end') is-invalid @enderror" id="screen_end" name="screen_end" type="time" value="{{ old('screen_end', $profile?->screen_end ? substr($profile->screen_end, 0, 5) : '') }}" required>
                                @error('screen_end') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="form-text mt-3">Rentang ini adalah jam fokus di depan layar pada hari kerja aktif. Durasi mendukung waktu melewati tengah malam dan bukan ukuran waktu layar aktif.</div>
                        @php
                            $selectedWorkDays = old('work_days_present')
                                ? old('work_days', [])
                                : old('work_days', $profile?->effectiveWorkDays() ?? \App\Models\HealthProfile::DEFAULT_WORK_DAYS);
                            $selectedWorkDays = is_array($selectedWorkDays) ? $selectedWorkDays : [];
                        @endphp
                        <fieldset class="mt-4">
                            <legend class="float-none w-100 form-label fs-6 fw-semibold">Hari Kerja</legend>
                            <input type="hidden" name="work_days_present" value="1">
                            <div class="d-flex flex-wrap gap-2">
                                @foreach (['Mon' => 'Senin', 'Tue' => 'Selasa', 'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu', 'Sun' => 'Minggu'] as $day => $label)
                                    <input class="btn-check" id="work-day-{{ $day }}" type="checkbox" name="work_days[]" value="{{ $day }}" @checked(in_array($day, $selectedWorkDays, true))>
                                    <label class="btn btn-sm rounded-pill profile-day" for="work-day-{{ $day }}">{{ $label }}</label>
                                @endforeach
                            </div>
                            <div class="form-text">Pilih hari kerja aktif; kosongkan jika tidak ada hari kerja tetap.</div>
                            @error('work_days') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            @error('work_days.*') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </fieldset>
                    </section>

                    <section class="profile-card p-3 p-lg-4 mb-3" aria-labelledby="profile-nutrition-heading">
                        <div class="d-flex gap-3 mb-3">
                            <span class="profile-icon"><i class="bi bi-cup-hot"></i></span>
                            <div><h2 class="h5 fw-bold mb-1" id="profile-nutrition-heading">Kebiasaan Makan &amp; Target Kesehatan</h2><p class="small text-secondary mb-0">Sesuaikan waktu makan dan tujuan keseharianmu.</p></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold" for="breakfast_time">Jam makan pagi</label>
                                <input class="form-control @error('breakfast_time') is-invalid @enderror" id="breakfast_time" name="breakfast_time" type="time" value="{{ old('breakfast_time', $profile?->breakfast_time ? substr($profile->breakfast_time, 0, 5) : '') }}" required>
                                @error('breakfast_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold" for="lunch_time">Jam makan siang</label>
                                <input class="form-control @error('lunch_time') is-invalid @enderror" id="lunch_time" name="lunch_time" type="time" value="{{ old('lunch_time', $profile?->lunch_time ? substr($profile->lunch_time, 0, 5) : '') }}" required>
                                @error('lunch_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold" for="dinner_time">Jam makan malam</label>
                                <input class="form-control @error('dinner_time') is-invalid @enderror" id="dinner_time" name="dinner_time" type="time" value="{{ old('dinner_time', $profile?->dinner_time ? substr($profile->dinner_time, 0, 5) : '') }}" required>
                                @error('dinner_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12" id="profile-late-dinner-warning" @if (($dinnerSleepGapMinutes ?? null) === null || $dinnerSleepGapMinutes <= 0 || $dinnerSleepGapMinutes > 120) hidden @endif>
                                <div class="alert alert-warning py-2 px-3 small mb-0 d-flex align-items-start gap-2" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
                                    <span>Jarak makan malam dan jam tidur terlalu dekat (±<strong data-gap-minutes>{{ $dinnerSleepGapMinutes ?? 0 }}</strong> menit). Beri jeda minimal 2 jam agar kualitas tidur dan pencernaan tetap optimal.</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="daily_food_budget">Budget makan harian (Rp)</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input class="form-control @error('daily_food_budget') is-invalid @enderror" id="daily_food_budget" name="daily_food_budget" type="number" min="10000" max="1000000" step="1000" value="{{ old('daily_food_budget', $profile?->daily_food_budget ?? 50000) }}" required>
                                    @error('daily_food_budget') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="fitness_goal">Target kebugaran</label>
                                <select class="form-select @error('fitness_goal') is-invalid @enderror" id="fitness_goal" name="fitness_goal" required>
                                    @foreach ([
                                        'weight_loss' => 'Menurunkan berat badan',
                                        'weight_gain' => 'Menaikkan berat badan',
                                        'maintenance' => 'Mempertahankan kondisi',
                                        'muscle_gain' => 'Meningkatkan massa otot',
                                        'burnout_recovery' => 'Pemulihan burnout',
                                    ] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('fitness_goal', $profile?->fitness_goal ?? 'burnout_recovery') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('fitness_goal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </section>

                    <div class="profile-card p-3 p-lg-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <p class="small text-secondary mb-0">Menyimpan profil juga menjalankan analisis AI menggunakan data profil.</p>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-light border px-4 py-2" type="reset">Reset Perubahan</button>
                            <button class="btn btn-primary px-4 py-2 fw-semibold" type="submit">Simpan Perubahan Profil</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="waOtpModal" tabindex="-1" aria-labelledby="waOtpModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header border-bottom-0 pb-1">
                    <div class="d-flex align-items-center gap-2">
                        <span class="profile-icon" style="width:2.25rem;height:2.25rem;font-size:1rem;">
                            <i class="bi bi-whatsapp text-success"></i>
                        </span>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="waOtpModalLabel">Verifikasi Nomor WhatsApp</h5>
                            <p class="small text-secondary mb-0">Kode 6 digit dikirim ke <strong id="wa-modal-phone">—</strong></p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body pt-3">
                    <div class="alert alert-danger py-2 px-3 small d-none" id="wa-otp-error" role="alert"></div>
                    <div class="alert alert-success py-2 px-3 small d-none" id="wa-otp-info" role="status"></div>

                    <label class="form-label fw-semibold small" for="wa-otp-input">Masukkan Kode OTP (6 Digit)</label>
                    <input type="text"
                           class="form-control form-control-lg text-center fw-bold"
                           id="wa-otp-input"
                           maxlength="6"
                           inputmode="numeric"
                           autocomplete="one-time-code"
                           placeholder="••••••"
                           style="letter-spacing: 0.45em; font-size: 1.35rem;">
                    <div class="d-flex align-items-center justify-content-between mt-3">
                        <span class="small text-secondary" id="wa-resend-timer">Kirim ulang tersedia dalam 60 detik</span>
                        <button type="button" class="btn btn-link btn-sm p-0 fw-semibold text-decoration-none d-none" id="wa-resend-btn">
                            Kirim Ulang Kode
                        </button>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary fw-semibold px-4" id="wa-confirm-otp-btn">Konfirmasi</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const phoneInput = document.getElementById('phone_number');
            const statusBadge = document.getElementById('wa-status-badge');
            const verifyBtn = document.getElementById('wa-verify-btn');
            const inlineVerifiedMsg = document.getElementById('wa-inline-verified-msg');
            const modalEl = document.getElementById('waOtpModal');
            if (!phoneInput || !verifyBtn || !modalEl) return;

            const modalPhone = document.getElementById('wa-modal-phone');
            const otpInput = document.getElementById('wa-otp-input');
            const otpError = document.getElementById('wa-otp-error');
            const otpInfo = document.getElementById('wa-otp-info');
            const resendTimer = document.getElementById('wa-resend-timer');
            const resendBtn = document.getElementById('wa-resend-btn');
            const confirmBtn = document.getElementById('wa-confirm-otp-btn');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            let verifiedPhone = @json($isPhoneVerified ? auth()->user()->phone_number : null);
            let countdownHandle = null;

            const normalizePhone = (value) => {
                const digits = (value || '').replace(/\D+/g, '');
                if (!digits) return '';
                if (digits.startsWith('0')) return '62' + digits.slice(1);
                if (digits.startsWith('8')) return '62' + digits;
                return digits;
            };

            const syncBadgeState = () => {
                const normalized = normalizePhone(phoneInput.value);
                inlineVerifiedMsg?.classList.add('d-none');

                if (!normalized) {
                    statusBadge.className = 'badge rounded-pill d-none';
                    verifyBtn.classList.add('d-none');
                    return;
                }

                if (verifiedPhone && normalized === verifiedPhone) {
                    statusBadge.className = 'badge rounded-pill text-bg-success';
                    statusBadge.textContent = 'Terverifikasi';
                    verifyBtn.classList.add('d-none');
                } else {
                    statusBadge.className = 'badge rounded-pill text-bg-warning';
                    statusBadge.textContent = 'Belum Diverifikasi';
                    verifyBtn.classList.remove('d-none');
                }
            };

            const startCountdown = () => {
                if (countdownHandle) clearInterval(countdownHandle);
                let seconds = 60;
                resendBtn.classList.add('d-none');
                resendTimer.classList.remove('d-none');
                resendTimer.textContent = `Kirim ulang tersedia dalam ${seconds} detik`;

                countdownHandle = setInterval(() => {
                    seconds -= 1;
                    if (seconds <= 0) {
                        clearInterval(countdownHandle);
                        countdownHandle = null;
                        resendTimer.classList.add('d-none');
                        resendBtn.classList.remove('d-none');
                    } else {
                        resendTimer.textContent = `Kirim ulang tersedia dalam ${seconds} detik`;
                    }
                }, 1000);
            };

            const showError = (msg) => {
                otpError.textContent = msg;
                otpError.classList.remove('d-none');
                otpInfo.classList.add('d-none');
            };

            const showInfo = (msg) => {
                otpInfo.textContent = msg;
                otpInfo.classList.remove('d-none');
                otpError.classList.add('d-none');
            };

            const requestOtp = async (openModal = true) => {
                verifyBtn.disabled = true;
                resendBtn.disabled = true;
                otpError.classList.add('d-none');

                try {
                    const response = await fetch(@json(route('profile.phone.send-otp')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ phone_number: phoneInput.value }),
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        const errMsg = data?.message || 'Gagal mengirim kode OTP.';
                        if (openModal) {
                            modalPhone.textContent = normalizePhone(phoneInput.value) || phoneInput.value;
                            window.bootstrap?.Modal.getOrCreateInstance(modalEl).show();
                        }
                        showError(errMsg);
                        return;
                    }

                    if (data.phone_number) {
                        phoneInput.value = data.phone_number;
                        modalPhone.textContent = data.phone_number;
                    }
                    verifiedPhone = null;
                    syncBadgeState();
                    otpInput.value = '';
                    showInfo(data.message || 'Kode OTP dikirim ke WhatsApp.');
                    startCountdown();

                    if (openModal) {
                        window.bootstrap?.Modal.getOrCreateInstance(modalEl).show();
                        setTimeout(() => otpInput.focus(), 250);
                    }
                } catch {
                    if (openModal) {
                        window.bootstrap?.Modal.getOrCreateInstance(modalEl).show();
                    }
                    showError('Terjadi gangguan jaringan saat mengirim OTP.');
                } finally {
                    verifyBtn.disabled = false;
                    resendBtn.disabled = false;
                }
            };

            phoneInput.addEventListener('input', syncBadgeState);
            verifyBtn.addEventListener('click', () => requestOtp(true));
            resendBtn.addEventListener('click', () => requestOtp(false));

            otpInput.addEventListener('input', () => {
                otpInput.value = otpInput.value.replace(/\D+/g, '').slice(0, 6);
            });

            confirmBtn.addEventListener('click', async () => {
                const otp = otpInput.value.trim();
                if (!/^\d{6}$/.test(otp)) {
                    showError('Masukkan 6 digit kode OTP.');
                    return;
                }

                confirmBtn.disabled = true;
                confirmBtn.textContent = 'Memeriksa...';

                try {
                    const response = await fetch(@json(route('profile.phone.verify-otp')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ otp }),
                    });

                    const data = await response.json();
                    if (!response.ok) {
                        showError(data?.message || 'Kode OTP salah atau sudah kedaluwarsa.');
                        return;
                    }

                    verifiedPhone = data.phone_number || normalizePhone(phoneInput.value);
                    syncBadgeState();
                    inlineVerifiedMsg?.classList.remove('d-none');
                    window.bootstrap?.Modal.getOrCreateInstance(modalEl).hide();
                } catch {
                    showError('Terjadi gangguan jaringan saat memverifikasi OTP.');
                } finally {
                    confirmBtn.disabled = false;
                    confirmBtn.textContent = 'Konfirmasi';
                }
            });
        });
    </script>
@endsection
