@extends('layouts.app')

@section('title', 'Daftar Akun')

@section('content')
    <section class="landing-hero min-vh-100 d-flex align-items-center">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-5">
                    <div class="vita-card p-4 p-md-5">
                        <div class="text-center mb-4">
                            <span class="kpi-icon"><i class="bi bi-person-plus-fill"></i></span>
                            <div class="section-eyebrow mt-3">Mulai perjalanan sehat</div>
                            <h1 class="h3 fw-bold mt-2">Buat akun VITA</h1>
                            <p class="text-secondary small mb-0">Kode verifikasi akan dikirim ke email sebelum akun dapat digunakan.</p>
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                        @endif

                        <form method="post" action="{{ route('register.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="name">Nama lengkap</label>
                                <input
                                    class="form-control @error('name') is-invalid @enderror"
                                    id="name"
                                    name="name"
                                    type="text"
                                    value="{{ old('name') }}"
                                    autocomplete="name"
                                    maxlength="255"
                                    required
                                    autofocus
                                >
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="email">Email</label>
                                <input
                                    class="form-control @error('email') is-invalid @enderror"
                                    id="email"
                                    name="email"
                                    type="email"
                                    value="{{ old('email') }}"
                                    autocomplete="email"
                                    maxlength="255"
                                    required
                                >
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="password">Kata sandi</label>
                                <input
                                    class="form-control @error('password') is-invalid @enderror"
                                    id="password"
                                    name="password"
                                    type="password"
                                    autocomplete="new-password"
                                    required
                                >
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold" for="password_confirmation">Konfirmasi kata sandi</label>
                                <input
                                    class="form-control"
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    autocomplete="new-password"
                                    required
                                >
                            </div>
                            <button class="btn btn-primary btn-lg w-100" type="submit">
                                <i class="bi bi-envelope-check-fill me-2"></i>Daftar dan verifikasi email
                            </button>
                        </form>

                        <p class="text-center small text-secondary mt-4 mb-0">
                            Sudah punya akun?
                            <a class="fw-bold text-decoration-none" href="{{ route('login') }}">Masuk sekarang</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
