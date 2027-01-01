<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    @include('partials.pwa-head')
    <title>Masuk — VITA</title>
    @include('partials.seo-meta', [
        'seoTitle' => 'Masuk — VITA',
        'seoDescription' => 'Masuk ke akun VITA untuk melanjutkan penjadwalan harian, pemantauan Digital Fatigue, Burnout Shield, dan kolaborasi fokus bersama tim.',
    ])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #FAF9F6;
            --white: #FFFFFF;
            --charcoal: #111315;
            --charcoal-surface: #181B1F;
            --ink: #1C1917;
            --ink-secondary: #57534E;
            --ink-muted: #78716C;
            --border: #E7E5E4;
            --border-strong: #D6D3D1;
            --border-dark: rgba(255, 255, 255, 0.09);
            --accent: #E42313;
            --accent-hover: #C81E10;
            --danger-bg: #FEF2F2;
            --danger-border: #FECACA;
            --danger-text: #991B1B;
            --success-bg: #F0FDF4;
            --success-border: #BBF7D0;
            --success-text: #166534;
            --seg-study: #5B6EA6;
            --seg-focus: #E7E5E4;
            --seg-meal: #C68B42;
            --seg-rest: #34966A;
            --seg-sleep: #2C3038;
            --ease: cubic-bezier(0.22, 1, 0.36, 1);
        }

        *, *::before, *::after { box-sizing: border-box; }

        html {
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            font-size: 15px;
            line-height: 1.55;
            color: var(--ink);
            background-color: var(--bg);
        }

        a { color: inherit; text-decoration: none; }
        button, input { font: inherit; }

        .mono {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
        }

        /* Minimal Top Bar */
        .auth-header {
            height: 68px;
            background-color: var(--bg);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-inline: 32px;
            flex-shrink: 0;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1;
            color: var(--ink);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            font-weight: 500;
            color: var(--ink-secondary);
            padding: 6px 10px;
            border-radius: 8px;
            transition: color 160ms var(--ease), background-color 160ms var(--ease);
        }

        .back-link:hover {
            color: var(--ink);
            background-color: rgba(28, 25, 23, 0.05);
        }

        /* Split Screen Layout */
        .auth-split {
            flex: 1;
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
            min-height: calc(100vh - 68px);
        }

        /* Left Column: Form */
        .auth-form-pane {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 32px;
            background-color: var(--bg);
        }

        .auth-form-wrap {
            width: 100%;
            max-width: 420px;
            animation: fadeUp 400ms var(--ease) both;
        }

        .auth-title {
            margin: 0 0 8px;
            font-size: 32px;
            line-height: 1.12;
            font-weight: 800;
            letter-spacing: -0.03em;
            color: var(--ink);
        }

        .auth-subhead {
            margin: 0 0 28px;
            font-size: 14.5px;
            line-height: 1.55;
            color: var(--ink-secondary);
        }

        .alert {
            margin-bottom: 20px;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 500;
        }

        .alert-error {
            background-color: var(--danger-bg);
            border: 1px solid var(--danger-border);
            color: var(--danger-text);
        }

        .alert-success {
            background-color: var(--success-bg);
            border: 1px solid var(--success-border);
            color: var(--success-text);
        }

        .field {
            margin-bottom: 18px;
        }

        .field label {
            display: block;
            margin-bottom: 6px;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--ink);
        }

        .input {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background-color: var(--white);
            color: var(--ink);
            font-size: 14.5px;
            box-shadow: 0 1px 2px rgba(28, 25, 23, 0.03);
            transition: border-color 160ms var(--ease), box-shadow 160ms var(--ease);
        }

        .input::placeholder {
            color: #A8A29E;
        }

        .input:hover {
            border-color: var(--border-strong);
        }

        .input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(228, 35, 19, 0.12);
        }

        .input.is-invalid {
            border-color: #DC2626;
        }

        .input.is-invalid:focus {
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.14);
        }

        .field-error {
            margin-top: 6px;
            font-size: 12.5px;
            font-weight: 500;
            color: #DC2626;
        }

        /* Remember & Forgot Password Row */
        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 16px 0 24px;
        }

        .remember-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            font-weight: 500;
            color: var(--ink-secondary);
            cursor: pointer;
            user-select: none;
        }

        .remember-checkbox {
            appearance: none;
            -webkit-appearance: none;
            width: 16px;
            height: 16px;
            margin: 0;
            border-radius: 4px;
            border: 1.5px solid var(--border-strong);
            background-color: var(--white);
            display: inline-grid;
            place-content: center;
            cursor: pointer;
            transition: background-color 140ms var(--ease), border-color 140ms var(--ease), box-shadow 140ms var(--ease);
        }

        .remember-checkbox::before {
            content: '';
            width: 9px;
            height: 9px;
            transform: scale(0);
            transition: transform 120ms var(--ease);
            background-color: var(--white);
            clip-path: polygon(14% 44%, 0 65%, 50% 100%, 100% 16%, 80% 0%, 43% 62%);
        }

        .remember-checkbox:checked {
            background-color: var(--accent);
            border-color: var(--accent);
        }

        .remember-checkbox:checked::before {
            transform: scale(1);
        }

        .remember-checkbox:focus-visible {
            outline: none;
            box-shadow: 0 0 0 3px rgba(228, 35, 19, 0.16);
        }

        .forgot-link {
            font-size: 13.5px;
            font-weight: 600;
            color: var(--ink-secondary);
            transition: color 160ms var(--ease);
        }

        .forgot-link:hover {
            color: var(--accent);
        }

        .btn-submit {
            width: 100%;
            height: 46px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 1px solid var(--accent);
            border-radius: 8px;
            background-color: var(--accent);
            color: var(--white);
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(228, 35, 19, 0.2), 0 4px 12px rgba(228, 35, 19, 0.16);
            transition: background-color 160ms var(--ease), border-color 160ms var(--ease), transform 160ms var(--ease), box-shadow 160ms var(--ease);
        }

        .btn-submit svg {
            transition: transform 160ms var(--ease);
        }

        .btn-submit:hover {
            background-color: var(--accent-hover);
            border-color: var(--accent-hover);
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(228, 35, 19, 0.24), 0 8px 18px rgba(228, 35, 19, 0.2);
        }

        .btn-submit:hover svg {
            transform: translateX(3px);
        }

        .btn-submit:active {
            transform: scale(0.99);
        }

        .btn-submit:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        .auth-footer {
            margin: 24px 0 0;
            font-size: 14px;
            color: var(--ink-secondary);
        }

        .auth-footer a {
            font-weight: 600;
            color: var(--ink);
            text-decoration: underline;
            text-decoration-color: var(--border-strong);
            text-underline-offset: 3px;
            transition: color 160ms var(--ease), text-decoration-color 160ms var(--ease);
        }

        .auth-footer a:hover {
            color: var(--accent);
            text-decoration-color: var(--accent);
        }

        /* Right Column: Charcoal Visual Panel */
        .auth-visual-pane {
            position: relative;
            overflow: hidden;
            background-color: var(--charcoal);
            color: #F5F5F4;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 56px 48px;
        }

        .auth-visual-pane::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, 0.07) 1px, transparent 1px);
            background-size: 24px 24px;
            mask-image: radial-gradient(ellipse 85% 80% at 50% 45%, #000 30%, transparent 100%);
            -webkit-mask-image: radial-gradient(ellipse 85% 80% at 50% 45%, #000 30%, transparent 100%);
            pointer-events: none;
        }

        .visual-inner {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 440px;
            display: flex;
            flex-direction: column;
            gap: 32px;
            animation: fadeUp 460ms var(--ease) 80ms both;
        }

        .visual-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--white);
        }

        .visual-headline {
            margin: 16px 0 0;
            font-size: 26px;
            line-height: 1.22;
            font-weight: 600;
            letter-spacing: -0.025em;
            color: var(--white);
        }

        .value-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 18px;
        }

        .value-item {
            display: grid;
            grid-template-columns: 36px minmax(0, 1fr);
            gap: 14px;
            align-items: start;
        }

        .value-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background-color: rgba(228, 35, 19, 0.12);
            border: 1px solid rgba(228, 35, 19, 0.24);
            color: #F87171;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .value-title {
            margin: 0 0 2px;
            font-size: 14.5px;
            font-weight: 600;
            color: var(--white);
        }

        .value-desc {
            margin: 0;
            font-size: 13.5px;
            line-height: 1.5;
            color: #A1A1AA;
        }

        /* Mini SaaS Status Preview Card */
        .status-card {
            background-color: var(--charcoal-surface);
            border: 1px solid var(--border-dark);
            border-radius: 12px;
            padding: 18px 20px;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.3);
        }

        .status-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }

        .status-label {
            font-size: 12.5px;
            color: #A1A1AA;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 9px;
            border-radius: 999px;
            background-color: rgba(52, 211, 153, 0.12);
            color: #34D399;
            font-size: 11.5px;
            font-weight: 500;
        }

        .status-dot {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background-color: currentColor;
        }

        .status-figure {
            display: flex;
            align-items: baseline;
            gap: 8px;
            margin-bottom: 12px;
        }

        .status-value {
            font-size: 24px;
            font-weight: 500;
            color: var(--white);
            line-height: 1;
        }

        .status-meta {
            font-size: 12.5px;
            color: #A1A1AA;
        }

        .mini-rhythm-bar {
            display: flex;
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
            gap: 2px;
            margin-bottom: 10px;
            background-color: #20242A;
        }

        .mini-seg { height: 100%; }
        .seg-sleep { background-color: var(--seg-sleep); }
        .seg-study { background-color: var(--seg-study); }
        .seg-focus { background-color: var(--seg-focus); }
        .seg-meal { background-color: var(--seg-meal); }
        .seg-rest { background-color: var(--seg-rest); }
        .seg-pulse { background-color: var(--accent); }

        .status-footnote {
            font-size: 11.5px;
            color: #71717A;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 900px) {
            .auth-header { padding-inline: 20px; }
            .auth-split { grid-template-columns: 1fr; }
            .auth-form-pane { padding: 36px 20px 48px; align-items: flex-start; }
            .auth-visual-pane { display: none; }
        }

        @media (prefers-reduced-motion: reduce) {
            .auth-form-wrap, .visual-inner { animation: none; }
            .btn-submit, .btn-submit svg, .input, .back-link, .remember-checkbox, .remember-checkbox::before, .forgot-link { transition: none; }
            .btn-submit:hover { transform: none; }
        }
    </style>
