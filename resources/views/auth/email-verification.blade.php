@extends('layouts.app')

@section('title', 'Verifikasi Email')

@section('content')
    <section class="landing-hero min-vh-100 d-flex align-items-center">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-5">
                    <div class="vita-card p-4 p-md-5">
                        <div class="text-center mb-4">
                            <span class="kpi-icon"><i class="bi bi-envelope-check-fill"></i></span>
                            <div class="section-eyebrow mt-3">Satu langkah lagi</div>
                            <h1 class="h3 fw-bold mt-2">Verifikasi email</h1>
                            <p class="text-secondary small mb-0">
                                Masukkan kode 6 digit untuk <strong>{{ $user->email }}</strong>.
                                Kode berlaku selama 10 menit. Jika belum menerima kode, pilih Kirim ulang kode.
                            </p>
                        </div>

                        @if (session('status'))
                            <div class="alert alert-success" role="status">{{ session('status') }}</div>
                        @endif
                        @if (session('error'))
                            <div class="alert alert-warning" role="alert">{{ session('error') }}</div>
                        @endif
                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                        @endif

                        <form method="post" action="{{ route('email.verification.verify') }}">
                            @csrf
                            <div class="mb-4">
                                <label class="form-label fw-semibold" for="code">Kode verifikasi</label>
                                <input
                                    class="form-control form-control-lg text-center @error('code') is-invalid @enderror"
                                    id="code"
                                    name="code"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="one-time-code"
                                    pattern="[0-9]{6}"
                                    maxlength="6"
                                    required
                                    autofocus
                                >
                                @error('code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <button class="btn btn-primary btn-lg w-100" type="submit">
                                <i class="bi bi-shield-check me-2"></i>Verifikasi dan masuk
                            </button>
                        </form>

                        <form class="text-center mt-3" method="post" action="{{ route('email.verification.resend') }}">
                            @csrf
                            <button class="btn btn-link text-decoration-none" type="submit">Kirim ulang kode</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
