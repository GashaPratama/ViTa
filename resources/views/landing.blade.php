<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <title>VITA · AI Co-Pilot Aktivitas Harian &amp; Perisai Burnout</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --red: #E42313; --red-dark: #B91C1C; --ink: #0F172A; --muted: #64748B; --line: #E2E8F0; }
        html { scroll-behavior: smooth; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; color: var(--ink); background: #fff; }
        section[id] { scroll-margin-top: 5.5rem; }
        .landing-nav { background: rgba(255,255,255,.92); border-bottom: 1px solid rgba(226,232,240,.85); backdrop-filter: blur(12px); }
        .brand { color: var(--ink); font-size: 1.4rem; font-weight: 800; letter-spacing: -.05em; text-decoration: none; }
        .brand i { color: var(--red); }
        .landing-nav .nav-link { color: #475569; font-size: .84rem; font-weight: 700; }
        .landing-nav .nav-link:hover, .landing-nav .nav-link:focus-visible { color: var(--red); }
        .btn-vita { --bs-btn-color: #fff; --bs-btn-bg: var(--red); --bs-btn-border-color: var(--red); --bs-btn-hover-color: #fff; --bs-btn-hover-bg: var(--red-dark); --bs-btn-hover-border-color: var(--red-dark); --bs-btn-active-color: #fff; --bs-btn-active-bg: var(--red-dark); --bs-btn-active-border-color: var(--red-dark); border-radius: .85rem; font-weight: 700; }
        .btn-outline-vita { --bs-btn-color: var(--ink); --bs-btn-border-color: var(--line); --bs-btn-hover-color: var(--red); --bs-btn-hover-bg: #FEF2F2; --bs-btn-hover-border-color: #f2b5ae; border-radius: .85rem; font-weight: 700; }
        .landing-hero { position: relative; overflow: hidden; background: radial-gradient(circle at 86% 24%, rgba(228,35,19,.08) 0%, transparent 42%), linear-gradient(165deg, #ffffff 55%, #fff8f7 100%); }
        .hero-content { min-height: min(740px, calc(100vh - 76px)); }
        .eyebrow { color: var(--red); font-size: .72rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; }
        .hero-pill { display: inline-flex; align-items: center; gap: .5rem; border: 1px solid #FECACA; border-radius: 999px; background: #FEF2F2; color: var(--red); padding: .5rem .9rem; font-size: .74rem; font-weight: 800; }
        .hero-title { max-width: 680px; letter-spacing: -.05em; line-height: 1.12; }
        .hero-title span { color: var(--red); }
        .landing-copy { color: #526174; line-height: 1.75; }
        .hero-highlight { display: inline-flex; align-items: center; gap: .4rem; color: #334155; font-size: .78rem; font-weight: 700; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 999px; padding: .35rem .75rem; }
        .hero-highlight i { color: var(--red); }
        .showcase-wrap { position: relative; max-width: 520px; margin-inline: auto; }
        .showcase-wrap::before { content: ''; position: absolute; inset: 10% -5% -5% 8%; border-radius: 2.5rem; background: linear-gradient(135deg, #FEE2E2, #FFF3F0); transform: rotate(4deg); }
        .showcase { position: relative; border: 1px solid rgba(226,232,240,.95); border-radius: 1.5rem; background: rgba(255,255,255,.97); box-shadow: 0 24px 65px rgba(15,23,42,.11), 0 4px 16px rgba(228,35,19,.05); }
        .showcase-header-icon, .feature-icon { display: inline-grid; place-items: center; flex-shrink: 0; width: 2.85rem; height: 2.85rem; border-radius: .9rem; background: #FEF2F2; color: var(--red); font-size: 1.2rem; }
        .showcase-card { border: 1px solid #EDF1F5; border-radius: 1rem; background: #F8FAFC; }
        .showcase-label { color: var(--muted); font-size: .72rem; line-height: 1.45; }
        .showcase-reason { background: #FFF5F4; border: 1px solid #FEE4E0; border-radius: 1rem; }
        .section-slate { background: #F8FAFC; }
        .section-space { padding-block: 5.5rem; }
        .section-heading { max-width: 680px; letter-spacing: -.04em; line-height: 1.18; }
        .landing-card { height: 100%; background: #fff; border: 1px solid var(--line); border-radius: 1.15rem; transition: transform .2s ease, box-shadow .2s ease; }
        .landing-card:hover { transform: translateY(-4px); box-shadow: 0 16px 35px rgba(15,23,42,.07); }
        .landing-card p { color: var(--muted); font-size: .9rem; line-height: 1.7; }
        .step-number { color: var(--red); font-size: .78rem; font-weight: 800; letter-spacing: .08em; }
        .step-icon { display: grid; place-items: center; width: 3.4rem; height: 3.4rem; border: 1px solid #FECACA; border-radius: 1rem; background: #fff; color: var(--red); font-size: 1.3rem; }
        .step-connector { height: 1px; border-top: 1.5px dashed #F0B6B0; }
        .impact-card { overflow: hidden; border: 1px solid var(--line); border-radius: 1.5rem; background: linear-gradient(135deg, #ffffff 52%, #FFF5F4 100%); }
        .impact-item { border: 1px solid #F1E5E3; border-radius: 1rem; background: rgba(255,255,255,.9); }
        .cta-banner { border-radius: 1.5rem; background: linear-gradient(135deg, #E42313 0%, #B91C1C 100%); }
        .landing-footer { border-top: 1px solid var(--line); color: var(--muted); font-size: .82rem; }
        @media (min-width: 992px) {
            .step-content { position: relative; }
        }
        @media (max-width: 991.98px) { .hero-content { min-height: auto; } .section-space { padding-block: 4rem; } }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } .landing-card { transition: none; } }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg landing-nav sticky-top py-3" aria-label="Navigasi utama">
        <div class="container">
            <a class="brand" href="{{ route('home') }}"><i class="bi bi-heart-pulse-fill me-2" aria-hidden="true"></i>VITA</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav" aria-controls="landingNav" aria-expanded="false" aria-label="Buka navigasi"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="landingNav">
                <ul class="navbar-nav mx-auto gap-lg-3 py-3 py-lg-0">
                    <li class="nav-item"><a class="nav-link" href="#masalah">Tantangan</a></li>
                    <li class="nav-item"><a class="nav-link" href="#fitur">Fitur Utama</a></li>
                    <li class="nav-item"><a class="nav-link" href="#cara-kerja">Cara Kerja</a></li>
                    <li class="nav-item"><a class="nav-link" href="#ekonomi-digital">Untuk Siapa</a></li>
                </ul>
                <div class="d-flex flex-wrap gap-2">
                    @guest
                        <a class="btn btn-outline-vita px-3" href="{{ route('login') }}">Masuk</a>
                        <a class="btn btn-vita px-3" href="{{ route('register') }}">Mulai Gratis <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i></a>
                    @else
                        <a class="btn btn-vita px-3" href="{{ route('dashboard') }}">Buka Dashboard <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i></a>
                    @endguest
                </div>
            </div>
        </div>
    </nav>

    <main>
        <section class="landing-hero">
            <div class="container">
                <div class="row align-items-center g-5 hero-content py-5">
                    <div class="col-lg-6">
                        <div class="hero-pill mb-3"><i class="bi bi-stars" aria-hidden="true"></i> AI Co-Pilot Produktivitas &amp; Keseimbangan</div>
                        <h1 class="display-5 fw-bold hero-title mb-4">Atur Aktivitas Harian, Fokus &amp; <span>Pemulihan</span> Tanpa Burnout.</h1>
                        <p class="landing-copy lead mb-4">Satu workspace cerdas untuk mahasiswa dan pekerja digital. Bicara langsung lewat <strong>VITA Live Voice</strong> atau ketik lewat <strong>ViBOT</strong> untuk menyusun kuliah, kerja, olahraga, waktu santai, dan menu makan harian.</p>
                        <div class="d-flex flex-wrap gap-3">
                            <a class="btn btn-vita px-4 py-3" href="{{ auth()->check() ? route('dashboard') : route('register') }}">Mulai Sekarang <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a>
                            <a class="btn btn-outline-vita px-4 py-3" href="#fitur">Lihat Fitur VITA <i class="bi bi-arrow-down ms-2" aria-hidden="true"></i></a>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-4 pt-1">
                            <span class="hero-highlight"><i class="bi bi-mic-fill" aria-hidden="true"></i> VITA Live Voice</span>
                            <span class="hero-highlight"><i class="bi bi-chat-dots-fill" aria-hidden="true"></i> ViBOT Chat</span>
                            <span class="hero-highlight"><i class="bi bi-shield-check" aria-hidden="true"></i> Burnout Shield</span>
                            <span class="hero-highlight"><i class="bi bi-person-check-fill" aria-hidden="true"></i> Human-in-the-Loop</span>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="showcase-wrap">
                            <div class="showcase p-4">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <span class="showcase-header-icon"><i class="bi bi-heart-pulse-fill" aria-hidden="true"></i></span>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold">VITA Daily Command</div>
                                        <div class="showcase-label">Contoh visual · bukan data pengguna</div>
                                    </div>
                                    <span class="badge rounded-pill text-bg-light border text-secondary">SIMULASI</span>
                                </div>

                                <div class="showcase-card p-3 mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="small fw-semibold text-secondary">Keseimbangan Energi</span>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Aman · Energi Optimal</span>
                                            <span class="fw-bold small">34/100</span>
                                        </div>
                                    </div>
                                    <div class="progress mb-2" style="height: 6px;">
                                        <div class="progress-bar bg-success" style="width: 34%"></div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 small text-success fw-semibold">
                                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                                        <span>Burnout Shield Aktif · Melindungi jam istirahatmu</span>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-3 border rounded-4 p-2 px-3">
                                        <span class="badge rounded-pill" style="background:#E0E7FF;color:#3730A3;">Kuliah / Belajar</span>
                                        <div class="flex-grow-1">
                                            <div class="small fw-bold">Pengantar Sistem Informasi</div>
                                            <div class="showcase-label">Senin · 07:30 · Rutin Mingguan</div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-3 border rounded-4 p-2 px-3">
                                        <span class="badge rounded-pill" style="background:#DBEAFE;color:#1D4ED8;">Kerja / Fokus</span>
                                        <div class="flex-grow-1">
                                            <div class="small fw-bold">Live Coding &amp; Review PR</div>
                                            <div class="showcase-label">10:00–12:00 · 120 menit</div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-3 border rounded-4 p-2 px-3">
                                        <span class="badge rounded-pill" style="background:#F3E8FF;color:#6B21A8;">Istirahat / Santai</span>
                                        <div class="flex-grow-1">
                                            <div class="small fw-bold">Ngopi Santai</div>
                                            <div class="showcase-label">Minggu · 08:00 · 60 menit</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="showcase-reason p-3">
                                    <div class="small fw-bold text-danger mb-1"><i class="bi bi-stars me-1" aria-hidden="true"></i> Alasan Keputusan VITA</div>
                                    <div class="showcase-label">“Slot ditempatkan di dalam jam aktivitas harianmu, bebas bentrok jam makan, dan tetap memberi jeda pemulihan sebelum jam tidur.”</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="masalah" class="section-slate section-space">
            <div class="container">
                <div class="eyebrow mb-3">Kenali tantangannya</div>
                <h2 class="display-6 fw-bold section-heading mb-3">Produktif setiap hari, tanpa mengorbankan kesehatan.</h2>
                <p class="landing-copy mb-5">Jadwal kuliah, pekerjaan, dan target pribadi sering bertumpuk. Tanpa perencanaan yang sadar, ritme harian mudah berantakan.</p>
                <div class="row g-4">
                    <div class="col-md-4"><article class="landing-card p-4"><span class="feature-icon mb-3"><i class="bi bi-display" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-2">Kelelahan Layar &amp; Overwork</h3><p class="mb-0">Aktivitas di luar jam produktif yang menumpuk tanpa jeda pemulihan membuat energi cepat terkuras.</p></article></div>
                    <div class="col-md-4"><article class="landing-card p-4"><span class="feature-icon mb-3"><i class="bi bi-calendar-x" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-2">Aktivitas Terpecah-pecah</h3><p class="mb-0">Kuliah, kerja, olahraga, dan waktu santai sulit diatur jika berada di tempat dan pengingat yang terpisah.</p></article></div>
                    <div class="col-md-4"><article class="landing-card p-4"><span class="feature-icon mb-3"><i class="bi bi-moon-stars" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-2">Makan &amp; Tidur Terlewat</h3><p class="mb-0">Makan malam terlalu dekat dengan jam tidur atau anggaran makan tidak terencana sering mengganggu kualitas istirahat.</p></article></div>
                </div>
            </div>
        </section>

        <section id="fitur" class="section-space">
            <div class="container">
                <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-5">
                    <div>
                        <div class="eyebrow mb-2">Fitur Lengkap VITA</div>
                        <h2 class="display-6 fw-bold section-heading mb-0">Dirancang untuk ritme kuliah, kerja, dan istirahatmu.</h2>
                    </div>
                    <p class="landing-copy mb-0" style="max-width: 380px">Semua asisten AI, jadwal, dan kebiasaan sehat terhubung dalam satu sistem dengan kendali penuh di tanganmu.</p>
                </div>
                <div class="row g-4">
                    <div class="col-md-6 col-lg-4"><article class="landing-card p-4"><span class="feature-icon mb-3"><i class="bi bi-mic-fill" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-2">VITA Live Voice (Realtime)</h3><p class="mb-0">Interaksi suara dua arah via WebRTC dengan respons cepat, pemotongan bicara alami, dan kesadaran jam tidur WIB.</p></article></div>
                    <div class="col-md-6 col-lg-4"><article class="landing-card p-4"><span class="feature-icon mb-3"><i class="bi bi-chat-dots-fill" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-2">ViBOT Text Co-Pilot</h3><p class="mb-0">Ruang chat teks khusus untuk menyusun draf jadwal, menganalisis beban tugas, hingga memperbarui profil kesehatan.</p></article></div>
                    <div class="col-md-6 col-lg-4"><article class="landing-card p-4"><span class="feature-icon mb-3"><i class="bi bi-calendar2-week-fill" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-2">Aktivitas Harian Terpadu</h3><p class="mb-0">Satu halaman terpusat untuk <em>Kerja / Fokus</em>, <em>Kuliah / Belajar</em>, <em>Istirahat / Santai</em>, dan <em>Pribadi</em> beserta filter hari &amp; ekspor kalender.</p></article></div>
                    <div class="col-md-6 col-lg-4"><article class="landing-card p-4"><span class="feature-icon mb-3"><i class="bi bi-shield-check" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-2">Burnout Shield &amp; Pusat Persetujuan</h3><p class="mb-0">Peringatan saat jadwal di luar jam aktivitas dengan opsi pindah slot aman atau jeda pemulihan 15 menit, plus persetujuan <em>Human-in-the-Loop</em>.</p></article></div>
                    <div class="col-md-6 col-lg-4"><article class="landing-card p-4"><span class="feature-icon mb-3"><i class="bi bi-basket2-fill" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-2">Menu Makan Hemat &amp; Late Meal Guard</h3><p class="mb-0">Rekomendasi 3 menu harian sesuai anggaran dan target kebugaran, serta pengingat jika makan malam terlalu dekat dengan jam tidur.</p></article></div>
                    <div class="col-md-6 col-lg-4"><article class="landing-card p-4"><span class="feature-icon mb-3"><i class="bi bi-people-fill" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-2">Olahraga &amp; Tim Kerja</h3><p class="mb-0">Jadwal pemulihan fisik terukur serta ruang kolaborasi Tim Kerja dengan kode undangan untuk menyelaraskan ritme tim.</p></article></div>
                </div>
            </div>
        </section>

        <section id="cara-kerja" class="section-slate section-space">
            <div class="container">
                <div class="eyebrow mb-2">Cara Kerja</div>
                <h2 class="display-6 fw-bold section-heading mb-3">Tiga langkah sederhana menjaga ritme harian.</h2>
                <p class="landing-copy mb-5">Mulai dari pengaturan kebiasaan hingga eksekusi jadwal, semua tetap transparan dan mudah dikendalikan.</p>
                <div class="row g-4 steps-row">
                    <div class="col-lg-4"><div class="step-content"><div class="d-flex align-items-center gap-3 mb-3"><span class="step-icon flex-shrink-0"><i class="bi bi-sliders" aria-hidden="true"></i></span><span class="step-connector d-none d-lg-block flex-grow-1" aria-hidden="true"></span></div><div class="step-number mb-2">01 / ATUR PROFIL</div><h3 class="h5 fw-bold mb-2">Ritme, Jam Tidur &amp; Target</h3><p class="landing-copy mb-0">Isi jam bangun, jam tidur, jam aktivitas harian, anggaran makan, dan target kebugaran di Profil &amp; Kebiasaan.</p></div></div>
                    <div class="col-lg-4"><div class="step-content"><div class="d-flex align-items-center gap-3 mb-3"><span class="step-icon flex-shrink-0"><i class="bi bi-stars" aria-hidden="true"></i></span><span class="step-connector d-none d-lg-block flex-grow-1" aria-hidden="true"></span></div><div class="step-number mb-2">02 / PERINTAHKAN AI</div><h3 class="h5 fw-bold mb-2">Bicara ke VITA atau Ketik di ViBOT</h3><p class="landing-copy mb-0">Minta buat jadwal kuliah, blok kerja, olahraga, atau ubah agenda jadi rutin mingguan—VITA memeriksa bentrok &amp; menyertakan alasannya.</p></div></div>
                    <div class="col-lg-4"><div class="step-content"><div class="d-flex align-items-center gap-3 mb-3"><span class="step-icon flex-shrink-0"><i class="bi bi-check2-circle" aria-hidden="true"></i></span></div><div class="step-number mb-2">03 / KENDALI PENUH</div><h3 class="h5 fw-bold mb-2">Tinjau di Pusat Persetujuan</h3><p class="landing-copy mb-0">Setujui, ubah hari/jam, atau tolak draf sebelum masuk ke Aktivitas Harian dan Timeline Jadwal Terpadu.</p></div></div>
                </div>
            </div>
        </section>

        <section id="ekonomi-digital" class="section-space">
            <div class="container">
                <div class="impact-card p-4 p-md-5">
                    <div class="row g-5 align-items-center">
                        <div class="col-lg-6">
                            <div class="eyebrow mb-2">Inklusif untuk semua talenta</div>
                            <h2 class="display-6 fw-bold section-heading mb-3">Dari mahasiswa hingga pekerja remote.</h2>
                            <p class="landing-copy">Baik saat mengejar deadline proyek, menyusun jadwal kuliah, maupun menjaga kebugaran di sela kesibukan, VITA membantu menata hari secara realistis.</p>
                            <p class="landing-copy mb-0">Setiap metrik dan saran dirancang sebagai panduan kebugaran umum untuk membantu pengambilan keputusan—bukan diagnosis medis.</p>
                        </div>
                        <div class="col-lg-6">
                            <div class="d-grid gap-3">
                                <div class="impact-item d-flex gap-3 p-3"><span class="feature-icon"><i class="bi bi-mortarboard-fill" aria-hidden="true"></i></span><div><h3 class="h6 fw-bold mb-1">Mahasiswa &amp; Pembelajar</h3><p class="small text-secondary mb-0">Kelola jadwal mata kuliah rutin mingguan, tugas deadline, dan waktu istirahat dalam satu tampilan.</p></div></div>
                                <div class="impact-item d-flex gap-3 p-3"><span class="feature-icon"><i class="bi bi-laptop" aria-hidden="true"></i></span><div><h3 class="h6 fw-bold mb-1">Developer, Kreator &amp; Pekerja Digital</h3><p class="small text-secondary mb-0">Lindungi blok fokus dari overwork dengan Burnout Shield dan jeda pemulihan otomatis.</p></div></div>
                                <div class="impact-item d-flex gap-3 p-3"><span class="feature-icon"><i class="bi bi-shield-lock-fill" aria-hidden="true"></i></span><div><h3 class="h6 fw-bold mb-1">Transparan &amp; Kendali Manusia</h3><p class="small text-secondary mb-0">Jadwal baru masuk sebagai draf untuk ditinjau terlebih dahulu, dengan alasan keputusan AI yang jelas.</p></div></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="container pb-5">
            <div class="cta-banner text-white p-4 p-md-5">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-8">
                        <div class="small fw-bold text-uppercase opacity-75 mb-2">Mulai dengan VITA</div>
                        <h2 class="h2 fw-bold mb-2">Lebih fokus berkarya, tetap terjaga energinya.</h2>
                        <p class="mb-0 text-white-50">Masuk ke workspace VITA untuk menyusun Aktivitas Harian, menu makan, dan pemulihanmu hari ini.</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a class="btn btn-light fw-bold px-4 py-3" href="{{ auth()->check() ? route('dashboard') : route('login') }}">Masuk ke Workspace VITA <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="landing-footer py-4">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><strong class="text-dark">VITA</strong> — Virtual Intelligent Task &amp; Health Agent</span>
            <span>Panduan produktivitas &amp; kebugaran umum · Bukan diagnosis medis.</span>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('#landingNav a[href^="#"]').forEach((link) => {
            link.addEventListener('click', () => {
                const menu = document.getElementById('landingNav');
                if (!window.bootstrap) return;

                const closeMenu = () => bootstrap.Collapse.getOrCreateInstance(menu).hide();
                if (menu.classList.contains('collapsing')) {
                    menu.addEventListener('shown.bs.collapse', closeMenu, { once: true });
                } else if (menu.classList.contains('show')) {
                    closeMenu();
                }
            });
        });
    </script>
</body>
</html>
