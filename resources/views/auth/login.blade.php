@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <section class="landing-hero min-vh-100 d-flex align-items-center">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-5">
                    <div class="vita-card p-4 p-md-5">
                        <div class="text-center mb-4">
                            <span class="kpi-icon"><i class="bi bi-person-lock"></i></span>
                            <div class="section-eyebrow mt-3">Selamat datang kembali</div>
                            <h1 class="h3 fw-bold mt-2">Masuk ke VITA</h1>
                            <p class="text-secondary small mb-0">Lanjutkan personalisasi kesehatan dan produktivitasmu.</p>
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                        @endif
                        @if (session('status'))
                            <div class="alert alert-success" role="status">{{ session('status') }}</div>
                        @endif

                        <form method="post" action="{{ route('login.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="email">Email</label>
                                <input
                                    class="form-control @error('email') is-invalid @enderror"
                                    id="email"
                                    name="email"
                                    type="email"
                                    value="{{ old('email') }}"
                                    autocomplete="username"
                                    required
                                    autofocus
                                >
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <label class="form-label fw-semibold" for="password">Kata sandi</label>
                                    <a class="small text-primary fw-semibold text-decoration-none" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                                </div>
                                <input
                                    class="form-control @error('password') is-invalid @enderror"
                                    id="password"
                                    name="password"
                                    type="password"
                                    autocomplete="current-password"
                                    required
                                >
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-check mb-4">
                                <input class="form-check-input" id="remember" name="remember" type="checkbox" value="1">
                                <label class="form-check-label small text-secondary" for="remember">Ingat saya</label>
                            </div>
                            <button class="btn btn-primary btn-lg w-100" type="submit">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
                            </button>
                        </form>

                        <p class="text-center small text-secondary mt-4 mb-0">
                            Belum punya akun?
                            <a class="fw-bold text-decoration-none" href="{{ route('register') }}">Daftar sekarang</a>
                        </p>
                    </div>
                    <div class="text-center mt-3">
                        <a class="small text-secondary text-decoration-none" href="{{ route('home') }}">
                            <i class="bi bi-arrow-left me-1"></i>Kembali ke halaman utama
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
