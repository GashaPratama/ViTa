@extends('layouts.app')

@section('title', 'Reset Kata Sandi')

@section('content')
    <section class="landing-hero min-vh-100 d-flex align-items-center">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-5">
                    <div class="vita-card p-4 p-md-5">
                        <div class="text-center mb-4">
                            <span class="kpi-icon"><i class="bi bi-shield-lock-fill"></i></span>
                            <div class="section-eyebrow mt-3">Pulihkan akun</div>
                            <h1 class="h3 fw-bold mt-2">Reset kata sandi</h1>
                            <p class="text-secondary small mb-0">Masukkan kode yang dikirim ke {{ $email }}. Kode berlaku selama 15 menit.</p>
                        </div>

                        @if (session('status'))
                            <div class="alert alert-success" role="status">{{ session('status') }}</div>
                        @endif
                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                        @endif

                        <form method="post" action="{{ route('password.update') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="code">Kode Verifikasi 6-Digit</label>
                                <input class="form-control @error('code') is-invalid @enderror" id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus>
                                @error('code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="password">Kata Sandi Baru</label>
                                <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold" for="password_confirmation">Konfirmasi Kata Sandi Baru</label>
                                <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                            </div>
                            <button class="btn btn-primary btn-lg w-100" type="submit">Simpan Kata Sandi Baru</button>
                        </form>

                        <form class="text-center mt-3" method="post" action="{{ route('password.email') }}">
                            @csrf
                            <input type="hidden" name="email" value="{{ $email }}">
                            <button class="btn btn-link text-primary fw-semibold text-decoration-none" type="submit">Kirim Ulang Kode</button>
                        </form>
                        <p class="text-center small mb-0"><a class="text-primary text-decoration-none" href="{{ route('password.request') }}">Gunakan email lain</a></p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
