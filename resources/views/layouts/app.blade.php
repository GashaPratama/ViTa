<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    @include('partials.pwa-head')
    @php
        $resolvedTitle = trim($__env->yieldContent('title', 'VITA'));
        $fullPageTitle = $resolvedTitle === 'VITA' ? 'VITA · Virtual Intelligent Assistant' : $resolvedTitle . ' · VITA';
        $resolvedMetaDescription = trim($__env->yieldContent(
            'meta_description',
            'VITA adalah platform agen AI untuk optimalisasi fokus, penjadwalan harian, Burnout Shield, dan pemantauan kesehatan kerja tim secara seimbang.'
        ));
    @endphp
    <title>{{ $fullPageTitle }}</title>
    @include('partials.seo-meta', ['seoTitle' => $fullPageTitle, 'seoDescription' => $resolvedMetaDescription])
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
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
            --bs-offcanvas-bg: #FFFFFF;
            --bs-offcanvas-border-color: rgba(231, 229, 228, 0.95);
            background: var(--bs-offcanvas-bg);
            z-index: 1045;
        }
        .sidebar .offcanvas-header { display: flex; border-bottom-color: #F5F5F4 !important; }
        .sidebar .offcanvas-body { flex: 1 1 auto; min-height: 0; overflow-y: auto; }
        .sidebar-brand { display: inline-flex; align-items: center; gap: 10px; color: #1C1917; letter-spacing: -.03em; font-weight: 800; font-size: 1.25rem; }
        .sidebar-toggle { width: 1.75rem; height: 1.75rem; display: inline-flex; align-items: center; justify-content: center; padding: 0; border: 1px solid #E7E5E4; border-radius: 50%; background: #FFFFFF; color: #78716C; box-shadow: 0 1px 3px rgba(28, 25, 23, .08); transition: background-color .15s ease, color .15s ease, border-color .15s ease; }
        .sidebar-toggle:hover { background: #FAF9F6; border-color: #D6D3D1; color: #1C1917; }
        .sidebar-toggle:focus-visible { outline: 2px solid var(--vita-red); outline-offset: 2px; }
        .sidebar-label { min-width: 0; transition: opacity .15s ease; }
        .sidebar-section-label { font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace; font-size: 11px; font-weight: 500; letter-spacing: .08em; text-transform: uppercase; color: #A8A29E; }
        .sidebar-link { position: relative; display: flex; align-items: center; gap: .7rem; min-height: 2.6rem; padding: .5rem .75rem; color: #57534E; border: 1px solid transparent; border-radius: 10px; font-size: .88rem; font-weight: 500; transition: background-color .15s ease, color .15s ease, border-color .15s ease; }
        .sidebar-link:hover { color: #1C1917; background: rgba(245, 245, 244, 0.85); }
        .nav-pills .sidebar-link.active { color: #B91C1C; background: rgba(254, 242, 242, 0.85); border-color: #FEE2E2; border-left: 3px solid #DC2626; font-weight: 600; }
        .nav-pills .sidebar-link.active .sidebar-icon { color: #DC2626; }
        .sidebar-icon { width: 1.25rem; height: 1.25rem; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; color: #78716C; transition: color .15s ease; }
        .sidebar-link:hover .sidebar-icon { color: #1C1917; }
        .sidebar-badge { flex-shrink: 0; font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace; font-variant-numeric: tabular-nums; font-size: 11px; font-weight: 600; padding: 2px 7px; border-radius: 999px; background: #E42313; color: #FFFFFF; }
        .sidebar-badge.is-zero { background: #F5F5F4; color: #78716C; border: 1px solid #E7E5E4; }
        .nav-pills .sidebar-link.active .sidebar-badge { background: #DC2626; color: #FFFFFF; border-color: transparent; }
        .nav-pills .sidebar-link.active .sidebar-badge.is-zero { background: #FFFFFF; color: #78716C; border: 1px solid #FECACA; }
        .sidebar-account { position: relative; }
        .sidebar-account-trigger { display: flex; align-items: center; gap: 10px; width: 100%; min-width: 0; padding: 8px 10px; border: 1px solid rgba(231, 229, 228, 0.9); border-radius: 12px; background: #FAF9F6; color: #1C1917; text-align: left; cursor: pointer; transition: background-color .15s ease, border-color .15s ease; }
        .sidebar-account-trigger:hover, .sidebar-account-trigger[aria-expanded="true"] { border-color: #D6D3D1; background: #F5F5F4; }
        .sidebar-account-trigger:focus-visible { outline: 2px solid var(--vita-red); outline-offset: 2px; }
        .sidebar-account-avatar-wrap { position: relative; width: 36px; height: 36px; flex-shrink: 0; }
        .sidebar-account-avatar { width: 36px; height: 36px; border-radius: 999px; overflow: hidden; background: #111315; color: #FFFFFF; font-size: .78rem; font-weight: 700; display: inline-grid; place-items: center; letter-spacing: -.02em; }
        .sidebar-account-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .sidebar-account-online { position: absolute; right: -1px; bottom: -1px; width: 10px; height: 10px; border-radius: 999px; background: #10B981; border: 2px solid #FFFFFF; }
        .sidebar-account-copy { min-width: 0; flex: 1; line-height: 1.3; }
        .sidebar-account-name { display: block; font-size: .84rem; font-weight: 600; color: #1C1917; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-account-email { display: block; font-size: .73rem; color: #78716C; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-account-more { color: #A8A29E; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; transition: color .15s ease; }
        .sidebar-account-trigger:hover .sidebar-account-more, .sidebar-account-trigger[aria-expanded="true"] .sidebar-account-more { color: #1C1917; }
        .sidebar-account-menu { width: 100%; min-width: 210px; padding: 6px; margin-bottom: 8px !important; border: 1px solid rgba(231, 229, 228, 0.95); border-radius: 12px; background: #FFFFFF; box-shadow: 0 4px 12px rgba(28, 25, 23, .08), 0 12px 28px rgba(28, 25, 23, .1); }
        .sidebar-account-menu-item { display: flex; align-items: center; gap: 10px; width: 100%; padding: 8px 10px; border: 0; border-radius: 8px; background: transparent; color: #292524; font-size: .84rem; font-weight: 500; text-decoration: none; text-align: left; cursor: pointer; transition: background-color .14s ease, color .14s ease; }
        .sidebar-account-menu-item:hover { background: #FAF9F6; color: #1C1917; }
        .sidebar-account-menu-item.is-danger { color: #DC2626; }
        .sidebar-account-menu-item.is-danger:hover { background: #FEF2F2; color: #B91C1C; }
        .sidebar-account-divider { margin: 6px 0; border: 0; border-top: 1px solid #F5F5F4; }
        /* Sidebar Compact Go Pro Pill — Light Editorial Warm */
        .sidebar-pro-card { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 9px 10px; margin-bottom: 8px; border-radius: 12px; background: #FAF9F6; color: #1C1917; border: 1px solid rgba(231, 229, 228, 0.9); cursor: pointer; transition: background-color .15s ease, border-color .15s ease; }
        .sidebar-pro-card:hover { background: #F5F5F4; border-color: #D6D3D1; }
        .sidebar-pro-ring { position: relative; width: 36px; height: 36px; flex-shrink: 0; display: grid; place-items: center; }
        .sidebar-pro-ring svg.ring-svg { width: 36px; height: 36px; transform: rotate(-90deg); }
        .sidebar-pro-ring .ring-track { fill: none; stroke: #E7E5E4; stroke-width: 2.8; }
        .sidebar-pro-ring .ring-fill { fill: none; stroke: #DC2626; stroke-width: 2.8; stroke-linecap: round; transition: stroke-dashoffset 280ms ease; }
        .sidebar-pro-ring .ring-fill.is-pro { stroke: #047857; }
        .sidebar-pro-crown { position: absolute; color: #44403C; display: inline-flex; align-items: center; justify-content: center; }
        .sidebar-pro-crown.is-pro { color: #047857; }
        .sidebar-pro-copy { flex: 1; min-width: 0; }
        .sidebar-pro-title { font-size: 0.82rem; font-weight: 600; line-height: 1.2; color: #1C1917; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-pro-meta { font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace; font-variant-numeric: tabular-nums; font-size: 11px; line-height: 1.25; color: #78716C; margin-top: 2px; white-space: nowrap; }
        .sidebar-pro-btn { flex-shrink: 0; border: 0; border-radius: 9px; padding: 5px 10px; font-size: 11.5px; font-weight: 600; background: #1C1917; color: #FFFFFF; cursor: pointer; white-space: nowrap; transition: background-color .15s ease; }
        .sidebar-pro-btn:hover { background: #DC2626; color: #FFFFFF; }
        .sidebar-pro-active-badge { flex-shrink: 0; border-radius: 999px; padding: 3px 9px; font-size: 11px; font-weight: 600; background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; white-space: nowrap; }
        /* Focused Account Layout (No Sidebar) for /plans & /health-profile */
        .account-shell { min-height: 100vh; background: #FAF9F6; }
        .account-topbar { position: sticky; top: 0; z-index: 30; background: rgba(250, 249, 246, 0.9); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border-bottom: 1px solid rgba(214, 211, 209, 0.8); }
        .account-topbar-inner { max-width: 1024px; margin: 0 auto; padding: 12px 24px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
        .account-back-btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 10px; background: #FFFFFF; border: 1px solid rgba(214, 211, 209, 0.9); font-size: 0.82rem; font-weight: 600; color: #111315; text-decoration: none; transition: background-color .15s ease, border-color .15s ease; }
        .account-back-btn:hover { background: #F5F5F4; border-color: #D6D3D1; color: #111315; }
        .account-tabs { display: inline-flex; align-items: center; gap: 4px; padding: 4px; border-radius: 12px; background: #F5F5F4; border: 1px solid rgba(214, 211, 209, 0.8); }
        .account-tab { display: inline-flex; align-items: center; padding: 6px 14px; border-radius: 9px; font-size: 0.82rem; font-weight: 600; color: #57534E; text-decoration: none; transition: background-color .15s ease, color .15s ease; white-space: nowrap; }
        .account-tab:hover { color: #111315; }
        .account-tab.active { background: #111315; color: #FFFFFF; }
        .account-main { max-width: 1024px; margin: 0 auto; padding: 32px 24px 56px; }
        .account-user-btn { display: inline-flex; align-items: center; gap: 8px; padding: 4px 10px 4px 4px; border-radius: 999px; background: #FFFFFF; border: 1px solid rgba(214, 211, 209, 0.9); color: #111315; font-size: 0.8rem; font-weight: 600; cursor: pointer; transition: background-color .15s ease, border-color .15s ease; }
        .account-user-btn:hover { background: #F5F5F4; border-color: #D6D3D1; }
        .account-user-avatar { width: 28px; height: 28px; border-radius: 999px; background: #111315; color: #FFFFFF; font-size: 0.7rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0; }
        .account-user-avatar img { width: 100%; height: 100%; object-fit: cover; }
        /* Upgrade Pro Modal */
        .vita-pro-modal.fade .modal-dialog { transform: translate3d(0, 10px, 0) scale(0.985); transition: transform 180ms cubic-bezier(0.22, 1, 0.36, 1); will-change: transform; }
        .vita-pro-modal.show .modal-dialog { transform: translate3d(0, 0, 0) scale(1); }
        .vita-pro-modal .modal-content { border: 1px solid #E7E5E4; border-radius: 16px; background: #FFFFFF; box-shadow: 0 12px 32px rgba(28, 25, 23, 0.16); }
        .vita-pro-modal .modal-header { border-bottom: 1px solid #F5F5F4; padding: 18px 22px; }
        .vita-pro-table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
        .vita-pro-table th, .vita-pro-table td { padding: 10px 12px; border-bottom: 1px solid #F5F5F4; text-align: left; }
        .vita-pro-table thead th { background: #FAF9F6; color: #78716C; font-size: 0.74rem; font-weight: 600; border-bottom: 1px solid #E7E5E4; }
        .vita-pro-table tbody tr:last-child td { border-bottom: 0; }
        .vita-pro-wa-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; width: 100%; height: 44px; border-radius: 10px; border: 1px solid #E42313; background: #E42313; color: #FFFFFF; font-size: 0.9rem; font-weight: 600; text-decoration: none; transition: background-color .15s ease, transform .15s ease; }
        .vita-pro-wa-btn:hover { background: #C81E10; border-color: #C81E10; color: #FFFFFF; transform: translateY(-1px); }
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
            .sidebar.offcanvas-lg { position: fixed; inset: 0 auto 0 0; width: 260px; border-right: 1px solid rgba(231, 229, 228, 0.95); background-color: var(--bs-offcanvas-bg) !important; visibility: visible; transform: none; transition: width .25s ease; }
            .sidebar-header { position: relative; z-index: 1; }
            .sidebar-toggle { position: absolute; top: 50%; right: 0; transform: translate(50%, -50%); }
            .app-main { margin-left: 260px; transition: margin-left .25s ease; }
            .sidebar-collapsed .sidebar.offcanvas-lg { width: 78px; }
            .sidebar-collapsed .app-main { margin-left: 78px; }
            .sidebar-collapsed .sidebar-header { justify-content: center; padding-inline: .5rem !important; }
            .sidebar-collapsed .sidebar-brand-icon { margin-right: 0 !important; }
            .sidebar-collapsed .sidebar-label { position: absolute; width: 0; overflow: hidden; opacity: 0; visibility: hidden; white-space: nowrap; }
            .sidebar-collapsed .sidebar .offcanvas-body { padding-inline: .75rem !important; }
            .sidebar-collapsed .sidebar-link, .sidebar-collapsed .sidebar-account-trigger { justify-content: center; }
            .sidebar-collapsed .nav-pills .sidebar-link.active { border-left-width: 1px; }
            .sidebar-collapsed .sidebar-account-trigger { padding: 6px; }
            .sidebar-collapsed .sidebar-account-more { display: none; }
            .sidebar-collapsed .sidebar-pro-card { justify-content: center; padding: 6px; }
            .sidebar-collapsed .sidebar-pro-copy, .sidebar-collapsed .sidebar-pro-btn, .sidebar-collapsed .sidebar-pro-active-badge { display: none; }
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
    @php
        $isAdminUser = auth()->user()->isAdmin();
        $isFocusedAccountPage = request()->routeIs('plans.*', 'profile.edit');
    @endphp
    <div id="vita-navigation-progress" role="progressbar" aria-label="Memuat halaman" hidden></div>
    @if ($isFocusedAccountPage)
        <div class="account-shell">
            <header class="account-topbar">
                <div class="account-topbar-inner">
                    <a href="{{ $isAdminUser ? route('admin.dashboard') : route('dashboard') }}" class="account-back-btn">
                        <span aria-hidden="true">←</span>
                        <span>Kembali</span>
                    </a>

                    <nav class="account-tabs" aria-label="Pengaturan akun">
                        <a href="{{ route('profile.edit') }}" class="account-tab {{ request()->routeIs('profile.edit') ? 'active' : '' }}" @if (request()->routeIs('profile.edit')) aria-current="page" @endif>
                            Profil &amp; Kebiasaan
                        </a>
                        @if (! $isAdminUser)
                            <a href="{{ route('plans.index') }}" class="account-tab {{ request()->routeIs('plans.*') ? 'active' : '' }}" @if (request()->routeIs('plans.*')) aria-current="page" @endif>
                                Paket &amp; Kuota AI
                            </a>
                        @endif
                    </nav>

                    <div class="dropdown">
                        <button type="button" class="account-user-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun {{ auth()->user()->name }}">
                            <span class="account-user-avatar" aria-hidden="true">
                                @if (auth()->user()->avatar_url)
                                    <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}">
                                @else
                                    {{ auth()->user()->initials }}
                                @endif
                            </span>
                            <span class="d-none d-sm-inline">{{ Str::limit(auth()->user()->name, 16) }}</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end sidebar-account-menu" style="min-width: 180px;">
                            <a class="sidebar-account-menu-item" href="{{ $isAdminUser ? route('admin.dashboard') : route('dashboard') }}">
                                <span>{{ $isAdminUser ? 'Admin Dashboard' : 'Dashboard' }}</span>
                            </a>
                            <hr class="sidebar-account-divider">
                            <form method="post" action="{{ route('logout') }}">
                                @csrf
                                <button class="sidebar-account-menu-item is-danger" type="submit">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="account-main">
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
    @else
    <div class="app-shell">
        <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="vitaSidebar" aria-labelledby="vitaSidebarLabel">
            <div class="sidebar-inner d-flex flex-column vh-100 sticky-top">
                <div class="offcanvas-header sidebar-header border-bottom px-3 py-3">
                    <a class="{{ auth()->user()->isAdmin() ? '' : 'vita-nav-link ' }}sidebar-brand text-decoration-none" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}" id="vitaSidebarLabel" title="VITA" aria-label="VITA">
                        <svg class="sidebar-brand-icon flex-shrink-0" width="24" height="24" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                            <path d="M32 56.5C32 56.5 7 40.8 7 22.8C7 14.3 13.7 8 21.6 8C26.4 8 30.2 10.4 32 13.7C33.8 10.4 37.6 8 42.4 8C50.3 8 57 14.3 57 22.8C57 40.8 32 56.5 32 56.5Z" fill="#E42313"/>
                            <path d="M7 31H19.5L23.5 38.5L30.5 18.5L37.5 41.5L42.5 31H57" stroke="#FFFFFF" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span class="sidebar-label">VITA</span>
                    </a>
                    <button class="sidebar-toggle d-none d-lg-inline-flex" id="vita-sidebar-toggle" type="button" aria-controls="vitaSidebar" aria-expanded="true" aria-label="Sempitkan sidebar" title="Sempitkan sidebar">
                        <i class="bi bi-chevron-bar-left" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#vitaSidebar" aria-label="Tutup menu"></button>
                </div>
                <div class="offcanvas-body d-flex flex-column p-3">
                    @php
                        $isAdminUser = auth()->user()->isAdmin();
                    @endphp
                    <div class="sidebar-label sidebar-section-label px-2 mb-2">{{ $isAdminUser ? 'Menu admin' : 'Menu utama' }}</div>
                    <nav id="vita-sidebar-nav" class="nav nav-pills flex-column gap-1" aria-label="{{ $isAdminUser ? 'Menu admin' : 'Menu utama' }}">
                        @if ($isAdminUser)
                            <a class="nav-link sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" title="Admin Dashboard" aria-label="Admin Dashboard" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                                <span class="sidebar-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="4" y1="21" y2="14"/><line x1="4" x2="4" y1="10" y2="3"/><line x1="12" x2="12" y1="21" y2="12"/><line x1="12" x2="12" y1="8" y2="3"/><line x1="20" x2="20" y1="21" y2="16"/><line x1="20" x2="20" y1="12" y2="3"/><line x1="2" x2="6" y1="14" y2="14"/><line x1="10" x2="14" y1="8" y2="8"/><line x1="18" x2="22" y1="16" y2="16"/></svg></span>
                                <span class="sidebar-label flex-grow-1">Admin Dashboard</span>
                            </a>
                            <a class="nav-link sidebar-link {{ request()->routeIs('admin.tokens') ? 'active' : '' }}" href="{{ route('admin.tokens') }}" title="Monitoring Token" aria-label="Monitoring Token" @if (request()->routeIs('admin.tokens')) aria-current="page" @endif>
                                <span class="sidebar-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg></span>
                                <span class="sidebar-label flex-grow-1">Monitoring Token</span>
                            </a>
                            <a class="nav-link sidebar-link {{ request()->routeIs('admin.users') ? 'active' : '' }}" href="{{ route('admin.users') }}" title="Pengguna &amp; Plan" aria-label="Pengguna dan Plan" @if (request()->routeIs('admin.users')) aria-current="page" @endif>
                                <span class="sidebar-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
                                <span class="sidebar-label flex-grow-1">Pengguna &amp; Plan</span>
                            </a>
                            <a class="nav-link sidebar-link {{ request()->routeIs('admin.settings') ? 'active' : '' }}" href="{{ route('admin.settings') }}" title="Pengaturan Sistem" aria-label="Pengaturan Sistem" @if (request()->routeIs('admin.settings')) aria-current="page" @endif>
                                <span class="sidebar-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg></span>
                                <span class="sidebar-label flex-grow-1">Pengaturan Sistem</span>
                            </a>
                        @else
                            <a class="vita-nav-link nav-link sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" title="Dashboard" aria-label="Dashboard" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                                <span class="sidebar-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg></span>
                                <span class="sidebar-label flex-grow-1">Dashboard</span>
                            </a>
                            <a class="vita-nav-link nav-link sidebar-link {{ request()->routeIs('schedules.work', 'schedules.leisure') ? 'active' : '' }}" href="{{ route('schedules.work') }}" title="Aktivitas Harian" aria-label="Aktivitas Harian" @if (request()->routeIs('schedules.work', 'schedules.leisure')) aria-current="page" @endif>
                                <span class="sidebar-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg></span>
                                <span class="sidebar-label flex-grow-1">Aktivitas Harian</span>
                            </a>
                            <a class="vita-nav-link nav-link sidebar-link {{ request()->routeIs('schedules.sport') ? 'active' : '' }}" href="{{ route('schedules.sport') }}" title="Jadwal Olahraga" aria-label="Jadwal Olahraga" @if (request()->routeIs('schedules.sport')) aria-current="page" @endif>
                                <span class="sidebar-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg></span>
                                <span class="sidebar-label flex-grow-1">Jadwal Olahraga</span>
                            </a>
                            <a class="vita-nav-link nav-link sidebar-link {{ request()->routeIs('teams.*') ? 'active' : '' }}" href="{{ route('teams.index') }}" title="Tim Kerja" aria-label="Tim Kerja" @if (request()->routeIs('teams.*')) aria-current="page" @endif>
                                <span class="sidebar-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
                                <span class="sidebar-label flex-grow-1">Tim Kerja</span>
                            </a>
                            <a class="vita-nav-link nav-link sidebar-link {{ request()->routeIs('vibot.*') ? 'active' : '' }}" href="{{ route('vibot.index') }}" title="ViBOT" aria-label="ViBOT, ruang obrolan AI" @if (request()->routeIs('vibot.*')) aria-current="page" @endif>
                                <span class="sidebar-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M2 10v4"/><path d="M6 6v12"/><path d="M10 3v18"/><path d="M14 8v8"/><path d="M18 5v14"/><path d="M22 10v4"/></svg></span>
                                <span class="sidebar-label flex-grow-1">ViBOT</span>
                            </a>
                            <a class="vita-nav-link nav-link sidebar-link {{ request()->routeIs('approvals.*', 'gym.*', 'gym-approvals.*') ? 'active' : '' }}" href="{{ route('approvals.index') }}" title="Pusat Persetujuan · {{ $pendingCount }} draf menunggu" aria-label="Pusat Persetujuan, {{ $pendingCount }} draf menunggu" @if (request()->routeIs('approvals.*', 'gym.*', 'gym-approvals.*')) aria-current="page" @endif>
                                <span class="sidebar-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg></span>
                                <span class="sidebar-label flex-grow-1">Pusat Persetujuan</span>
                                <span id="sidebar-pending-badge" class="sidebar-badge {{ $pendingCount === 0 ? 'is-zero' : '' }}">{{ $pendingCount }}</span>
                            </a>
                        @endif
                    </nav>

                    <div class="mt-auto pt-4">
                        @if (! $isAdminUser)
                            @php
                                $quotaData = $aiQuota ?? [
                                    'plan' => 'free',
                                    'is_pro' => false,
                                    'is_ultra' => false,
                                    'is_paid' => false,
                                    'multiplier' => 1,
                                    'multiplier_label' => '1×',
                                    'total_percent' => 0,
                                    'base_ai_limit' => 60000,
                                    'vibot_used' => 0,
                                    'voice_used' => 0,
                                    'total_used' => 0,
                                    'total_limit' => 60000,
                                ];
                                $userPlanKey = (string) ($quotaData['plan'] ?? 'free');
                                $isUltraUser = $userPlanKey === 'ultra';
                                $isProTier = $userPlanKey === 'pro';
                                $quotaPercent = (int) ($quotaData['total_percent'] ?? 0);
                                $ringOffset = max(0, 100 - min(100, $quotaPercent));
                                $cardTitle = $isUltraUser ? 'Ultra · 10×' : ($isProTier ? 'Pro · 5×' : 'Go Pro');
                                $cardTooltip = 'Kuota kredit AI siklus ini: '.number_format((int) ($quotaData['total_used'] ?? 0), 0, ',', '.').' / '.number_format((int) ($quotaData['total_limit'] ?? 60000), 0, ',', '.').' kredit (ViBOT '.number_format((int) ($quotaData['vibot_used'] ?? 0), 0, ',', '.').' · Voice '.number_format((int) ($quotaData['voice_used'] ?? 0), 0, ',', '.').') · Reset setiap tgl 1 pukul 07:00 WIB';
                            @endphp
                            <a class="sidebar-pro-card text-decoration-none" id="vita-sidebar-pro-card" href="{{ route('plans.index') }}" title="{{ $cardTooltip }}" aria-label="{{ $cardTitle }} · {{ $quotaPercent }}% terpakai">
                                <div class="sidebar-pro-ring" aria-hidden="true">
                                    <svg class="ring-svg" viewBox="0 0 40 40">
                                        <circle class="ring-track" cx="20" cy="20" r="16" pathLength="100"></circle>
                                        <circle class="ring-fill {{ $isUltraUser || $isProTier ? 'is-pro' : '' }}" id="vita-pro-ring-fill" cx="20" cy="20" r="16" pathLength="100" stroke-dasharray="100" stroke-dashoffset="{{ $ringOffset }}"></circle>
                                    </svg>
                                    <span class="sidebar-pro-crown {{ $isUltraUser || $isProTier ? 'is-pro' : '' }}">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/></svg>
                                    </span>
                                </div>
                                <div class="sidebar-label sidebar-pro-copy">
                                    <div class="sidebar-pro-title">{{ $cardTitle }}</div>
                                    <div class="sidebar-pro-meta" id="vita-pro-meta-text">{{ $quotaPercent }}% terpakai</div>
                                </div>
                                @if ($isUltraUser)
                                    <span class="sidebar-label sidebar-pro-active-badge">Aktif</span>
                                @else
                                    <span class="sidebar-label sidebar-pro-btn">Upgrade</span>
                                @endif
                            </a>
                        @endif

                        <div class="sidebar-account dropup">
                            <button class="sidebar-account-trigger" type="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" title="{{ auth()->user()->name }} · {{ auth()->user()->email }}" aria-label="Menu akun {{ auth()->user()->name }}">
                                <span class="sidebar-account-avatar-wrap">
                                    <span class="sidebar-account-avatar" aria-hidden="true">
                                        @if (auth()->user()->avatar_url)
                                            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}">
                                        @else
                                            {{ auth()->user()->initials }}
                                        @endif
                                    </span>
                                    <span class="sidebar-account-online" aria-hidden="true"></span>
                                </span>
                                <span class="sidebar-label sidebar-account-copy">
                                    <span class="sidebar-account-name">{{ auth()->user()->name }}</span>
                                    <span class="sidebar-account-email">{{ auth()->user()->email }}</span>
                                </span>
                                <span class="sidebar-label sidebar-account-more" aria-hidden="true">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
                                </span>
                            </button>
                            <div class="dropdown-menu sidebar-account-menu">
                                <a class="sidebar-account-menu-item" href="{{ route('profile.edit') }}">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    <span>Profil &amp; Kebiasaan</span>
                                </a>
                                <hr class="sidebar-account-divider">
                                <form method="post" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="sidebar-account-menu-item is-danger" type="submit">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </div>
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
                    <a class="{{ $isAdminUser ? '' : 'vita-nav-link ' }}sidebar-brand fs-5 text-decoration-none" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}"><i class="bi bi-heart-pulse-fill me-1"></i>VITA</a>
                    @if (! $isAdminUser)
                        <span id="mobile-pending-badge" class="badge rounded-pill text-bg-danger">{{ $pendingCount }}</span>
                    @else
                        <span style="width: 36px;" aria-hidden="true"></span>
                    @endif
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
        @if (! auth()->user()->isAdmin() && ! request()->routeIs('admin.*'))
            @include('partials.assistant')
        @endif
    @endif
    @php
        $adminWa = (string) config('vita.admin_whatsapp', '');
        $upgradeUser = auth()->user();
        $defaultAiLimit = (int) config('vita.plans.free.ai_daily_tokens', 60000);
        $modalQuota = $aiQuota ?? [
            'plan' => 'free',
            'plan_label' => 'Free Plan',
            'multiplier_label' => '1×',
            'base_ai_limit' => $defaultAiLimit,
            'vibot_used' => 0,
            'voice_used' => 0,
            'total_used' => 0,
            'total_limit' => $defaultAiLimit,
        ];
        $baseAiLimit = (int) ($modalQuota['base_ai_limit'] ?? $defaultAiLimit);
        $waProMsg = "Halo Admin VITA, saya ingin upgrade akun ke VITA Pro Plan (5x kuota).\nNama: {$upgradeUser->name}\nEmail: {$upgradeUser->email}";
        $waUltraMsg = "Halo Admin VITA, saya ingin upgrade akun ke VITA Ultra Plan (10x kuota).\nNama: {$upgradeUser->name}\nEmail: {$upgradeUser->email}";
        $waSupportMsg = "Halo Admin VITA, saya pengguna Ultra Plan ingin bertanya terkait akun saya.\nNama: {$upgradeUser->name}\nEmail: {$upgradeUser->email}";
        $waProUrl = $adminWa !== '' ? 'https://wa.me/'.$adminWa.'?text='.rawurlencode($waProMsg) : null;
        $waUltraUrl = $adminWa !== '' ? 'https://wa.me/'.$adminWa.'?text='.rawurlencode($waUltraMsg) : null;
        $waSupportUrl = $adminWa !== '' ? 'https://wa.me/'.$adminWa.'?text='.rawurlencode($waSupportMsg) : null;
        $isUltraModal = ($modalQuota['plan'] ?? 'free') === 'ultra';
    @endphp
    <div class="modal fade vita-pro-modal" id="vitaUpgradeProModal" tabindex="-1" aria-labelledby="vitaUpgradeProTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title fs-5 fw-bold mb-0" style="color: #1C1917; letter-spacing: -0.02em;" id="vitaUpgradeProTitle">{{ $isUltraModal ? 'Paket & Kuota VITA' : 'Upgrade Paket VITA' }}</h2>
                        <p class="small mb-0 mt-1" style="color: #78716C;">{{ $isUltraModal ? 'Kamu sedang menggunakan paket tertinggi Ultra Plan (10× kredit AI).' : 'Satu pool kredit AI bulanan untuk ViBOT dan VITA Live Voice — naikkan hingga 5× atau 10× lipat.' }}</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="p-3 rounded-3 mb-3" style="background: #FAF9F6; border: 1px solid #E7E5E4; font-family: 'IBM Plex Mono', monospace;">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2" style="font-size: 0.8rem; color: #1C1917;">
                            <span>Kuota kredit AI siklus ini: <strong>{{ number_format((int) ($modalQuota['total_used'] ?? 0), 0, ',', '.') }}</strong> / {{ number_format((int) ($modalQuota['total_limit'] ?? $baseAiLimit), 0, ',', '.') }} kredit</span>
                            <span style="font-size: 0.74rem; color: #57534E;">{{ $modalQuota['plan_label'] ?? 'Free Plan' }} ({{ $modalQuota['multiplier_label'] ?? '1×' }})</span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-1" style="font-size: 0.72rem; color: #78716C;">
                            <span>ViBOT {{ number_format((int) ($modalQuota['vibot_used'] ?? 0), 0, ',', '.') }} · Voice {{ number_format((int) ($modalQuota['voice_used'] ?? 0), 0, ',', '.') }}</span>
                            <span>Reset setiap tgl 1 pukul 07:00 WIB @if (! empty($modalQuota['next_reset_label'])) · {{ $modalQuota['next_reset_label'] }} @endif</span>
                        </div>
                    </div>

                    <div class="border rounded-3 overflow-hidden mb-4" style="border-color: #E7E5E4 !important;">
                        <div class="table-responsive">
                            <table class="vita-pro-table">
                                <thead>
                                    <tr>
                                        <th>Fitur</th>
                                        <th>Free · 1×</th>
                                        <th style="color: #047857;">Pro · 5×</th>
                                        <th style="color: #B91C1C;">Ultra · 10× @if ($isUltraModal)<span class="ms-1" style="font-size: 0.68rem; padding: 1px 6px; border-radius: 999px; background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0;">Aktif</span>@endif</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="fw-medium" style="color: #1C1917;">Kuota Kredit AI Bulanan (ViBOT + Voice)</td>
                                        <td style="font-family: 'IBM Plex Mono', monospace; font-size: 0.76rem; color: #57534E;">{{ number_format($baseAiLimit, 0, ',', '.') }} / bln</td>
                                        <td style="font-family: 'IBM Plex Mono', monospace; font-size: 0.76rem; font-weight: 600; color: #047857;">{{ number_format($baseAiLimit * 5, 0, ',', '.') }} / bln</td>
                                        <td style="font-family: 'IBM Plex Mono', monospace; font-size: 0.76rem; font-weight: 600; color: #B91C1C;">{{ number_format($baseAiLimit * 10, 0, ',', '.') }} / bln</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-medium" style="color: #1C1917;">Tambah Jadwal Manual</td>
                                        <td style="font-family: 'IBM Plex Mono', monospace; font-size: 0.76rem; color: #57534E;">Unlimited</td>
                                        <td style="font-family: 'IBM Plex Mono', monospace; font-size: 0.76rem; font-weight: 600; color: #1C1917;">Unlimited</td>
                                        <td style="font-family: 'IBM Plex Mono', monospace; font-size: 0.76rem; font-weight: 600; color: #1C1917;">Unlimited</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-medium" style="color: #1C1917;">Burnout Shield &amp; WA</td>
                                        <td style="font-size: 0.78rem; color: #57534E;">Aktif</td>
                                        <td style="font-size: 0.78rem; font-weight: 600; color: #1C1917;">Aktif · Prioritas</td>
                                        <td style="font-size: 0.78rem; font-weight: 600; color: #1C1917;">Aktif · Prioritas</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if ($isUltraModal)
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 rounded-3" style="background: #FAF9F6; border: 1px solid #E7E5E4;">
                            <span class="small fw-semibold" style="color: #047857;">Paket tertinggi aktif (Ultra Plan · 10×)</span>
                            @if ($waSupportUrl)
                                <a href="{{ $waSupportUrl }}" target="_blank" rel="noopener noreferrer" class="small fw-semibold text-decoration-none" style="color: #1C1917;">
                                    <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Hubungi Admin via WhatsApp
                                </a>
                            @endif
                        </div>
                    @elseif ($waProUrl && $waUltraUrl)
                        <div class="d-grid gap-2 d-sm-flex">
                            @if (($modalQuota['plan'] ?? 'free') === 'free')
                                <a class="vita-pro-wa-btn flex-fill" style="background: #111315;" href="{{ $waProUrl }}" target="_blank" rel="noopener noreferrer">
                                    <i class="bi bi-whatsapp" aria-hidden="true"></i>
                                    <span>Upgrade Pro (5×) via WhatsApp</span>
                                </a>
                            @endif
                            <a class="vita-pro-wa-btn flex-fill" href="{{ $waUltraUrl }}" target="_blank" rel="noopener noreferrer">
                                <i class="bi bi-whatsapp" aria-hidden="true"></i>
                                <span>Upgrade Ultra (10×) via WhatsApp</span>
                            </a>
                        </div>
                    @else
                        <div class="p-3 rounded-3 small text-center" style="background: #FAF9F6; border: 1px solid #E7E5E4; color: #57534E;">
                            Hubungi admin VITA untuk aktivasi manual Pro (5×) atau Ultra (10×).
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <script>
        window.updateVitaQuotaCard = (usage) => {
            if (!usage || usage.is_pro) return;
            const pct = Math.max(0, Math.min(100, Number(usage.total_percent || 0)));
            const ring = document.getElementById('vita-pro-ring-fill');
            const meta = document.getElementById('vita-pro-meta-text');
            if (ring) {
                ring.setAttribute('stroke-dashoffset', String(100 - pct));
            }
            if (meta) {
                meta.textContent = `${pct}% terpakai`;
            }
        };
    </script>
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
                    if (nextMain || page.querySelector('.account-focus-shell')) {
                        window.location.assign(finalUrl.href);
                        return false;
                    }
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
            const focusedPaths = [
                new URL(@json(route('profile.edit'))).pathname,
                new URL(@json(route('plans.index'))).pathname,
            ];
            if (focusedPaths.some((path) => target.pathname === path || target.pathname.startsWith(path + '/'))) {
                return;
            }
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
                    if (sidebarBadge) {
                        sidebarBadge.textContent = result.pending_count;
                        sidebarBadge.classList.toggle('is-zero', result.pending_count === 0);
                    }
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
            if (!toggle) return;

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
<x-pwa-install-prompt />
@include('partials.pwa-sw')
</body>
</html>
