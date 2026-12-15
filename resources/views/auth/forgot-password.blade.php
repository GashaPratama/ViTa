@extends('layouts.app')

@section('title', 'Lupa Kata Sandi')

@section('content')
    <section class="landing-hero min-vh-100 d-flex align-items-center">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-5">
                    <div class="vita-card p-4 p-md-5">
                        <div class="text-center mb-4">
                            <span class="kpi-icon"><i class="bi bi-key-fill"></i></span>
                            <div class="section-eyebrow mt-3">Pulihkan akun</div>
                            <h1 class="h3 fw-bold mt-2">Lupa kata sandi?</h1>
                            <p class="text-secondary small mb-0">Masukkan email akun VITA untuk menerima kode reset.</p>
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                        @endif

                        <form method="post" action="{{ route('password.email') }}">
                            @csrf
                            <div class="mb-4">
                                <label class="form-label fw-semibold" for="email">Email</label>
                                <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required autofocus>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <button class="btn btn-primary btn-lg w-100" type="submit"><i class="bi bi-envelope me-2"></i>Kirim Kode Reset</button>
                        </form>

                        <p class="text-center small mt-4 mb-0"><a class="text-primary fw-semibold text-decoration-none" href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
