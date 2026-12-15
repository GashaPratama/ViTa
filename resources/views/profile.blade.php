@extends('layouts.app')

@section('title', 'Profil & Kebiasaan')

@section('content')
    <div class="mb-4">
        <div class="section-eyebrow">Personalisasi kesehatan</div>
        <h1 class="h2 fw-bold mb-1">Profil &amp; Kebiasaan</h1>
        <p class="text-secondary mb-0">Perbarui data yang digunakan VITA untuk menghitung insight dan menyiapkan rekomendasi.</p>
    </div>

    <form class="vita-card p-3 p-md-4 p-xl-5" method="post" action="{{ route('profile.update') }}">
        @csrf
        @method('PUT')

        <section class="mb-4">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-person-vcard text-primary me-2"></i>Identitas &amp; biometrik</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="name">Nama</label>
                    <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" maxlength="255" value="{{ old('name', auth()->user()->name) }}" autocomplete="name" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="age">Umur (tahun)</label>
                    <input class="form-control @error('age') is-invalid @enderror" id="age" name="age" type="number" min="13" max="120" value="{{ old('age', $profile?->age) }}" required>
                    @error('age') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="weight_kg">Berat badan (kg)</label>
                    <input class="form-control @error('weight_kg') is-invalid @enderror" id="weight_kg" name="weight_kg" type="number" min="20" max="300" step="0.01" value="{{ old('weight_kg', $profile?->weight_kg) }}" required>
                    @error('weight_kg') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="height_cm">Tinggi badan (cm)</label>
                    <input class="form-control @error('height_cm') is-invalid @enderror" id="height_cm" name="height_cm" type="number" min="100" max="250" step="0.01" value="{{ old('height_cm', $profile?->height_cm) }}" required>
                    @error('height_cm') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </section>

        <hr class="my-4">

        <section class="mb-4">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Jam kerja &amp; istirahat</h2>
            <div class="row g-3">
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label fw-semibold" for="wake_time">Jam bangun</label>
                    <input class="form-control @error('wake_time') is-invalid @enderror" id="wake_time" name="wake_time" type="time" value="{{ old('wake_time', $profile?->wake_time ? substr($profile->wake_time, 0, 5) : '') }}" required>
                    @error('wake_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label fw-semibold" for="sleep_time">Jam tidur</label>
                    <input class="form-control @error('sleep_time') is-invalid @enderror" id="sleep_time" name="sleep_time" type="time" value="{{ old('sleep_time', $profile?->sleep_time ? substr($profile->sleep_time, 0, 5) : '') }}" required>
                    @error('sleep_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label fw-semibold" for="screen_start">Mulai screen time</label>
                    <input class="form-control @error('screen_start') is-invalid @enderror" id="screen_start" name="screen_start" type="time" value="{{ old('screen_start', $profile?->screen_start ? substr($profile->screen_start, 0, 5) : '') }}" required>
                    @error('screen_start') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label fw-semibold" for="screen_end">Akhir screen time</label>
                    <input class="form-control @error('screen_end') is-invalid @enderror" id="screen_end" name="screen_end" type="time" value="{{ old('screen_end', $profile?->screen_end ? substr($profile->screen_end, 0, 5) : '') }}" required>
                    @error('screen_end') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="form-text mt-2">Rentang screen time dihitung dari waktu mulai sampai waktu akhir, termasuk jika melewati tengah malam.</div>
        </section>

        <hr class="my-4">

        <section class="mb-4">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-cup-hot text-primary me-2"></i>Kebiasaan makan &amp; target</h2>
            <div class="row g-3">
                <div class="col-sm-6 col-lg-4">
                    <label class="form-label fw-semibold" for="breakfast_time">Jam makan pagi</label>
                    <input class="form-control @error('breakfast_time') is-invalid @enderror" id="breakfast_time" name="breakfast_time" type="time" value="{{ old('breakfast_time', $profile?->breakfast_time ? substr($profile->breakfast_time, 0, 5) : '') }}" required>
                    @error('breakfast_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6 col-lg-4">
                    <label class="form-label fw-semibold" for="lunch_time">Jam makan siang</label>
                    <input class="form-control @error('lunch_time') is-invalid @enderror" id="lunch_time" name="lunch_time" type="time" value="{{ old('lunch_time', $profile?->lunch_time ? substr($profile->lunch_time, 0, 5) : '') }}" required>
                    @error('lunch_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6 col-lg-4">
                    <label class="form-label fw-semibold" for="dinner_time">Jam makan malam</label>
                    <input class="form-control @error('dinner_time') is-invalid @enderror" id="dinner_time" name="dinner_time" type="time" value="{{ old('dinner_time', $profile?->dinner_time ? substr($profile->dinner_time, 0, 5) : '') }}" required>
                    @error('dinner_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="daily_food_budget">Budget makan harian (Rp)</label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input class="form-control @error('daily_food_budget') is-invalid @enderror" id="daily_food_budget" name="daily_food_budget" type="number" min="10000" max="1000000" step="1000" value="{{ old('daily_food_budget', $profile?->daily_food_budget ?? 50000) }}" required>
                    </div>
                    @error('daily_food_budget') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="fitness_goal">Target kebugaran</label>
                    <select class="form-select @error('fitness_goal') is-invalid @enderror" id="fitness_goal" name="fitness_goal" required>
                        @foreach ([
                            'weight_loss' => 'Menurunkan berat badan',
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

        <div class="alert alert-light border small text-secondary">
            <i class="bi bi-info-circle text-primary me-2"></i>Data profil dipakai untuk rekomendasi kebiasaan umum dan tidak menggantikan saran tenaga kesehatan.
        </div>
        <div class="d-flex flex-wrap gap-2 justify-content-end">
            <a class="btn btn-light" href="{{ route('dashboard') }}">Batal</a>
            <button class="btn btn-primary px-4" type="submit"><i class="bi bi-stars me-2"></i>Simpan &amp; Analisis Ulang</button>
        </div>
    </form>
@endsection
