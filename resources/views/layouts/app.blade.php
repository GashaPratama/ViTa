<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <title>@yield('title', 'VITA') · Virtual Intelligent Task &amp; Health Agent</title>
    @auth
        <script>
            try {
                if (localStorage.getItem('vita_sidebar_collapsed') === 'true') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (error) {
                console.warn('Preferensi sidebar tidak dapat dibaca.', error);
            }
        </script>
    @endauth
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @auth
        <script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    @endauth
    <style>
        :root {
            --vita-red: #E42313;
            --vita-crimson: #B71C1C;
            --vita-light: #F8F9FA;
            --vita-card: #FFFFFF;
            --vita-slate: #1E293B;
            --vita-muted: #64748B;
            --vita-border: #E2E8F0;
            --bs-primary: var(--vita-red);
            --bs-primary-rgb: 228, 35, 19;
            --bs-body-color: var(--vita-slate);
            --bs-body-bg: var(--vita-light);
            --bs-border-color: var(--vita-border);
            --bs-link-color: var(--vita-red);
            --bs-link-hover-color: var(--vita-crimson);
            font-family: "Plus Jakarta Sans", sans-serif;
        }
        body { min-height: 100vh; background: var(--vita-light); color: var(--vita-slate); font-family: "Plus Jakarta Sans", sans-serif; }
        #vita-navigation-progress { position: fixed; top: 0; left: 0; z-index: 1100; width: 100%; height: 3px; overflow: hidden; background: #e4231326; }
        #vita-navigation-progress::before { content: ""; display: block; width: 40%; height: 100%; background: #E42313; animation: vita-progress 1s ease-in-out infinite; }
        #vita-navigation-progress[hidden] { display: none; }
        @keyframes vita-progress { from { transform: translateX(-100%); } to { transform: translateX(250%); } }
        .btn-primary { --bs-btn-bg: var(--vita-red); --bs-btn-border-color: var(--vita-red); --bs-btn-hover-bg: var(--vita-crimson); --bs-btn-hover-border-color: var(--vita-crimson); --bs-btn-active-bg: var(--vita-crimson); }
        .btn-outline-primary { --bs-btn-color: var(--vita-red); --bs-btn-border-color: var(--vita-red); --bs-btn-hover-bg: var(--vita-red); --bs-btn-hover-border-color: var(--vita-red); }
        .text-primary { color: var(--vita-red) !important; }
        .text-muted-vita { color: var(--vita-muted) !important; }
        .bg-vita-red { background-color: var(--vita-red) !important; }
        .sidebar {
            --bs-offcanvas-width: 260px;
            --bs-offcanvas-bg: #fff;
            --bs-offcanvas-border-color: var(--vita-border);
            background: var(--bs-offcanvas-bg);
            z-index: 1045;
        }
        .sidebar .offcanvas-header { display: flex; }
        .sidebar .offcanvas-body { flex: 1 1 auto; min-height: 0; overflow-y: auto; }
        .sidebar-brand { color: var(--vita-red); letter-spacing: .12em; font-weight: 800; }
        .sidebar-toggle { width: 1.75rem; height: 1.75rem; display: inline-flex; align-items: center; justify-content: center; padding: 0; border: 1px solid var(--vita-border); border-radius: 50%; background: white; color: #64748B; box-shadow: 0 2px 6px rgba(30, 41, 59, .08); }
        .sidebar-toggle:hover { background: #fff0ee; color: var(--vita-red); }
        .sidebar-toggle:focus-visible { outline: 2px solid var(--vita-red); outline-offset: 2px; }
        .sidebar-label { min-width: 0; transition: opacity .15s ease; }
        .sidebar-link { position: relative; display: flex; align-items: center; gap: .65rem; min-height: 2.75rem; color: #475569; border-radius: 10px; font-size: .9rem; font-weight: 650; }
        .sidebar-link:hover { color: var(--vita-red); background: #fff0ee; }
        .nav-pills .sidebar-link.active { color: white; background: var(--vita-red); }
        .sidebar-icon { width: 1.4rem; flex-shrink: 0; text-align: center; font-size: 1.08rem; }
        .sidebar-badge { flex-shrink: 0; background: var(--vita-red); color: white; }
        .nav-pills .sidebar-link.active .sidebar-badge { background: white; color: var(--vita-red); }
        .sidebar-account { display: flex; align-items: center; gap: .5rem; min-width: 0; padding: .65rem; border: 1px solid var(--vita-border); border-radius: .9rem; background: #f8f9fa; color: var(--vita-slate); text-decoration: none; }
        .sidebar-account:hover, .sidebar-account.active { border-color: #efb4ae; background: #fff0ee; color: var(--vita-crimson); }
        .sidebar-account-copy { min-width: 0; overflow: hidden; overflow-wrap: anywhere; line-height: 1.35; }
        .sidebar-footer-button { display: flex; align-items: center; gap: .5rem; }
        .app-main { min-width: 0; }
        .mobile-bar { background: white; border-bottom: 1px solid var(--vita-border); }
        .page-content { max-width: 1440px; }
        .vita-card { border: 1px solid var(--vita-border); border-radius: 1rem; background: var(--vita-card); box-shadow: 0 8px 24px rgba(30, 41, 59, .045); }
        .schedule-day-filter { width: 100%; }
        .schedule-day-filter-track { display: grid; grid-template-columns: repeat(9, minmax(0, 1fr)); gap: .45rem; width: 100%; }
        .schedule-day-chip { display: inline-flex; min-width: 0; min-height: 2.5rem; align-items: center; justify-content: center; gap: .45rem; padding: .48rem .55rem; border: 1px solid #E2E8F0; border-radius: .8rem; background: white; color: #64748B; font: inherit; font-size: .8rem; font-weight: 700; line-height: 1; white-space: nowrap; box-shadow: 0 1px 2px rgba(30, 41, 59, .025); transition: color .16s ease, background .16s ease, border-color .16s ease, box-shadow .16s ease; }
        .schedule-day-chip:hover { color: var(--vita-red); border-color: #F0BBB6; background: #FFF7F6; }
        .schedule-day-chip:focus-visible { outline: 3px solid #F7B8B2; outline-offset: 1px; }
        .schedule-day-chip.is-active { color: white; border-color: var(--vita-red); background: var(--vita-red); box-shadow: 0 5px 14px #e4231326; }
        .kpi-icon { width: 2.8rem; height: 2.8rem; display: inline-grid; place-items: center; border-radius: .9rem; color: var(--vita-red); background: #fff0ee; font-size: 1.2rem; }
        .kpi-value { color: var(--vita-slate); font-size: clamp(1.65rem, 3vw, 2.2rem); font-weight: 800; letter-spacing: -.05em; }
        .soft-crimson { color: var(--vita-crimson); background: #FCE8E8; }
        #vita-personalize-form { min-width: 0; max-width: 100%; }
        #vita-personalize-form .btn-primary { max-width: 100%; --bs-btn-disabled-bg: var(--vita-red); --bs-btn-disabled-border-color: var(--vita-red); }
        #vita-personalize-status:not(:empty) { padding: .75rem 1rem; border: 1px solid #F3E7E5; border-radius: .75rem; background: #FFF8F7; color: #536174; line-height: 1.5; overflow-wrap: anywhere; }
        #vita-personalize-status:empty { display: none; }
        .assistant-widget { position: fixed; right: 1.25rem; bottom: 1.25rem; display: flex; flex-direction: column; align-items: flex-end; gap: .75rem; z-index: 1035; }
        .assistant-panel { width: min(420px, calc(100vw - 2rem)); }
        .assistant-launcher { width: 3.75rem; height: 3.75rem; display: grid; place-items: center; border: 0; border-radius: 50%; color: white; background: linear-gradient(145deg, var(--vita-red), var(--vita-crimson)); box-shadow: 0 10px 24px #b71c1c50; font-size: 1.6rem; transition: transform .18s ease, box-shadow .18s ease; }
        .assistant-launcher:hover { transform: translateY(-2px); box-shadow: 0 14px 28px #b71c1c60; }
        .assistant-launcher:focus-visible { outline: 3px solid #f09289; outline-offset: 3px; }
        .assistant-shell { background: white; border: 1px solid #E8EAF0; border-radius: 1.4rem; overflow: hidden; box-shadow: 0 24px 70px rgba(30, 41, 59, .2), 0 4px 14px rgba(30, 41, 59, .06); }
        .assistant-heading { min-height: 82px; background: linear-gradient(135deg, #FFFFFF 0%, #FFF8F7 100%); color: var(--vita-slate); border-top: 4px solid var(--vita-red); border-bottom: 1px solid #F0E8E6; }
        .assistant-brand-icon { width: 2.75rem; height: 2.75rem; display: grid; place-items: center; flex-shrink: 0; border-radius: 1rem; color: white; background: linear-gradient(145deg, var(--vita-red), var(--vita-crimson)); box-shadow: 0 7px 16px #b71c1c30; font-size: 1.25rem; }
        .assistant-heading-copy { min-width: 0; flex: 1; }
        .assistant-title { font-size: .98rem; font-weight: 800; letter-spacing: -.025em; }
        .assistant-status { display: flex; align-items: center; gap: .4rem; min-width: 0; color: var(--vita-muted); font-size: .7rem; }
        .assistant-status-dot { width: .42rem; height: .42rem; flex-shrink: 0; border-radius: 50%; background: #22A06B; box-shadow: 0 0 0 3px #22a06b1c; }
        .assistant-status-text { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .assistant-controls { display: flex; align-items: center; gap: .4rem; }
        .assistant-control { display: inline-flex; width: 2.25rem; min-height: 2.25rem; align-items: center; justify-content: center; padding: 0; border: 1px solid #F0D8D5; border-radius: .75rem; background: white; color: var(--vita-red); font-size: .85rem; transition: background .18s ease, transform .18s ease; }
        .assistant-control:hover { background: #FFF1EF; transform: translateY(-1px); }
        .assistant-collapse { width: 2.25rem; padding: 0; border-color: var(--vita-border); color: #64748B; }
        .assistant-body { display: flex; flex-direction: column; gap: .75rem; max-height: min(62vh, 620px, calc(100dvh - 12rem)); overflow-y: auto; padding: 1rem; background: linear-gradient(180deg, #FFFCFB 0%, #FFFFFF 55%); }
        .assistant-voice-button { min-height: 2.8rem; border-radius: .9rem; background: linear-gradient(110deg, var(--vita-red), #C91E17); box-shadow: 0 7px 16px #e423132b; font-size: .82rem; font-weight: 750; }
        .assistant-voice-button:hover { background: linear-gradient(110deg, var(--vita-crimson), #A91515); transform: translateY(-1px); }
        .assistant-speech-warning { padding: .6rem .75rem; border: 1px solid #F3D28B; border-radius: .8rem; background: #FFF9E8; color: #795512; font-size: .68rem; line-height: 1.5; }
        .assistant-input-group .form-control { min-height: 2.8rem; padding-left: .9rem; border-color: #E5E7EB; border-radius: .85rem 0 0 .85rem; background: white; font-size: .78rem; box-shadow: none; }
        .assistant-input-group .form-control:focus { border-color: #F09289; box-shadow: 0 0 0 .2rem #e4231316; }
        .assistant-submit { width: 2.9rem; border-radius: 0 .85rem .85rem 0 !important; }
        .assistant-answer-card { min-height: 6rem; max-height: min(32vh, 300px); overflow-y: auto; padding: .85rem .9rem; border: 1px solid #ECEEF2; border-radius: .95rem; background: white; box-shadow: 0 4px 12px rgba(30, 41, 59, .035); }
        .assistant-answer-heading { display: flex; align-items: center; gap: .4rem; margin-bottom: .45rem; color: var(--vita-red); font-size: .68rem; font-weight: 800; letter-spacing: .025em; }
        .assistant-message { color: #344256; font-size: .76rem; line-height: 1.6; white-space: pre-wrap; overflow-wrap: anywhere; }
        .burnout-shield-dialog .modal-content { overflow: hidden; border: 0; border-radius: 1.25rem; box-shadow: 0 28px 80px rgba(15, 23, 42, .28); }
        .burnout-shield-dialog .modal-header { border-top: 5px solid var(--vita-red); border-bottom: 1px solid #f1f5f9; }
        .burnout-shield-icon { display: grid; width: 3rem; height: 3rem; place-items: center; flex-shrink: 0; border-radius: 1rem; color: var(--vita-red); background: #fff0ee; font-size: 1.35rem; }
        .burnout-shield-summary { border: 1px solid #fed7aa; border-radius: .9rem; background: #fff7ed; }
        .burnout-safe-slot { border: 1px solid #dbeafe; border-radius: .9rem; background: #eff6ff; }
        .landing-hero { min-height: calc(100vh - 92px); background: radial-gradient(circle at 82% 25%, #ffd8d3 0, transparent 30%), linear-gradient(135deg, #fff 0%, #fff8f7 65%, #fde9e6 100%); }
        .hero-visual { position: relative; display: grid; width: 100%; min-height: 20rem; place-items: center; }
        .hero-orb { width: 15rem; height: 15rem; display: grid; place-items: center; border-radius: 50%; color: white; background: linear-gradient(145deg, var(--vita-red), var(--vita-crimson)); box-shadow: 0 30px 70px #b71c1c30; font-size: 5rem; }
        .hero-floating-card { position: absolute; width: min(240px, 60%); z-index: 1; }
        .hero-floating-card-left { top: 0; left: 0; }
        .hero-floating-card-right { right: 0; bottom: 0; }
        .section-eyebrow { color: var(--vita-red); font-size: .75rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; }
        .table > :not(caption) > * > * { vertical-align: middle; }
        @media (max-width: 991.98px) {
            .schedule-day-filter-track { grid-template-columns: repeat(5, minmax(0, 1fr)); }
        }
        @media (min-width: 992px) {
            .sidebar.offcanvas-lg { position: fixed; inset: 0 auto 0 0; width: 260px; border-right: 1px solid var(--vita-border); background-color: var(--bs-offcanvas-bg) !important; visibility: visible; transform: none; transition: width .25s ease; }
            .sidebar-header { position: relative; z-index: 1; }
            .sidebar-toggle { position: absolute; top: 50%; right: 0; transform: translate(50%, -50%); }
            .app-main { margin-left: 260px; transition: margin-left .25s ease; }
            .sidebar-collapsed .sidebar.offcanvas-lg { width: 78px; }
            .sidebar-collapsed .app-main { margin-left: 78px; }
            .sidebar-collapsed .sidebar-header { justify-content: center; padding-inline: .5rem !important; }
            .sidebar-collapsed .sidebar-brand-icon { margin-right: 0 !important; }
            .sidebar-collapsed .sidebar-label { position: absolute; width: 0; overflow: hidden; opacity: 0; visibility: hidden; white-space: nowrap; }
            .sidebar-collapsed .sidebar .offcanvas-body { padding-inline: .75rem !important; }
            .sidebar-collapsed .sidebar-link, .sidebar-collapsed .sidebar-footer-button, .sidebar-collapsed .sidebar-account { justify-content: center; }
            .sidebar-collapsed .sidebar-account { padding: .3rem; }
            .sidebar-collapsed .sidebar-badge { position: absolute; top: 0; right: 0; font-size: .6rem; }
            .assistant-widget { right: 1.5rem; bottom: 1.5rem; }
        }
        @media (prefers-reduced-motion: reduce) {
            .sidebar.offcanvas-lg, .app-main, .sidebar-label { transition: none; }
            #vita-navigation-progress::before { width: 100%; animation: none; }
        }
        @media (max-width: 575.98px) {
            .schedule-day-filter-track { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .4rem; }
            .schedule-day-chip { min-height: 2.45rem; font-size: .78rem; }
            .assistant-widget { right: .6rem; bottom: .6rem; }
            .assistant-panel { width: min(420px, calc(100vw - 1.2rem)); }
            .hero-orb { width: 10rem; height: 10rem; font-size: 3.5rem; }
            .hero-visual { min-height: 11rem; }
            .assistant-heading { min-height: 74px; }
            .assistant-controls { gap: .3rem; }
            .assistant-body { padding: .85rem; }
        }
    </style>
    @stack('head')
</head>
<body>
@auth
    <div id="vita-navigation-progress" role="progressbar" aria-label="Memuat halaman" hidden></div>
    <div class="app-shell">
        <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="vitaSidebar" aria-labelledby="vitaSidebarLabel">
            <div class="sidebar-inner d-flex flex-column vh-100 sticky-top">
                <div class="offcanvas-header sidebar-header border-bottom px-3 py-3">
                    <a class="vita-nav-link sidebar-brand fs-4 text-decoration-none" href="{{ route('dashboard') }}" id="vitaSidebarLabel" title="VITA" aria-label="VITA">
                        <i class="bi bi-heart-pulse-fill sidebar-brand-icon me-2" aria-hidden="true"></i><span class="sidebar-label">VITA</span>
                    </a>
                    <button class="sidebar-toggle d-none d-lg-inline-flex" id="vita-sidebar-toggle" type="button" aria-controls="vitaSidebar" aria-expanded="true" aria-label="Sempitkan sidebar" title="Sempitkan sidebar">
                        <i class="bi bi-chevron-bar-left" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#vitaSidebar" aria-label="Tutup menu"></button>
                </div>
                <div class="offcanvas-body d-flex flex-column p-3">
                    <div class="sidebar-label small text-uppercase text-secondary fw-bold px-2 mb-2">Menu utama</div>
                    <nav id="vita-sidebar-nav" class="nav nav-pills flex-column gap-1" aria-label="Menu utama">
                        <a class="vita-nav-link nav-link sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" title="Dashboard" aria-label="Dashboard" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                            <i class="bi bi-grid-1x2-fill sidebar-icon" aria-hidden="true"></i><span class="sidebar-label flex-grow-1">Dashboard</span>
                        </a>
                        <a class="vita-nav-link nav-link sidebar-link {{ request()->routeIs('schedules.work', 'schedules.leisure') ? 'active' : '' }}" href="{{ route('schedules.work') }}" title="Aktivitas Harian" aria-label="Aktivitas Harian" @if (request()->routeIs('schedules.work', 'schedules.leisure')) aria-current="page" @endif>
                            <i class="bi bi-calendar2-week-fill sidebar-icon" aria-hidden="true"></i><span class="sidebar-label flex-grow-1">Aktivitas Harian</span>
                        </a>
                        <a class="vita-nav-link nav-link sidebar-link {{ request()->routeIs('schedules.sport') ? 'active' : '' }}" href="{{ route('schedules.sport') }}" title="Jadwal Olahraga" aria-label="Jadwal Olahraga" @if (request()->routeIs('schedules.sport')) aria-current="page" @endif>
                            <i class="bi bi-heart-pulse-fill sidebar-icon" aria-hidden="true"></i><span class="sidebar-label flex-grow-1">Jadwal Olahraga</span>
                        </a>
                        <a class="vita-nav-link nav-link sidebar-link {{ request()->routeIs('teams.*') ? 'active' : '' }}" href="{{ route('teams.index') }}" title="Tim Kerja" aria-label="Tim Kerja" @if (request()->routeIs('teams.*')) aria-current="page" @endif>
                            <i class="bi bi-people sidebar-icon" aria-hidden="true"></i><span class="sidebar-label flex-grow-1">Tim Kerja</span>
                        </a>
                        <a class="vita-nav-link nav-link sidebar-link {{ request()->routeIs('vibot.*') ? 'active' : '' }}" href="{{ route('vibot.index') }}" title="ViBOT" aria-label="ViBOT, ruang obrolan AI" @if (request()->routeIs('vibot.*')) aria-current="page" @endif>
                            <i class="bi bi-stars sidebar-icon" aria-hidden="true"></i><span class="sidebar-label flex-grow-1">ViBOT</span>
                        </a>
                        <a class="vita-nav-link nav-link sidebar-link {{ request()->routeIs('approvals.*', 'gym.*', 'gym-approvals.*') ? 'active' : '' }}" href="{{ route('approvals.index') }}" title="Pusat Persetujuan · {{ $pendingCount }} draf menunggu" aria-label="Pusat Persetujuan, {{ $pendingCount }} draf menunggu" @if (request()->routeIs('approvals.*', 'gym.*', 'gym-approvals.*')) aria-current="page" @endif>
                            <i class="bi bi-shield-check sidebar-icon" aria-hidden="true"></i><span class="sidebar-label flex-grow-1">Pusat Persetujuan</span>
                            <span id="sidebar-pending-badge" class="sidebar-badge badge rounded-pill">{{ $pendingCount }}</span>
                        </a>
                    </nav>

                    <div class="mt-auto pt-4">
                        <a class="vita-nav-link sidebar-account mb-2 {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}" title="Profil &amp; Kebiasaan · {{ auth()->user()->name }}" aria-label="Profil &amp; Kebiasaan, {{ auth()->user()->name }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif>
                            <span class="kpi-icon flex-shrink-0"><i class="bi bi-person-fill" aria-hidden="true"></i></span>
                            <span class="sidebar-label sidebar-account-copy">
                                <span class="d-block fw-bold">{{ auth()->user()->name }}</span>
                                <span class="d-block small text-secondary">Akun VITA</span>
                            </span>
                        </a>
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button class="btn btn-light text-secondary sidebar-footer-button w-100" type="submit" title="Keluar" aria-label="Keluar">
                                <i class="bi bi-box-arrow-left sidebar-icon" aria-hidden="true"></i><span class="sidebar-label">Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        <div class="app-main">
            <header class="mobile-bar d-lg-none sticky-top px-3 py-2">
                <div class="d-flex align-items-center justify-content-between">
                    <button class="btn btn-outline-secondary border-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#vitaSidebar" aria-controls="vitaSidebar" aria-label="Buka menu">
                        <i class="bi bi-list fs-3"></i>
                    </button>
                    <a class="vita-nav-link sidebar-brand fs-5 text-decoration-none" href="{{ route('dashboard') }}"><i class="bi bi-heart-pulse-fill me-1"></i>VITA</a>
                    <span id="mobile-pending-badge" class="badge rounded-pill text-bg-danger">{{ $pendingCount }}</span>
                </div>
            </header>
            <main class="container-fluid page-content px-3 px-md-4 px-xl-5 py-4 py-lg-5">
                <div id="vita-main-content">
                    @if (session('status'))
                        <div class="alert alert-success alert-dismissible fade show" role="status">
                            <i class="bi bi-check-circle-fill me-2"></i>{{ session('status') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                        </div>
                    @endif
                    @if (session('warning'))
                        <div class="alert alert-warning alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('warning') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-circle-fill me-2"></i>{{ $errors->first() }}</div>
                    @endif
                    @yield('content')
                </div>
            </main>
        </div>
        @include('partials.assistant')
    </div>
    <div class="modal fade" id="vitaConfirmModal" tabindex="-1" aria-labelledby="vitaConfirmTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
            <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
                <div class="modal-header border-0 px-4 pt-4 pb-2">
                    <div class="d-flex align-items-center gap-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width: 42px; height: 42px; background: rgba(228, 35, 19, 0.1); color: #E42313;">
                            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        </span>
                        <div>
                            <div class="section-eyebrow" style="font-size: 0.7rem;">Konfirmasi VITA</div>
                            <h2 class="modal-title h6 fw-bold mt-1 mb-0" id="vitaConfirmTitle">Konfirmasi Tindakan</h2>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body px-4 py-2">
                    <p class="small text-secondary mb-0" id="vitaConfirmMessage">Apakah kamu yakin ingin melanjutkan tindakan ini?</p>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-3 gap-2">
                    <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal" id="vitaConfirmCancel">Batal</button>
                    <button type="button" class="btn btn-primary px-3" id="vitaConfirmOk">Ya, Lanjutkan</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade burnout-shield-dialog" id="burnoutShieldModal" tabindex="-1" aria-labelledby="burnoutShieldModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header px-4 py-3">
                    <div class="d-flex align-items-center gap-3">
                        <span class="burnout-shield-icon"><i class="bi bi-shield-exclamation"></i></span>
                        <div><div class="section-eyebrow">Perlindungan VITA</div><h2 class="modal-title h5 fw-bold mt-1 mb-0" id="burnoutShieldModalTitle">Peringatan Burnout Shield</h2></div>
                    </div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body px-4 py-4">
                    <div class="burnout-shield-summary p-3 mb-3">
                        <div class="fw-bold" id="burnoutShieldScheduleTitle"></div>
                        <div class="small text-secondary mt-1" id="burnoutShieldScheduleMeta"></div>
                    </div>
                    <p class="mb-3" id="burnoutShieldMessage"></p>
                    <p class="small text-secondary mb-3" id="burnoutShieldVoiceStatus" role="status" aria-live="polite"></p>
                    <div class="burnout-safe-slot p-3">
                        <div class="small fw-bold text-primary mb-1"><i class="bi bi-calendar-check me-1"></i>Alternatif jam kerja aman</div>
                        <div id="burnoutShieldSuggestedSlot" class="fw-semibold"></div>
                    </div>
                </div>
                <div class="modal-footer d-block px-4 py-3">
                    <div class="row g-2 align-items-stretch">
                        <div class="col-md-4 d-flex flex-column">
                            <button class="btn btn-light border w-100" type="button" data-bs-dismiss="modal">Batalkan</button>
                            <div class="text-secondary text-center mt-1" style="font-size: 0.72rem; line-height: 1.35;">Menghindari beban tambahan &amp; menjaga energi istirahat</div>
                        </div>
                        <div class="col-md-4 d-flex flex-column">
                            <button class="btn btn-outline-dark w-100" id="burnoutShieldSuggested" type="button">Pindah ke Jam Kerja Aman</button>
                            <div class="text-secondary text-center mt-1" style="font-size: 0.72rem; line-height: 1.35;">Menjaga durasi tidur &amp; performa fokus esok hari</div>
                        </div>
                        <div class="col-md-4 d-flex flex-column">
                            <button class="btn btn-danger w-100" id="burnoutShieldForce" type="button"><i class="bi bi-shield-exclamation me-1"></i>Tetap Buat + Jeda 15 Menit</button>
                            <div class="text-secondary text-center mt-1" style="font-size: 0.72rem; line-height: 1.35;">Tetap dijadwalkan dengan jeda pemulihan mata &amp; stres</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div id="vita-notifications" class="position-fixed top-0 end-0 p-3" style="z-index: 1090" aria-live="polite"></div>
@else
    <nav class="navbar bg-white border-bottom">
        <div class="container py-1">
            <a class="sidebar-brand fs-4 text-decoration-none" href="{{ route('home') }}"><i class="bi bi-heart-pulse-fill me-2"></i>VITA</a>
            <span class="small text-secondary d-none d-sm-inline">Agentic Health &amp; Productivity Co-Pilot</span>
        </div>
    </nav>
    <main>
        @yield('content')
    </main>
@endauth

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@auth
    <script>
        let vitaRefreshSequence = 0;
        let vitaNavigationController = null;
        let vitaDisplayedUrl = window.location.href;
        let vitaDashboardChart = null;
        let vitaTimelineTimer = null;
        let vitaArchiveTimer = null;
        let vitaMealRequest = null;
        let vitaMealRetryTimer = null;
        const vitaMealFailures = new Set();

        function redirectToEmailVerification(response, result) {
            if (response.status !== 403 || result.verification_url !== @json(route('email.verification.form'))) return false;
            window.location.assign(result.verification_url);
            return true;
        }

        function initializeVitaDashboardChart() {
            if (vitaDashboardChart) {
                vitaDashboardChart.destroy();
                vitaDashboardChart = null;
            }
            const canvas = document.getElementById('vita-allocation-chart');
            if (!canvas) return;
            const fallback = document.getElementById('vita-chart-error');
            if (typeof window.Chart !== 'function') {
                console.error('Chart.js tidak dapat dimuat.');
                fallback.hidden = false;
                return;
            }
            try {
                vitaDashboardChart = new window.Chart(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: canvas.dataset.chartLabels
                            ? JSON.parse(canvas.dataset.chartLabels)
                            : Array.from(canvas.closest('article').querySelectorAll('[data-chart-label]'), (label) => label.textContent.trim()),
                        datasets: [{
                            data: canvas.dataset.values.split(',').map(Number),
                            backgroundColor: ['#1E293B', '#3B82F6', '#F59E0B', '#E42313', '#8B5CF6', '#0D9488', '#10B981', '#E2E8F0'],
                            borderWidth: 0,
                            hoverOffset: 4,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '72%',
                        plugins: { legend: { display: false } },
                    },
                });
            } catch (error) {
                console.error('Grafik alokasi tidak dapat ditampilkan.', error);
                fallback.hidden = false;
            }
        }

        function initializeVitaProfilePreview() {
            const form = document.getElementById('vita-profile-form');
            if (!form) return;

            const weight = Number(form.elements.weight_kg.value);
            const height = Number(form.elements.height_cm.value);
            const age = Number(form.elements.age.value);
            const bmiValue = document.getElementById('profile-bmi');
            const bmiStatus = document.getElementById('profile-bmi-status');
            if (weight > 0 && height > 0) {
                const bmi = weight / ((height / 100) ** 2);
                bmiValue.textContent = bmi.toFixed(1).replace('.', ',');
                bmiStatus.textContent = age < 18
                    ? (age > 0 ? 'Kategori dewasa tidak berlaku untuk usia di bawah 18 tahun' : 'Isi umur untuk melihat kategori')
                    : bmi < 18.5 ? 'Berat badan kurang'
                        : bmi < 25 ? 'Berat badan normal'
                            : bmi < 30 ? 'Berat badan berlebih' : 'Obesitas';
            } else {
                bmiValue.textContent = '—';
                bmiStatus.textContent = 'Isi berat dan tinggi badan';
            }

            const duration = (start, end) => {
                if (!start || !end) return '—';
                const [startHour, startMinute] = start.split(':').map(Number);
                const [endHour, endMinute] = end.split(':').map(Number);
                let minutes = (endHour * 60 + endMinute) - (startHour * 60 + startMinute);
                if (minutes < 0) minutes += 24 * 60;
                return (minutes / 60).toFixed(1).replace('.', ',') + ' Jam';
            };
            document.getElementById('profile-sleep-duration').textContent = duration(form.elements.sleep_time.value, form.elements.wake_time.value);
            const workDays = form.querySelectorAll('input[name="work_days[]"]:checked').length;
            document.getElementById('profile-screen-duration').textContent = `${duration(form.elements.screen_start.value, form.elements.screen_end.value)} · ${workDays} Hari/Minggu`;

            const dinnerWarning = document.getElementById('profile-late-dinner-warning');
            if (dinnerWarning) {
                const dinnerVal = form.elements.dinner_time?.value;
                const sleepVal = form.elements.sleep_time?.value;
                if (dinnerVal && sleepVal) {
                    const [dHour, dMinute] = dinnerVal.split(':').map(Number);
                    const [sHour, sMinute] = sleepVal.split(':').map(Number);
                    let gapMinutes = (sHour * 60 + sMinute) - (dHour * 60 + dMinute);
                    if (gapMinutes < 0) gapMinutes += 24 * 60;
                    const showWarning = gapMinutes > 0 && gapMinutes <= 120;
                    dinnerWarning.hidden = !showWarning;
                    if (showWarning) {
                        const gapTarget = dinnerWarning.querySelector('[data-gap-minutes]');
                        if (gapTarget) gapTarget.textContent = String(gapMinutes);
                    }
                } else {
                    dinnerWarning.hidden = true;
                }
            }
        }

        function updateVitaTimelineEvent(event, currentTime) {
            const manual = event.dataset.manual === 'true';
            const completed = event.dataset.completed === 'true';
            const past = Date.parse(event.dataset.startAt) < currentTime;
            const status = event.querySelector('[data-timeline-status]');
            event.querySelector('.dash-event-body').classList.toggle('is-routine-past', !manual && past);
            status.hidden = !completed && !past;
            status.className = `badge rounded-pill ${completed ? 'dash-status-done' : manual ? 'dash-status-overdue' : 'dash-status-past'}`;
            status.textContent = completed ? 'Sudah dilakukan ✓' : manual ? 'Terlewat' : 'Sudah terlewat';
            const actions = event.querySelector('[data-timeline-actions]');
            if (actions) {
                actions.hidden = completed;
                actions.querySelectorAll('[data-schedule-complete-action]').forEach((action) => {
                    action.hidden = manual && past;
                });
            }
        }

        function initializeVitaTimeline() {
            if (vitaTimelineTimer !== null) window.clearInterval(vitaTimelineTimer);
            vitaTimelineTimer = null;
            const timeline = document.querySelector('[data-vita-timeline]');
            if (!timeline) return;

            const serverNow = Date.parse(timeline.dataset.serverNow);
            const dayEnd = Date.parse(timeline.dataset.dayEnd);
            if (!Number.isFinite(serverNow) || !Number.isFinite(dayEnd)) {
                console.error('Waktu timeline VITA tidak valid.');
                showVitaNotification('Status waktu timeline tidak dapat diperbarui.', true);
                return;
            }
            const clientStart = Date.now();
            let refreshingDay = false;
            const update = () => {
                const currentTime = serverNow + Date.now() - clientStart;
                timeline.querySelectorAll('[data-timeline-event]').forEach((event) => updateVitaTimelineEvent(event, currentTime));
                if (currentTime >= dayEnd && !refreshingDay) {
                    refreshingDay = true;
                    refreshDynamicContainers().catch((error) => {
                        console.error('Timeline hari baru tidak dapat dimuat.', error);
                        showVitaNotification('Hari telah berganti, tetapi timeline belum diperbarui. Muat ulang halaman.', true);
                    });
                }
            };
            update();
            vitaTimelineTimer = window.setInterval(update, 1000);
        }

        function initializeVitaAutoArchive() {
            if (vitaArchiveTimer !== null) window.clearTimeout(vitaArchiveTimer);
            vitaArchiveTimer = null;
            const container = document.querySelector('[data-vita-auto-archive]');
            if (!container) return;
            const serverNow = Date.parse(container.dataset.serverNow);
            const dates = Array.from(container.querySelectorAll('[data-archive-at]'), (item) => Date.parse(item.dataset.archiveAt));
            if (!Number.isFinite(serverNow) || dates.some((date) => !Number.isFinite(date))) {
                console.error('Waktu pengarsipan jadwal tidak valid.');
                showVitaNotification('Waktu pengarsipan jadwal tidak dapat diperbarui.', true);
                return;
            }
            if (!dates.length) return;
            const delay = Math.min(2147483647, Math.max(1000, Math.min(...dates) - serverNow + 1000));
            vitaArchiveTimer = window.setTimeout(() => {
                refreshDynamicContainers().catch((error) => {
                    console.error('Riwayat jadwal tidak dapat diperbarui.', error);
                    showVitaNotification('Riwayat jadwal belum diperbarui. Muat ulang halaman.', true);
                });
            }, delay);
        }

        function applyVitaScheduleDayFilter(container, selectedDay) {
            const filter = container.querySelector('[data-schedule-day-filter]');
            if (!filter) return;
            const day = selectedDay === 'today' ? filter.dataset.todayDay : selectedDay;
            let visibleCount = 0;
            container.querySelectorAll('[data-schedule-card]').forEach((card) => {
                const visible = selectedDay === 'all' || card.dataset.day === day;
                card.hidden = false;
                card.classList.toggle('d-none', !visible);
                if (visible && !card.classList.contains('vita-cat-hidden')) visibleCount++;
            });
            filter.querySelectorAll('[data-schedule-filter-day]').forEach((button) => {
                const active = button.dataset.scheduleFilterDay === selectedDay;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', String(active));
            });
            const empty = container.querySelector('[data-schedule-filter-empty]');
            if (empty) {
                empty.hidden = false;
                empty.classList.toggle('d-none', visibleCount > 0);
            }
        }

        function initializeVitaScheduleDayFilters() {
            document.querySelectorAll('[data-schedule-day-container]').forEach((container) => {
                applyVitaScheduleDayFilter(container, 'today');
            });
        }

        function executeVitaPageScripts(page) {
            page.querySelectorAll('script[data-vita-page-script]').forEach((source) => {
                const script = document.createElement('script');
                script.textContent = source.textContent;
                document.body.append(script);
                script.remove();
            });
        }

        function initializeVitaDailyMeals() {
            const status = document.querySelector('[data-daily-meal-auto]');
            if (!status) return;
            if (vitaMealFailures.has(status.dataset.date)) {
                status.textContent = 'Menu otomatis belum berhasil dibuat. Muat ulang halaman untuk mencoba lagi.';
                return;
            }
            if (vitaMealRequest || vitaMealRetryTimer) return;

            vitaMealRequest = (async () => {
                const response = await fetch(status.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                });
                const result = await response.json();
                if (redirectToEmailVerification(response, result)) return;
                if (!response.ok) throw new Error(result.message || 'Menu otomatis belum berhasil dibuat.');
                if (result.status === 'in_progress') {
                    vitaMealRetryTimer = window.setTimeout(() => {
                        vitaMealRetryTimer = null;
                        initializeVitaDailyMeals();
                    }, 15000);
                    return;
                }
                if (!['available', 'missing_profile', 'date_changed'].includes(result.status)) {
                    throw new Error('Status menu otomatis tidak dikenal.');
                }
                if (document.querySelector('[data-daily-meal-auto]')) {
                    await refreshDynamicContainers();
                }
                const currentStatus = document.querySelector('[data-daily-meal-auto]');
                if (currentStatus && (result.status === 'date_changed' || currentStatus.dataset.date !== status.dataset.date)) {
                    window.setTimeout(initializeVitaDailyMeals, 0);
                } else if (currentStatus && result.status !== 'date_changed') {
                    throw new Error('Menu terbaru belum tersedia pada dashboard.');
                }
            })().catch((error) => {
                console.error('Menu harian otomatis gagal.', error);
                vitaMealFailures.add(status.dataset.date);
                const currentStatus = document.querySelector('[data-daily-meal-auto]');
                if (currentStatus?.dataset.date === status.dataset.date) {
                    currentStatus.textContent = 'Menu otomatis belum berhasil dibuat. Muat ulang halaman untuk mencoba lagi.';
                }
            }).finally(() => {
                vitaMealRequest = null;
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            initializeVitaDashboardChart();
            initializeVitaProfilePreview();
            initializeVitaTimeline();
            initializeVitaAutoArchive();
            initializeVitaScheduleDayFilters();
            initializeVitaDailyMeals();
        });
        document.addEventListener('click', (event) => {
            const catButton = event.target.closest('[data-cat-filter]');
            if (catButton) {
                const filterContainer = catButton.closest('#activityCategoryFilter');
                const container = catButton.closest('[data-schedule-day-container]');
                const selected = catButton.dataset.catFilter;
                if (filterContainer) {
                    filterContainer.querySelectorAll('[data-cat-filter]').forEach((btn) => {
                        const isActive = btn.dataset.catFilter === selected;
                        btn.classList.toggle('bg-white', isActive);
                        btn.classList.toggle('text-dark', isActive);
                        btn.classList.toggle('shadow-sm', isActive);
                        btn.classList.toggle('fw-semibold', isActive);
                        btn.classList.toggle('bg-transparent', !isActive);
                        btn.classList.toggle('text-secondary', !isActive);
                        btn.setAttribute('aria-pressed', String(isActive));
                    });
                }
                if (container) {
                    let visibleCount = 0;
                    container.querySelectorAll('[data-activity-category]').forEach((card) => {
                        const matches = selected === 'all' || card.dataset.activityCategory === selected;
                        card.classList.toggle('vita-cat-hidden', !matches);
                        if (matches && !card.classList.contains('d-none')) visibleCount++;
                    });
                    const empty = container.querySelector('[data-schedule-filter-empty]');
                    if (empty) {
                        empty.hidden = false;
                        empty.classList.toggle('d-none', visibleCount > 0);
                    }
                }
                return;
            }
            const button = event.target.closest('[data-schedule-filter-day]');
            if (!button) return;
            const container = button.closest('[data-schedule-day-container]');
            if (container) applyVitaScheduleDayFilter(container, button.dataset.scheduleFilterDay);
        });
        ['input', 'change'].forEach((eventName) => {
            document.addEventListener(eventName, (event) => {
                if (event.target.form?.id === 'vita-profile-form') initializeVitaProfilePreview();
            });
        });
        document.addEventListener('reset', (event) => {
            if (event.target.id === 'vita-profile-form') window.setTimeout(initializeVitaProfilePreview, 0);
        });

        async function navigateToVitaPage(url, pushState = true) {
            const target = new URL(url, window.location.href);
            if (target.origin !== window.location.origin) {
                showVitaNotification('Halaman tujuan harus berada di aplikasi VITA.', true);
                return false;
            }

            vitaNavigationController?.abort();
            const controller = new AbortController();
            vitaNavigationController = controller;
            ++vitaRefreshSequence;
            const progress = document.getElementById('vita-navigation-progress');
            progress.hidden = false;

            try {
                const response = await fetch(target.href, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    cache: 'no-store',
                    signal: controller.signal,
                });
                if (!response.ok) throw new Error('Halaman tujuan tidak dapat dimuat.');
                const finalUrl = new URL(response.url || target.href);
                if (finalUrl.origin !== window.location.origin) throw new Error('Halaman tujuan tidak tersedia.');
                if (response.redirected && [
                    new URL(@json(route('email.verification.form'))).pathname,
                    new URL(@json(route('login'))).pathname,
                ].includes(finalUrl.pathname)) {
                    window.location.assign(finalUrl.href);
                    return false;
                }

                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const currentMain = document.getElementById('vita-main-content');
                const nextMain = page.getElementById('vita-main-content');
                const currentNav = document.getElementById('vita-sidebar-nav');
                const nextNav = page.getElementById('vita-sidebar-nav');
                const currentAccount = document.querySelector('.sidebar-account');
                const nextAccount = page.querySelector('.sidebar-account');
                const mobileBadge = document.getElementById('mobile-pending-badge');
                const nextMobileBadge = page.getElementById('mobile-pending-badge');
                if (!currentMain || !nextMain || !currentNav || !nextNav || !currentAccount || !nextAccount
                    || !mobileBadge || !nextMobileBadge || !page.getElementById('sidebar-pending-badge')) {
                    throw new Error('Konten halaman tidak tersedia. Periksa sesi Anda dan coba lagi.');
                }
                if (controller.signal.aborted) return false;

                const openModal = currentMain.querySelector('.modal.show');
                const modal = openModal && window.bootstrap?.Modal.getInstance(openModal);
                if (modal) {
                    await new Promise((resolve) => {
                        const hideModal = () => modal.hide();
                        openModal.addEventListener('shown.bs.modal', hideModal, { once: true });
                        openModal.addEventListener('hidden.bs.modal', () => {
                            openModal.removeEventListener('shown.bs.modal', hideModal);
                            resolve();
                        }, { once: true });
                        modal.hide();
                    });
                }
                if (controller.signal.aborted) return false;

                ++vitaRefreshSequence;
                if (pushState) {
                    window.history.pushState({ url: finalUrl.href }, '', finalUrl.href);
                } else if (finalUrl.href !== window.location.href) {
                    window.history.replaceState({ url: finalUrl.href }, '', finalUrl.href);
                }
                window.vibotPageEvents?.abort();
                currentMain.replaceChildren(...nextMain.childNodes);
                initializeVitaDashboardChart();
                initializeVitaProfilePreview();
                initializeVitaTimeline();
                initializeVitaAutoArchive();
                initializeVitaScheduleDayFilters();
                executeVitaPageScripts(page);
                initializeVitaDailyMeals();
                currentNav.replaceChildren(...nextNav.childNodes);
                currentAccount.replaceWith(nextAccount);
                mobileBadge.innerHTML = nextMobileBadge.innerHTML;
                document.title = page.title;
                vitaDisplayedUrl = finalUrl.href;
                window.minimizeVitaAssistantOnVibot?.();
                window.bootstrap?.Offcanvas.getInstance(document.getElementById('vitaSidebar'))?.hide();
                if (pushState) window.scrollTo(0, 0);

                return true;
            } catch (error) {
                if (error.name === 'AbortError' || controller.signal.aborted) return false;
                console.error('Navigasi VITA gagal.', error);
                if (!pushState) window.history.replaceState({ url: vitaDisplayedUrl }, '', vitaDisplayedUrl);
                showVitaNotification(error.message || 'Halaman tujuan tidak dapat dimuat.', true);
                return false;
            } finally {
                if (vitaNavigationController === controller) {
                    vitaNavigationController = null;
                    progress.hidden = true;
                }
            }
        }

        document.addEventListener('click', (event) => {
            const link = event.target.closest('a.vita-nav-link');
            if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey
                || event.shiftKey || event.altKey || link.hasAttribute('download')
                || (link.target && link.target !== '_self')) return;
            const target = new URL(link.href, window.location.href);
            if (target.origin !== window.location.origin) return;
            event.preventDefault();
            navigateToVitaPage(target.href);
        });

        window.addEventListener('popstate', () => {
            navigateToVitaPage(window.location.href, false);
        });

        async function refreshDynamicContainers() {
            const sequence = ++vitaRefreshSequence;
            const response = await fetch(window.location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            if (!response.ok) throw new Error('Halaman terbaru tidak dapat dimuat.');

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const currentMain = document.getElementById('vita-main-content');
            const nextMain = page.getElementById('vita-main-content');
            const currentBadge = document.getElementById('sidebar-pending-badge');
            const nextBadge = page.getElementById('sidebar-pending-badge');
            const currentMobileBadge = document.getElementById('mobile-pending-badge');
            const nextMobileBadge = page.getElementById('mobile-pending-badge');
            if (!currentMain || !nextMain || !currentBadge || !nextBadge || !currentMobileBadge || !nextMobileBadge) {
                throw new Error('Konten terbaru tidak tersedia. Periksa sesi Anda dan muat ulang halaman.');
            }
            if (sequence !== vitaRefreshSequence) return;

            const focusedId = currentMain.contains(document.activeElement) ? document.activeElement.id : null;
            const timelineScrollTop = currentMain.querySelector('.dash-timeline-scroll')?.scrollTop ?? 0;
            currentMain.querySelectorAll('input[id], textarea[id], select[id]').forEach((input) => {
                const nextInput = page.getElementById(input.id);
                if (!nextInput || !nextMain.contains(nextInput) || input.type === 'file') return;

                if (input.type === 'checkbox' || input.type === 'radio') {
                    if (input.checked !== input.defaultChecked) nextInput.checked = input.checked;
                } else if (input.tagName === 'SELECT') {
                    const defaultOption = Array.from(input.options).find((option) => option.defaultSelected) || input.options[0];
                    if (defaultOption && input.value !== defaultOption.value) nextInput.value = input.value;
                } else if (input.value !== input.defaultValue) {
                    nextInput.value = input.value;
                }
            });
            const openModals = Array.from(currentMain.querySelectorAll('.modal.show'));
            currentMain.replaceChildren(...nextMain.childNodes);
            initializeVitaDashboardChart();
            initializeVitaProfilePreview();
            initializeVitaTimeline();
            initializeVitaAutoArchive();
            initializeVitaScheduleDayFilters();
            executeVitaPageScripts(page);
            initializeVitaDailyMeals();
            window.requestAnimationFrame(() => {
                const donut = document.getElementById('donutAllocationCard');
                const timelineCard = document.getElementById('timelineScheduleCard');
                if (donut && timelineCard) {
                    timelineCard.style.height = window.innerWidth >= 1200 ? `${donut.offsetHeight}px` : 'auto';
                }
            });
            const refreshedTimeline = currentMain.querySelector('.dash-timeline-scroll');
            if (refreshedTimeline) refreshedTimeline.scrollTop = timelineScrollTop;
            openModals.forEach((modal) => {
                const replacement = document.getElementById(modal.id);
                if (replacement && currentMain.contains(replacement)) {
                    replacement.replaceWith(modal);
                } else {
                    currentMain.append(modal);
                }
            });
            if (focusedId) document.getElementById(focusedId)?.focus({ preventScroll: true });

            currentBadge.innerHTML = nextBadge.innerHTML;
            currentMobileBadge.innerHTML = nextMobileBadge.innerHTML;
            const approvalLink = currentBadge.closest('a');
            if (approvalLink) {
                approvalLink.title = `Pusat Persetujuan · ${currentBadge.textContent.trim()} draf menunggu`;
                approvalLink.setAttribute('aria-label', `Pusat Persetujuan, ${currentBadge.textContent.trim()} draf menunggu`);
            }
        }

        function showVitaNotification(message, isError = false) {
            const alert = document.createElement('div');
            alert.className = `alert ${isError ? 'alert-danger' : 'alert-success'} shadow`;
            alert.setAttribute('role', isError ? 'alert' : 'status');
            alert.textContent = message;
            document.getElementById('vita-notifications').append(alert);
            window.setTimeout(() => alert.remove(), 3000);
        }

        window.vitaConfirm = ({ title = 'Konfirmasi Tindakan', message = 'Apakah kamu yakin?', confirmText = 'Ya, Lanjutkan' } = {}) => {
            const modalEl = document.getElementById('vitaConfirmModal');
            if (!modalEl || typeof bootstrap === 'undefined') {
                return Promise.resolve(window.confirm(message));
            }
            const titleEl = document.getElementById('vitaConfirmTitle');
            const messageEl = document.getElementById('vitaConfirmMessage');
            const okBtn = document.getElementById('vitaConfirmOk');
            if (titleEl) titleEl.textContent = title;
            if (messageEl) messageEl.textContent = message;
            if (okBtn) okBtn.textContent = confirmText;

            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            return new Promise((resolve) => {
                let settled = false;
                const cleanup = () => {
                    okBtn?.removeEventListener('click', onOk);
                    modalEl.removeEventListener('hidden.bs.modal', onHide);
                };
                const onOk = () => {
                    if (settled) return;
                    settled = true;
                    cleanup();
                    modal.hide();
                    resolve(true);
                };
                const onHide = () => {
                    if (settled) return;
                    settled = true;
                    cleanup();
                    resolve(false);
                };
                okBtn?.addEventListener('click', onOk);
                modalEl.addEventListener('hidden.bs.modal', onHide);
                modal.show();
            });
        };

        document.addEventListener('submit', async (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            const message = form.dataset.vitaConfirm;
            if (!message) return;
            if (form.dataset.vitaConfirmed === '1') {
                delete form.dataset.vitaConfirmed;
                return;
            }
            event.preventDefault();
            event.stopImmediatePropagation();
            const ok = await window.vitaConfirm({
                title: form.dataset.vitaConfirmTitle || 'Konfirmasi Tindakan',
                message,
                confirmText: form.dataset.vitaConfirmOk || 'Ya, Lanjutkan',
            });
            if (ok) {
                form.dataset.vitaConfirmed = '1';
                form.requestSubmit();
            }
        }, true);

        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-task-schedule-trigger]');
            if (!trigger) return;
            const form = document.getElementById('scheduleWorkTaskForm');
            const titleEl = document.getElementById('scheduleWorkTaskTitle');
            const durationInput = document.getElementById('scheduleDurationMinutes');
            if (form) form.action = trigger.dataset.action || '';
            if (titleEl) titleEl.textContent = trigger.dataset.title || '-';
            if (durationInput && trigger.dataset.duration) {
                durationInput.value = trigger.dataset.duration;
            }
        });

        let vitaVoicePlayback = null;

        function releaseVitaAudio(playback) {
            if (playback.source) {
                try {
                    playback.source.onended = null;
                    playback.source.stop();
                    playback.source.disconnect();
                } catch {}
                playback.source = null;
            }
            if (playback.audio) {
                playback.audio.onended = null;
                playback.audio.onerror = null;
                playback.audio.pause();
                playback.audio.removeAttribute('src');
                playback.audio = null;
            }
            if (playback.url) {
                URL.revokeObjectURL(playback.url);
                playback.url = null;
            }
        }

        window.stopVitaVoice = () => {
            const playback = vitaVoicePlayback;
            vitaVoicePlayback = null;
            if (playback) {
                playback.controller?.abort();
                releaseVitaAudio(playback);
                playback.resolveAudio?.(false);
            }
            window.speechSynthesis?.cancel();
            if (playback) window.dispatchEvent(new Event('vita:voice-stop'));
        };

        window.unlockVitaAudio = () => {
            try {
                if (!window.__vitaAudioEl) {
                    window.__vitaAudioEl = new Audio();
                    window.__vitaAudioEl.preload = 'auto';
                }
                const el = window.__vitaAudioEl;
                if (el.paused && !el.src) {
                    el.src = 'data:audio/wav;base64,UklGRigAAABXQVZFZm10IBIAAAABAAEARKwAAIhYAQACABAAAABkYXRhAgAAAAEA';
                    el.play().then(() => {
                        el.pause();
                        el.currentTime = 0;
                    }).catch(() => {});
                }
            } catch {}
        };

        async function playVitaArrayBuffer(arrayBuffer, playback) {
            if (vitaVoicePlayback !== playback) return false;
            const el = window.__vitaAudioEl || new Audio();
            window.__vitaAudioEl = el;
            const blob = new Blob([arrayBuffer], { type: 'audio/mpeg' });
            playback.url = URL.createObjectURL(blob);
            playback.audio = el;
            el.onended = null;
            el.onerror = null;
            el.src = playback.url;
            return await new Promise((resolve) => {
                let settled = false;
                const settle = (ok) => {
                    if (settled) return;
                    settled = true;
                    window.clearTimeout(safetyTimer);
                    resolve(ok);
                };
                const safetyTimer = window.setTimeout(() => settle(true), 15000);
                playback.resolveAudio = settle;
                el.onended = () => settle(true);
                el.onerror = () => settle(false);
                el.play().catch(() => settle(false));
            });
        }

        window.playVitaAudioBase64 = async (base64Audio, fallbackText, onEndedCallback = null) => {
            if (typeof base64Audio !== 'string' || !base64Audio) {
                window.speakVitaNatural(fallbackText, onEndedCallback);
                return;
            }
            window.stopVitaVoice();
            const playback = { controller: null, source: null, audio: null, url: null, resolveAudio: null };
            vitaVoicePlayback = playback;
            const fallback = () => {
                if (vitaVoicePlayback !== playback) return;
                console.warn('Audio instan tidak dapat diputar; mencoba suara VITA.');
                releaseVitaAudio(playback);
                vitaVoicePlayback = null;
                window.speakVitaNatural(fallbackText, onEndedCallback);
            };
            try {
                const binaryString = atob(base64Audio);
                const bytes = new Uint8Array(binaryString.length);
                for (let i = 0; i < binaryString.length; i++) {
                    bytes[i] = binaryString.charCodeAt(i);
                }
                const played = await playVitaArrayBuffer(bytes.buffer, playback);
                if (vitaVoicePlayback !== playback) return;
                if (!played) {
                    fallback();
                    return;
                }
                releaseVitaAudio(playback);
                vitaVoicePlayback = null;
                window.dispatchEvent(new Event('vita:voice-stop'));
                onEndedCallback?.();
            } catch (error) {
                console.warn('Audio instan tidak tersedia.', error);
                fallback();
            }
        };

        window.speakVitaNatural = async (text, onEndedCallback = null) => {
            window.stopVitaVoice();
            const cleanText = String(text).replace(/[*#`_~>\-]/g, ' ').replace(/\s+/g, ' ').trim();
            if (!cleanText) {
                onEndedCallback?.();
                return;
            }

            const playback = { controller: null, audio: null, url: null, resolveAudio: null };
            vitaVoicePlayback = playback;
            const finish = () => {
                if (vitaVoicePlayback !== playback) return;
                releaseVitaAudio(playback);
                vitaVoicePlayback = null;
                window.dispatchEvent(new Event('vita:voice-stop'));
                onEndedCallback?.();
            };
            const fallback = async (remainingText, error) => {
                if (vitaVoicePlayback !== playback) return;
                console.warn('Suara AI tidak tersedia; menggunakan suara browser.', error);
                showVitaNotification('Suara AI tidak tersedia. Menggunakan suara browser.');
                if (!window.speechSynthesis || !window.SpeechSynthesisUtterance) {
                    showVitaNotification('Browser ini tidak mendukung pembacaan suara.', true);
                    finish();
                    return;
                }
                const utterance = new SpeechSynthesisUtterance(remainingText);
                utterance.lang = 'id-ID';
                let voices = window.speechSynthesis.getVoices();
                if (!voices.length) {
                    voices = await new Promise((resolve) => {
                        const finishWaiting = () => {
                            window.clearTimeout(timer);
                            window.speechSynthesis.removeEventListener('voiceschanged', finishWaiting);
                            resolve(window.speechSynthesis.getVoices());
                        };
                        const timer = window.setTimeout(finishWaiting, 1000);
                        window.speechSynthesis.addEventListener('voiceschanged', finishWaiting);
                    });
                }
                if (vitaVoicePlayback !== playback) return;
                const indonesianVoice = voices.find((voice) => /^id(?:[-_]|$)/i.test(voice.lang));
                if (indonesianVoice) {
                    utterance.voice = indonesianVoice;
                } else {
                    showVitaNotification('Suara Indonesia tidak ditemukan di browser. Periksa pengaturan suara perangkat.', true);
                }
                utterance.onend = finish;
                utterance.onerror = (event) => {
                    if (vitaVoicePlayback !== playback) return;
                    console.error('Suara browser gagal diputar.', event.error);
                    showVitaNotification('Suara browser tidak dapat diputar.', true);
                    finish();
                };
                window.speechSynthesis.speak(utterance);
            };

            const characters = Array.from(cleanText);
            const chunks = [];
            while (characters.length) {
                let length = Math.min(600, characters.length);
                if (length < characters.length) {
                    const space = characters.slice(0, length).lastIndexOf(' ');
                    if (space > 0) length = space;
                }
                const chunk = characters.splice(0, length).join('').trim();
                if (chunk) chunks.push(chunk);
            }

            for (let index = 0; index < chunks.length; index++) {
                if (vitaVoicePlayback !== playback) return;
                playback.controller = new AbortController();
                const timeout = window.setTimeout(() => playback.controller?.abort(), 22000);
                try {
                    const response = await fetch(@json(route('vita.speak')), {
                        method: 'POST',
                        headers: {
                            'Accept': 'audio/mpeg, application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({ text: chunks[index] }),
                        signal: playback.controller.signal,
                    });
                    if (!response.ok || !(response.headers.get('content-type') || '').startsWith('audio/')) {
                        throw new Error(`Layanan suara merespons ${response.status}.`);
                    }
                    const arrayBuffer = await response.arrayBuffer();
                    if (!arrayBuffer.byteLength) throw new Error('Audio yang diterima kosong.');
                    if (vitaVoicePlayback !== playback) return;
                    window.clearTimeout(timeout);
                    playback.controller = null;
                    const played = await playVitaArrayBuffer(arrayBuffer, playback);
                    playback.resolveAudio = null;
                    if (vitaVoicePlayback !== playback) return;
                    releaseVitaAudio(playback);
                    if (!played) throw new Error('Audio AI tidak dapat diputar.');
                } catch (error) {
                    if (vitaVoicePlayback !== playback) return;
                    playback.controller = null;
                    fallback(chunks.slice(index).join(' '), error);
                    return;
                } finally {
                    window.clearTimeout(timeout);
                }
            }
            finish();
        };

        let activeBurnoutShieldPrompt = null;
        window.showVitaBurnoutShield = (prompt) => {
            if (!prompt) return;
            activeBurnoutShieldPrompt = prompt;
            const dayLabels = {
                Monday: 'Senin',
                Tuesday: 'Selasa',
                Wednesday: 'Rabu',
                Thursday: 'Kamis',
                Friday: 'Jumat',
                Saturday: 'Sabtu',
                Sunday: 'Minggu',
            };
            document.getElementById('burnoutShieldModalTitle').textContent = prompt.warning_title;
            document.getElementById('burnoutShieldScheduleTitle').textContent = prompt.title;
            document.getElementById('burnoutShieldScheduleMeta').textContent =
                `${dayLabels[prompt.day_of_week] || prompt.day_of_week} · ${prompt.start_time} · ${prompt.duration_minutes} menit`;
            document.getElementById('burnoutShieldMessage').textContent = prompt.warning_message;
            const suggested = document.getElementById('burnoutShieldSuggestedSlot');
            suggested.textContent =
                `${dayLabels[prompt.suggested_day] || prompt.suggested_day} · ${prompt.suggested_time}`;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('burnoutShieldModal')).show();
        };

        async function submitBurnoutShieldMode(mode) {
            if (!activeBurnoutShieldPrompt) return;
            const forceButton = document.getElementById('burnoutShieldForce');
            const suggestedButton = document.getElementById('burnoutShieldSuggested');
            forceButton.disabled = true;
            suggestedButton.disabled = true;
            try {
                const response = await fetch(@json(route('vita.burnout-override')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        title: activeBurnoutShieldPrompt.title,
                        day_of_week: activeBurnoutShieldPrompt.day_of_week,
                        start_time: activeBurnoutShieldPrompt.start_time,
                        duration_minutes: activeBurnoutShieldPrompt.duration_minutes,
                        suggested_day: activeBurnoutShieldPrompt.suggested_day,
                        suggested_time: activeBurnoutShieldPrompt.suggested_time,
                        category: activeBurnoutShieldPrompt.category || 'deep_work',
                        skip_recovery_break: mode === 'force' && forceButton.dataset.skipBreak === '1',
                        mode,
                    }),
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    const validation = result.errors ? Object.values(result.errors).flat()[0] : null;
                    throw new Error(validation || result.message || 'Keputusan Burnout Shield belum dapat diproses.');
                }
                bootstrap.Modal.getOrCreateInstance(document.getElementById('burnoutShieldModal')).hide();
                showVitaNotification(result.message);
                if (result.fresh_instructions) {
                    window.dispatchEvent(new CustomEvent('vita:realtime-sync', {
                        detail: { instructions: result.fresh_instructions },
                    }));
                }
                if (Number.isInteger(result.pending_count)) {
                    const sidebarBadge = document.getElementById('sidebar-pending-badge');
                    const mobileBadge = document.getElementById('mobile-pending-badge');
                    if (sidebarBadge) sidebarBadge.textContent = result.pending_count;
                    if (mobileBadge) mobileBadge.textContent = result.pending_count;
                }
                await refreshDynamicContainers();
            } catch (error) {
                showVitaNotification(error.message, true);
            } finally {
                delete forceButton.dataset.skipBreak;
                forceButton.disabled = false;
                suggestedButton.disabled = false;
            }
        }

        document.getElementById('burnoutShieldForce')?.addEventListener('click', () => submitBurnoutShieldMode('force'));
        document.getElementById('burnoutShieldSuggested')?.addEventListener('click', () => submitBurnoutShieldMode('suggested'));

        document.addEventListener('submit', async (event) => {
            const form = event.target.closest('form[data-schedule-action]');
            if (!form || event.defaultPrevented) return;
            event.preventDefault();
            if (form.dataset.submitting === 'true') return;

            form.dataset.submitting = 'true';
            const button = event.submitter || form.querySelector('button[type="submit"]');
            const originalLabel = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Memproses...';
            let saved = false;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form),
                });
                const result = await response.json();
                if (redirectToEmailVerification(response, result)) return;
                if (!response.ok || !result.success) {
                    const validationMessage = result.errors ? Object.values(result.errors).flat()[0] : null;
                    throw new Error(validationMessage || result.message || 'Perubahan jadwal belum dapat disimpan.');
                }
                saved = true;
                const modal = form.closest('.modal');
                if (modal?.classList.contains('show')) {
                    await new Promise((resolve) => {
                        modal.addEventListener('hidden.bs.modal', resolve, { once: true });
                        bootstrap.Modal.getOrCreateInstance(modal).hide();
                    });
                }
                await refreshDynamicContainers();
                showVitaNotification(result.message);
            } catch (error) {
                console.error('Aksi jadwal gagal.', error);
                const message = saved
                    ? 'Perubahan tersimpan, tetapi tampilan belum diperbarui. Muat ulang halaman.'
                    : error.message;
                showVitaNotification(message, true);
            } finally {
                if (!saved && button.isConnected) {
                    button.disabled = false;
                    button.innerHTML = originalLabel;
                    delete form.dataset.submitting;
                }
            }
        });

        document.addEventListener('submit', async (event) => {
            const form = event.target.closest('form[data-timeline-complete]');
            if (!form || event.defaultPrevented) return;
            event.preventDefault();
            if (form.dataset.submitting === 'true') return;

            form.dataset.submitting = 'true';
            const button = event.submitter || form.querySelector('button[type="submit"]');
            const originalLabel = button.innerHTML;
            const formData = new FormData(form);
            const timelineEvent = form.closest('[data-timeline-event]');
            button.disabled = true;
            button.textContent = 'Menyimpan...';
            let saved = false;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData,
                });
                const result = await response.json();
                if (redirectToEmailVerification(response, result)) return;
                if (!response.ok || !result.success) {
                    const validationMessage = result.errors ? Object.values(result.errors).flat()[0] : null;
                    throw new Error(validationMessage || result.message || 'Jadwal belum dapat diselesaikan.');
                }
                saved = true;
                timelineEvent.dataset.completed = 'true';
                updateVitaTimelineEvent(timelineEvent, Date.now());
                timelineEvent.querySelector('[data-timeline-actions]')?.remove();
                if (timelineEvent.isConnected) await refreshDynamicContainers();
                showVitaNotification(result.message);
            } catch (error) {
                console.error('Penyelesaian jadwal atau pembaruan tampilan gagal.', error);
                const message = saved
                    ? 'Jadwal tersimpan, tetapi ringkasan belum diperbarui. Muat ulang halaman.'
                    : error instanceof TypeError || error instanceof SyntaxError
                        ? 'Penyelesaian belum dapat dipastikan. Periksa koneksi dan muat ulang halaman sebelum mencoba lagi.'
                        : error.message;
                showVitaNotification(message, true);
            } finally {
                if (!saved && button.isConnected) {
                    button.disabled = false;
                    button.innerHTML = originalLabel;
                    delete form.dataset.submitting;
                }
            }
        });

        document.addEventListener('submit', async (event) => {
            const form = event.target.closest('form[data-approval-form]');
            if (!form || event.defaultPrevented) return;
            event.preventDefault();
            if (form.dataset.submitting === 'true') return;

            form.dataset.submitting = 'true';
            const button = event.submitter || form.querySelector('button[type="submit"]');
            const originalLabel = button.innerHTML;
            const formData = new FormData(form);
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Memproses...';
            let saved = false;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData,
                });
                const result = await response.json();
                if (redirectToEmailVerification(response, result)) return;
                if (!response.ok || !result.success) {
                    const validationMessage = result.errors ? Object.values(result.errors).flat()[0] : null;
                    throw new Error(validationMessage || result.message || 'Keputusan belum dapat disimpan.');
                }
                saved = true;
                const modal = form.closest('.modal');
                if (modal && modal.classList.contains('show')) {
                    await new Promise((resolve) => {
                        modal.addEventListener('hidden.bs.modal', resolve, { once: true });
                        bootstrap.Modal.getOrCreateInstance(modal).hide();
                    });
                }
                await refreshDynamicContainers();
                showVitaNotification(result.message);
            } catch (error) {
                console.error('Keputusan rekomendasi atau pembaruan tampilan gagal.', error);
                const message = saved
                    ? 'Keputusan tersimpan, tetapi tampilan belum diperbarui. Muat ulang halaman.'
                    : error instanceof TypeError || error instanceof SyntaxError
                        ? 'Keputusan belum dapat dipastikan. Periksa koneksi dan muat ulang halaman sebelum mencoba lagi.'
                        : error.message;
                showVitaNotification(message, true);
            } finally {
                if (!saved && button.isConnected) {
                    button.disabled = false;
                    button.innerHTML = originalLabel;
                    delete form.dataset.submitting;
                }
            }
        });

        (() => {
            const toggle = document.getElementById('vita-sidebar-toggle');

            function updateSidebarToggle() {
                const collapsed = document.documentElement.classList.contains('sidebar-collapsed');
                const label = collapsed ? 'Buka sidebar' : 'Sempitkan sidebar';
                toggle.setAttribute('aria-expanded', String(!collapsed));
                toggle.setAttribute('aria-label', label);
                toggle.title = label;
                toggle.querySelector('i').className = collapsed ? 'bi bi-chevron-bar-right' : 'bi bi-chevron-bar-left';
            }

            updateSidebarToggle();
            toggle.addEventListener('click', () => {
                const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
                updateSidebarToggle();
                try {
                    localStorage.setItem('vita_sidebar_collapsed', String(collapsed));
                } catch (error) {
                    console.warn('Preferensi sidebar tidak dapat disimpan.', error);
                }
            });
        })();
    </script>
@endauth
@stack('scripts')
</body>
</html>