</head>
<body>
    <header class="auth-header">
        <a class="brand" href="{{ route('home') }}">
            <svg width="26" height="26" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                <path d="M32 56.5C32 56.5 7 40.8 7 22.8C7 14.3 13.7 8 21.6 8C26.4 8 30.2 10.4 32 13.7C33.8 10.4 37.6 8 42.4 8C50.3 8 57 14.3 57 22.8C57 40.8 32 56.5 32 56.5Z" fill="#E42313"/>
                <path d="M7 31H19.5L23.5 38.5L30.5 18.5L37.5 41.5L42.5 31H57" stroke="#FDFBF7" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>VITA</span>
        </a>
        <a class="back-link" href="{{ route('home') }}">← Kembali ke beranda</a>
    </header>

    <main class="auth-split">
        <section class="auth-form-pane" aria-label="Formulir masuk akun">
            <div class="auth-form-wrap">
                <h1 class="auth-title">Masuk ke VITA</h1>
                <p class="auth-subhead">Lanjutkan personalisasi kesehatan dan produktivitasmu.</p>

                @if ($errors->any())
                    <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
                @endif
                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif

                <form method="post" action="{{ route('login.store') }}">
                    @csrf
                    <div class="field">
                        <label for="email">Email</label>
                        <input
                            class="input @error('email') is-invalid @enderror"
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            placeholder="nama@email.com"
                            autocomplete="username"
                            required
                            autofocus
                        >
                        @error('email')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="password">Kata sandi</label>
                        <input
                            class="input @error('password') is-invalid @enderror"
                            id="password"
                            name="password"
                            type="password"
                            placeholder="Masukkan kata sandi"
                            autocomplete="current-password"
                            required
                        >
                        @error('password')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-options">
                        <label class="remember-label" for="remember">
                            <input class="remember-checkbox" id="remember" name="remember" type="checkbox" value="1">
                            <span>Ingat saya</span>
                        </label>
                        <a class="forgot-link" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                    </div>

                    <button class="btn-submit" type="submit">
                        <span>Masuk</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </button>
                </form>

                <p class="auth-footer">
                    Belum punya akun?
                    <a href="{{ route('register') }}">Daftar sekarang</a>
                </p>
            </div>
        </section>

        <aside class="auth-visual-pane" aria-label="Ringkasan kapabilitas VITA">
            <div class="visual-inner">
                <div>
                    <div class="visual-brand">
                        <svg width="24" height="24" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                            <path d="M32 56.5C32 56.5 7 40.8 7 22.8C7 14.3 13.7 8 21.6 8C26.4 8 30.2 10.4 32 13.7C33.8 10.4 37.6 8 42.4 8C50.3 8 57 14.3 57 22.8C57 40.8 32 56.5 32 56.5Z" fill="#E42313"/>
                            <path d="M7 31H19.5L23.5 38.5L30.5 18.5L37.5 41.5L42.5 31H57" stroke="#FDFBF7" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>VITA Workspace</span>
                    </div>
                    <h2 class="visual-headline">Satu ritme terukur untuk kuliah, kerja, dan pemulihan</h2>
                </div>

                <ul class="value-list">
                    <li class="value-item">
                        <span class="value-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" x2="12" y1="19" y2="22"/></svg>
                        </span>
                        <div>
                            <h3 class="value-title">VITA Live Voice &amp; ViBOT</h3>
                            <p class="value-desc">Susun jadwal harian lewat interaksi suara dua arah atau chat teks cepat.</p>
                        </div>
                    </li>

                    <li class="value-item">
                        <span class="value-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <div>
                            <h3 class="value-title">Burnout Shield Otomatis</h3>
                            <p class="value-desc">Lindungi jam istirahat dengan deteksi overwork dan jeda pemulihan 15 menit.</p>
                        </div>
                    </li>

                    <li class="value-item">
                        <span class="value-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                        </span>
                        <div>
                            <h3 class="value-title">Pengingat WA H-15</h3>
                            <p class="value-desc">Notifikasi WhatsApp 15 menit sebelum jadwal agar transisi aktivitas tetap tenang.</p>
                        </div>
                    </li>
                </ul>

                <div class="status-card">
                    <div class="status-card-top">
                        <span class="status-label">Skor Kelelahan</span>
                        <span class="status-pill mono">
                            <span class="status-dot" aria-hidden="true"></span>
                            <span>Aman</span>
                        </span>
                    </div>
                    <div class="status-figure mono">
                        <span class="status-value">34/100</span>
                        <span class="status-meta">• Energi optimal</span>
                    </div>
                    <div class="mini-rhythm-bar" aria-hidden="true">
                        <div class="mini-seg seg-sleep" style="width: 24%"></div>
                        <div class="mini-seg seg-study" style="width: 15%"></div>
                        <div class="mini-seg seg-focus" style="width: 20%"></div>
                        <div class="mini-seg seg-meal" style="width: 7%"></div>
                        <div class="mini-seg seg-focus" style="width: 13%"></div>
                        <div class="mini-seg seg-pulse" style="width: 3%"></div>
                        <div class="mini-seg seg-rest" style="width: 9%"></div>
                        <div class="mini-seg seg-sleep" style="width: 9%"></div>
                    </div>
                    <div class="status-footnote mono">Burnout Shield aktif · Batas tidur 23:00 WIB</div>
                </div>
            </div>
        </aside>
    </main>
    @include('partials.pwa-sw')
</body>
</html>
