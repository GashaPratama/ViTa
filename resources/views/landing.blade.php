@extends('layouts.app')

@section('title', 'Agentic Health & Productivity Co-Pilot')

@section('content')
    <section class="landing-hero">
        <div class="container py-5">
            <div class="row align-items-center g-5 py-lg-5">
                <div class="col-lg-7">
                    <span class="badge rounded-pill text-bg-danger-subtle text-danger-emphasis px-3 py-2 mb-4">
                        <i class="bi bi-stars me-2"></i>Sukadi Sukada - Telkom Josjis
                    </span>
                    <div class="section-eyebrow mb-3">AI Co-Pilot Produktivitas &amp; Perisai Burnout untuk Talenta Ekonomi Digital</div>
                    <h1 class="display-3 fw-bold lh-sm mb-4">Teman kerja yang menjaga <span class="text-primary">ritme sehatmu.</span></h1>
                    <p class="lead text-secondary mb-4">
                        VITA membantu talenta digital mengatur fokus kerja, memperhatikan kelelahan layar, dan meninjau draf pemulihan fisik sebelum masuk ke jadwal.
                    </p>
                    <div>
                        <a class="btn btn-primary btn-lg px-4 py-3 shadow" href="{{ route('login') }}">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Masuk ke VITA
                        </a>
                    </div>
                    <div class="d-flex flex-wrap gap-4 mt-5 text-secondary small">
                        <span><i class="bi bi-shield-check text-primary me-2"></i>Persetujuan tetap di tanganmu</span>
                        <span><i class="bi bi-wallet2 text-primary me-2"></i>Menu sadar anggaran</span>
                    </div>
                </div>
                <div class="col-lg-5 d-flex justify-content-center">
                    <div class="hero-visual">
                        <div class="hero-orb"><i class="bi bi-heart-pulse-fill"></i></div>
                        <div class="vita-card bg-white p-3 shadow-sm d-none d-xl-block hero-floating-card hero-floating-card-left">
                            <div class="small text-secondary"><i class="bi bi-activity text-danger me-2"></i>Insight kesehatan</div>
                            <div class="fw-bold mt-1">Manusia + AI</div>
                        </div>
                        <div class="vita-card bg-white p-3 shadow-sm d-none d-xl-block hero-floating-card hero-floating-card-right">
                            <div class="small text-secondary"><i class="bi bi-check2-circle text-success me-2"></i>Persetujuan manusia</div>
                            <div class="fw-bold mt-1">Keputusan tetap milikmu</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row g-3 pt-4">
                <div class="col-md-4">
                    <div class="vita-card p-4 h-100">
                        <i class="bi bi-clipboard2-pulse text-primary fs-3"></i>
                        <h2 class="h6 fw-bold mt-3">Insight yang kontekstual</h2>
                        <p class="small text-secondary mb-0">Tool kesehatan menghitung metrik dari profil, bukan menebak data biometrik.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="vita-card p-4 h-100">
                        <i class="bi bi-currency-exchange text-primary fs-3"></i>
                        <h2 class="h6 fw-bold mt-3">Tetap sesuai budget</h2>
                        <p class="small text-secondary mb-0">Rencana sarapan, makan siang, dan malam dijaga agar total biaya tidak melampaui anggaran.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="vita-card p-4 h-100">
                        <i class="bi bi-person-check text-primary fs-3"></i>
                        <h2 class="h6 fw-bold mt-3">Human-in-the-loop</h2>
                        <p class="small text-secondary mb-0">Jadwal latihan hanya aktif setelah kamu menyetujui atau mengedit drafnya.</p>
                    </div>
                </div>
            </div>

        </div>
    </section>
@endsection
