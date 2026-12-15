<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VITA · AI Co-Pilot Produktivitas</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --red: #E42313; --red-dark: #B91C1C; --ink: #0F172A; --muted: #64748B; --line: #E2E8F0; }
        html { scroll-behavior: smooth; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; color: var(--ink); background: #fff; }
        section[id] { scroll-margin-top: 6rem; }
        .landing-nav { background: rgba(255,255,255,.91); border-bottom: 1px solid rgba(226,232,240,.85); backdrop-filter: blur(12px); }
        .brand { color: var(--ink); font-size: 1.45rem; font-weight: 800; letter-spacing: -.05em; text-decoration: none; }
        .brand i { color: var(--red); }
        .landing-nav .nav-link { color: #475569; font-size: .83rem; font-weight: 700; }
        .landing-nav .nav-link:hover, .landing-nav .nav-link:focus-visible { color: var(--red); }
        .btn-vita { --bs-btn-color: #fff; --bs-btn-bg: var(--red); --bs-btn-border-color: var(--red); --bs-btn-hover-color: #fff; --bs-btn-hover-bg: var(--red-dark); --bs-btn-hover-border-color: var(--red-dark); --bs-btn-active-color: #fff; --bs-btn-active-bg: var(--red-dark); --bs-btn-active-border-color: var(--red-dark); border-radius: .8rem; font-weight: 700; }
        .btn-outline-vita { --bs-btn-color: var(--ink); --bs-btn-border-color: var(--line); --bs-btn-hover-color: var(--red); --bs-btn-hover-bg: #FEF2F2; --bs-btn-hover-border-color: #f2b5ae; border-radius: .8rem; font-weight: 700; }
        .landing-hero { position: relative; overflow: hidden; background: radial-gradient(circle at 85% 32%, #fff0ed 0, transparent 35%), linear-gradient(160deg, #fff 60%, #fff8f7 100%); }
        .hero-content { min-height: min(760px, calc(100vh - 76px)); }
        .eyebrow { color: var(--red); font-size: .7rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; }
        .hero-pill { display: inline-flex; align-items: center; gap: .5rem; border: 1px solid #FECACA; border-radius: 999px; background: #FEF2F2; color: var(--red); padding: .6rem .9rem; font-size: .72rem; font-weight: 800; }
        .hero-title { max-width: 720px; letter-spacing: -.065em; line-height: 1.13; }
        .hero-title span { color: var(--red); }
        .landing-copy { color: #526174; line-height: 1.8; }
        .hero-highlight { color: #475569; font-size: .75rem; font-weight: 700; }
        .hero-highlight i { color: var(--red); }
        .showcase-wrap { position: relative; max-width: 500px; margin-inline: auto; }
        .showcase-wrap::before { content: ''; position: absolute; inset: 12% -6% -5% 8%; border-radius: 3rem; background: linear-gradient(135deg,#FEE2E2,#fff1ed); transform: rotate(5deg); }
        .showcase { position: relative; border: 1px solid rgba(226,232,240,.9); border-radius: 1.5rem; background: rgba(255,255,255,.96); box-shadow: 0 24px 70px rgba(15,23,42,.12), 0 5px 16px rgba(228,35,19,.05); }
        .showcase-header-icon, .feature-icon { display: inline-grid; place-items: center; flex-shrink: 0; width: 3rem; height: 3rem; border-radius: 1rem; background: #FEF2F2; color: var(--red); font-size: 1.25rem; }
        .showcase-card { border: 1px solid #EDF1F5; border-radius: 1rem; background: #F8FAFC; }
        .showcase-label { color: var(--muted); font-size: .7rem; line-height: 1.5; }
        .showcase-ring { position: relative; width: 82px; height: 82px; flex-shrink: 0; }
        .showcase-ring svg { transform: rotate(-90deg); }
        .showcase-ring circle { fill: none; stroke-width: 8; }
        .showcase-ring span { position: absolute; inset: 0; display: grid; place-items: center; font-size: .9rem; font-weight: 800; }
        .schedule-dot { width: .55rem; height: .55rem; flex-shrink: 0; border-radius: 50%; background: var(--dot-color); }
        .showcase-reason { background: #FFF4F2; border: 1px solid #FEE4E0; border-radius: 1rem; }
        .section-slate { background: #F8FAFC; }
        .section-space { padding-block: 6rem; }
        .section-heading { max-width: 670px; letter-spacing: -.045em; line-height: 1.2; }
        .landing-card { height: 100%; background: #fff; border: 1px solid var(--line); border-radius: 16px; transition: transform .2s ease, box-shadow .2s ease; }
        .landing-card:hover { transform: translateY(-4px); box-shadow: 0 16px 35px rgba(15,23,42,.07); }
        .landing-card p { color: var(--muted); font-size: .9rem; line-height: 1.75; }
        .step-number { color: var(--red); font-size: .8rem; font-weight: 800; letter-spacing: .08em; }
        .step-icon { display: grid; place-items: center; width: 3.5rem; height: 3.5rem; border: 1px solid #FECACA; border-radius: 1rem; background: #fff; color: var(--red); font-size: 1.35rem; }
        .impact-card { overflow: hidden; border: 1px solid var(--line); border-radius: 1.5rem; background: linear-gradient(135deg,#fff 50%,#FFF4F2 100%); }
        .impact-item { border: 1px solid #F1E5E3; border-radius: 1rem; background: rgba(255,255,255,.85); }
        .cta-banner { border-radius: 1.5rem; background: linear-gradient(135deg,#E42313 0%,#B91C1C 100%); }
        .landing-footer { border-top: 1px solid var(--line); color: var(--muted); font-size: .8rem; }
        @media (min-width: 992px) {
            .steps-row { position: relative; }
            .steps-row::before { content: ''; position: absolute; top: 2rem; left: 12%; right: 12%; border-top: 1px dashed #F0B6B0; }
            .step-content { position: relative; }
        }
        @media (max-width: 991.98px) { .hero-content { min-height: auto; } .section-space { padding-block: 4.5rem; } }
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
                    <li class="nav-item"><a class="nav-link" href="#fitur">Fitur</a></li>
                    <li class="nav-item"><a class="nav-link" href="#cara-kerja">Cara Kerja</a></li>
                    <li class="nav-item"><a class="nav-link" href="#ekonomi-digital">Ekonomi Digital</a></li>
                </ul>
                <div class="d-flex flex-wrap gap-2">
                    @guest
                        <a class="btn btn-outline-vita px-3" href="{{ route('login') }}">Masuk</a>
                        <a class="btn btn-vita px-3" href="{{ route('register') }}">Mulai Gratis <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i></a>
                    @else
                        <a class="btn btn-vita px-3" href="{{ route('dashboard') }}">Dashboard <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i></a>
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
                        <div class="hero-pill mb-4"><i class="bi bi-stars" aria-hidden="true"></i> AI Co-Pilot untuk Talenta Ekonomi Digital</div>
                        <h1 class="display-5 fw-bold hero-title mb-4">Seimbangkan Deep Work &amp; <span>Pemulihan Fisik</span> Tanpa Burnout.</h1>
                        <p class="landing-copy lead mb-4">Atur prioritas tugas dengan tanggal dan jam deadline, rencanakan olahraga di sela aktivitas, dan tinjau alasan setiap draf. Dengan <em>Human-in-the-Loop</em>, keputusan jadwal baru tetap di tanganmu.</p>
                        <div class="d-flex flex-wrap gap-3">
                            <a class="btn btn-vita px-4 py-3" href="{{ auth()->check() ? route('dashboard') : route('register') }}">Coba VITA Sekarang <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a>
                            <a class="btn btn-outline-vita px-4 py-3" href="#cara-kerja">Pelajari Cara Kerja <i class="bi bi-arrow-down ms-2" aria-hidden="true"></i></a>
                        </div>
                        <div class="d-flex flex-wrap gap-3 gap-xl-4 mt-4 pt-2">
                            <span class="hero-highlight"><i class="bi bi-mic me-1" aria-hidden="true"></i> Voice-First “Hey VITA”</span>
                            <span class="hero-highlight"><i class="bi bi-stars me-1" aria-hidden="true"></i> Explainable AI</span>
                            <span class="hero-highlight"><i class="bi bi-calendar-check me-1" aria-hidden="true"></i> Pemeriksaan Bentrok</span>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="showcase-wrap">
                            <div class="showcase p-4 p-md-4">
                                <div class="d-flex align-items-center gap-3 mb-4">
                                    <span class="showcase-header-icon"><i class="bi bi-heart-pulse-fill" aria-hidden="true"></i></span>
                                    <div class="flex-grow-1"><div class="fw-bold">Ruang kerja VITA</div><div class="showcase-label">Contoh visual · bukan data pengguna</div></div>
                                    <span class="badge rounded-pill text-bg-light border text-secondary">SIMULASI</span>
                                </div>
                                <div class="showcase-card d-flex align-items-center justify-content-between gap-3 p-3 mb-3">
                                    <div><div class="showcase-label">Ilustrasi Indeks Kesiapan Energi</div><div class="fw-bold mt-1">Ritme kerja hari ini</div><div class="showcase-label mt-1">Contoh desain, bukan penilaian kesehatan.</div></div>
                                    <div class="showcase-ring" aria-label="Contoh visual: 88 persen">
                                        <svg viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="42" stroke="#FEE2E2"></circle><circle cx="50" cy="50" r="42" stroke="#E42313" stroke-linecap="round" pathLength="100" stroke-dasharray="88 100"></circle></svg>
                                        <span>88%</span>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-3 border rounded-4 p-3 mb-2">
                                    <span class="schedule-dot" style="--dot-color:#E42313"></span>
                                    <div class="flex-grow-1"><div class="small fw-bold">Pemulihan Fisik: Gym Fokus Back</div><div class="showcase-label">17:00–18:00 · Olahraga</div></div>
                                    <i class="bi bi-activity text-danger" aria-hidden="true"></i>
                                </div>
                                <div class="d-flex align-items-center gap-3 border rounded-4 p-3 mb-3">
                                    <span class="schedule-dot" style="--dot-color:#2563EB"></span>
                                    <div class="flex-grow-1"><div class="small fw-bold">Deep Work: Live Coding Alpro</div><div class="showcase-label">19:00–20:30 · Blok fokus</div></div>
                                    <i class="bi bi-laptop text-primary" aria-hidden="true"></i>
                                </div>
                                <div class="showcase-reason p-3"><div class="small fw-bold text-danger mb-1"><i class="bi bi-stars me-1" aria-hidden="true"></i> Alasan Keputusan VITA</div><div class="showcase-label">“Dijadwalkan sebelum deadline Kamis 10:30 dan bebas bentrok dengan sesi pemulihan sore.”</div></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="masalah" class="section-slate section-space">
            <div class="container">
                <div class="eyebrow mb-3">Kenali tantangannya</div>
                <h2 class="display-6 fw-bold section-heading mb-3">Produktif di era digital, tanpa melupakan diri sendiri.</h2>
                <p class="landing-copy mb-5">Deadline bergerak cepat. Menjaga ruang untuk fokus dan pemulihan sering kali jadi tantangan tersendiri.</p>
                <div class="row g-4">
                    <div class="col-md-4"><article class="landing-card p-4"><span class="feature-icon mb-4"><i class="bi bi-display" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-3">Kelelahan Layar</h3><p class="mb-0">Berjam-jam di depan layar dan deadline yang padat dapat membuat menjaga fokus terasa lebih sulit.</p></article></div>
                    <div class="col-md-4"><article class="landing-card p-4"><span class="feature-icon mb-4"><i class="bi bi-calendar-x" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-3">Jadwal Bertabrakan</h3><p class="mb-0">Kuliah, proyek, istirahat, dan olahraga perlu ruang dalam jadwal yang sama.</p></article></div>
                    <div class="col-md-4"><article class="landing-card p-4"><span class="feature-icon mb-4"><i class="bi bi-person-lock" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-3">AI Tanpa Kendali Manusia</h3><p class="mb-0">Keputusan otomatis tanpa alasan yang jelas membuat pengguna sulit memahami dan meninjau rencana.</p></article></div>
                </div>
            </div>
        </section>

        <section id="fitur" class="section-space">
            <div class="container">
                <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-5"><div><div class="eyebrow mb-3">Dirancang untuk ritmemu</div><h2 class="display-6 fw-bold section-heading mb-0">Satu co-pilot, lebih banyak ruang untuk fokus.</h2></div><p class="landing-copy mb-0" style="max-width: 360px">Alat yang membantu merencanakan pekerjaan dan pemulihan, dengan keputusan tetap di tanganmu.</p></div>
                <div class="row g-4">
                    <div class="col-md-6"><article class="landing-card p-4 p-lg-5"><span class="feature-icon mb-4"><i class="bi bi-calendar2-week" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-3">Manajemen Tugas &amp; Deadline Bertanggal</h3><p class="mb-0">Susun prioritas dengan mempertimbangkan tanggal, jam tenggat, dan estimasi durasi fokus.</p></article></div>
                    <div class="col-md-6"><article class="landing-card p-4 p-lg-5"><span class="feature-icon mb-4"><i class="bi bi-person-check" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-3">Pusat Persetujuan Human-in-the-Loop</h3><p class="mb-0">Tinjau dan setujui draf blok kerja atau olahraga baru sebelum masuk ke jadwal aktif.</p></article></div>
                    <div class="col-md-6"><article class="landing-card p-4 p-lg-5"><span class="feature-icon mb-4"><i class="bi bi-stars" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-3">Explainable AI</h3><p class="mb-0">Lihat alasan yang menyertai draf jadwal agar kamu dapat menilai pilihan waktu VITA.</p></article></div>
                    <div class="col-md-6"><article class="landing-card p-4 p-lg-5"><span class="feature-icon mb-4"><i class="bi bi-mic" aria-hidden="true"></i></span><h3 class="h5 fw-bold mb-3">Interaksi Suara &amp; Teks</h3><p class="mb-0">Aktifkan mikrofon untuk berbicara dengan “Hey VITA”, atau ketik perintah saat lebih nyaman. Ketersediaan suara bergantung pada browser.</p></article></div>
                </div>
            </div>
        </section>

        <section id="cara-kerja" class="section-slate section-space">
            <div class="container">
                <div class="eyebrow mb-3">Manusia + AI</div>
                <h2 class="display-6 fw-bold section-heading mb-3">Kolaborasi yang sederhana, kendali tetap milikmu.</h2>
                <p class="landing-copy mb-5">Dari rutinitas harian hingga rekomendasi yang siap ditinjau, VITA membantu di setiap langkah.</p>
                <div class="row g-4 steps-row">
                    <div class="col-lg-4"><div class="step-content"><span class="step-icon mb-4"><i class="bi bi-sliders" aria-hidden="true"></i></span><div class="step-number mb-2">01 / KENALI RITME</div><h3 class="h5 fw-bold mb-3">Input Target &amp; Ritme Pribadi</h3><p class="landing-copy mb-0">Atur jam tidur, jam layar, serta daftar tugas beserta tanggal dan jam deadline.</p></div></div>
                    <div class="col-lg-4"><div class="step-content"><span class="step-icon mb-4"><i class="bi bi-magic" aria-hidden="true"></i></span><div class="step-number mb-2">02 / RANCANG BERSAMA</div><h3 class="h5 fw-bold mb-3">VITA Rancang &amp; Jelaskan Draf</h3><p class="landing-copy mb-0">VITA mempertimbangkan jadwal yang diketahui untuk menyusun draf fokus dan pemulihan beserta alasannya.</p></div></div>
                    <div class="col-lg-4"><div class="step-content"><span class="step-icon mb-4"><i class="bi bi-check2-circle" aria-hidden="true"></i></span><div class="step-number mb-2">03 / ANDA MEMUTUSKAN</div><h3 class="h5 fw-bold mb-3">Anda Pegang Kendali Penuh</h3><p class="landing-copy mb-0">Setujui, revisi, atau tolak draf sebelum jadwal baru masuk ke agenda aktif.</p></div></div>
                </div>
            </div>
        </section>

        <section id="ekonomi-digital" class="section-space">
            <div class="container">
                <div class="impact-card p-4 p-md-5">
                    <div class="row g-5 align-items-center">
                        <div class="col-lg-6"><div class="eyebrow mb-3">Untuk ekosistem digital</div><h2 class="display-6 fw-bold section-heading mb-4">Produktivitas berkelanjutan dimulai dari talenta.</h2><p class="landing-copy">Developer, kreator, pekerja remote, dan mahasiswa IT membutuhkan ritme kerja yang bisa dijaga. VITA membantu mereka merencanakan fokus dan ruang pemulihan secara lebih sadar.</p><p class="landing-copy mb-0">Pendekatan ini juga membuka peluang pengembangan <strong>B2B2C Corporate &amp; Campus Wellness</strong> di masa depan.</p></div>
                        <div class="col-lg-6"><div class="d-grid gap-3">
                            <div class="impact-item d-flex gap-3 p-3"><span class="feature-icon"><i class="bi bi-shield-heart" aria-hidden="true"></i></span><div><h3 class="h6 fw-bold mb-1">Perhatian pada Overwork &amp; Burnout</h3><p class="small text-secondary mb-0">Bantu pengguna melihat beban dan merencanakan jeda; bukan diagnosis medis.</p></div></div>
                            <div class="impact-item d-flex gap-3 p-3"><span class="feature-icon"><i class="bi bi-geo-alt" aria-hidden="true"></i></span><div><h3 class="h6 fw-bold mb-1">Peluang Ruang Olahraga Lokal</h3><p class="small text-secondary mb-0">Potensi integrasi dengan ekosistem olahraga lokal sebagai pengembangan mendatang.</p></div></div>
                            <div class="impact-item d-flex gap-3 p-3"><span class="feature-icon"><i class="bi bi-person-check" aria-hidden="true"></i></span><div><h3 class="h6 fw-bold mb-1">Privasi &amp; Kendali Manusia</h3><p class="small text-secondary mb-0">Pengguna meninjau draf baru; data yang diperlukan dapat dikirim ke penyedia AI untuk analisis.</p></div></div>
                        </div></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="container pb-5">
            <div class="cta-banner text-white p-4 p-md-5">
                <div class="row g-4 align-items-center"><div class="col-lg-8"><div class="small fw-bold text-uppercase mb-2">Mulai dengan VITA</div><h2 class="h2 fw-bold mb-2">Ruang untuk fokus. Waktu untuk pulih.</h2><p class="mb-0 text-white">Rancang ritme kerja yang lebih seimbang bersama co-pilot AI-mu.</p></div><div class="col-lg-4 text-lg-end"><a class="btn btn-light fw-bold px-4 py-3" href="{{ auth()->check() ? route('dashboard') : route('login') }}">Masuk ke Workspace VITA <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a></div></div>
            </div>
        </section>
    </main>

    <footer class="landing-footer py-4"><div class="container d-flex flex-wrap justify-content-between align-items-center gap-2"><span><strong class="text-dark">VITA</strong> — Virtual Intelligent Task &amp; Health Agent</span><span>Manusia dan AI, bekerja lebih selaras.</span></div></footer>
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
