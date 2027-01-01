<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    @include('partials.pwa-head')
    <title>404 · Halaman Tidak Ditemukan · VITA</title>
    @include('partials.seo-meta', [
        'seoTitle' => '404 · Halaman Tidak Ditemukan · VITA',
        'seoDescription' => 'Halaman yang kamu cari tidak ditemukan atau sudah dipindahkan. Kembali ke beranda VITA untuk melanjutkan aktivitasmu.',
    ])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        :root {
            --bg: #FAF9F6;
            --surface: #FFFFFF;
            --surface-soft: #F5F2EC;
            --charcoal: #111315;
            --ink: #1C1917;
            --ink-soft: #57534E;
            --muted: #78716C;
            --border: rgba(28, 25, 23, 0.11);
            --border-strong: rgba(28, 25, 23, 0.18);
            --red: #E42313;
            --red-hover: #C81D0F;
            --red-soft: rgba(228, 35, 19, 0.08);
            --green: #047857;
            --green-soft: #ECFDF5;
            --mono: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            --sans: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            --ease: cubic-bezier(0.22, 1, 0.36, 1);
        }

        body {
            margin: 0;
            min-height: 100vh;
            background-color: var(--bg);
            background-image: radial-gradient(rgba(17, 19, 21, 0.075) 1px, transparent 1px);
            background-size: 24px 24px;
            color: var(--ink);
            font-family: var(--sans);
            display: flex;
            flex-direction: column;
            -webkit-font-smoothing: antialiased;
        }

        .mono {
            font-family: var(--mono);
            font-variant-numeric: tabular-nums;
        }

        /* Navbar */
        .err-nav {
            position: sticky;
            top: 0;
            z-index: 20;
            background: rgba(250, 249, 246, 0.88);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
        }

        .err-nav-inner {
            max-width: 1120px;
            margin: 0 auto;
            padding: 16px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .err-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            color: var(--charcoal);
            text-decoration: none;
        }

        .err-nav-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--ink-soft);
            text-decoration: none;
            padding: 7px 14px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: rgba(255, 255, 255, 0.8);
            transition: background-color 160ms var(--ease), color 160ms var(--ease), border-color 160ms var(--ease);
        }

        .err-nav-link:hover {
            background: #FFFFFF;
            color: var(--charcoal);
            border-color: var(--border-strong);
        }

        /* Main Split Layout */
        .err-main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 24px 64px;
        }

        .err-grid {
            width: 100%;
            max-width: 1040px;
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
            gap: 48px;
            align-items: center;
        }

        /* Left Column */
        .err-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 13px;
            border-radius: 999px;
            background: #FFFFFF;
            border: 1px solid var(--border);
            font-size: 0.74rem;
            font-weight: 600;
            color: var(--ink-soft);
            box-shadow: 0 1px 2px rgba(17, 19, 21, 0.04);
        }

        .err-pill-dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: var(--red);
            flex-shrink: 0;
        }

        .err-code {
            margin: 18px 0 0;
            font-size: clamp(3.5rem, 7vw, 5.25rem);
            font-weight: 700;
            line-height: 0.98;
            letter-spacing: -0.05em;
            color: var(--charcoal);
        }

        .err-heading {
            margin: 14px 0 0;
            font-size: clamp(1.7rem, 3vw, 2.35rem);
            font-weight: 800;
            line-height: 1.14;
            letter-spacing: -0.03em;
            color: var(--charcoal);
        }

        .err-heading-accent {
            color: var(--red);
            text-decoration: underline;
            text-decoration-color: rgba(228, 35, 19, 0.28);
            text-decoration-thickness: 4px;
            text-underline-offset: 5px;
        }

        .err-desc {
            margin: 16px 0 0;
            max-width: 460px;
            font-size: 0.98rem;
            line-height: 1.65;
            color: var(--ink-soft);
        }

        .err-path-chip {
            display: inline-block;
            margin: 0 2px;
            padding: 1px 8px;
            border-radius: 6px;
            background: #FFFFFF;
            border: 1px solid var(--border);
            font-size: 0.84rem;
            color: var(--charcoal);
            word-break: break-all;
        }

        .err-actions {
            margin-top: 28px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }

        .err-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 22px;
            border-radius: 12px;
            font-family: var(--sans);
            font-size: 0.9rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: transform 160ms var(--ease), background-color 160ms var(--ease), border-color 160ms var(--ease), box-shadow 160ms var(--ease);
        }

        .err-btn-primary {
            background: var(--red);
            color: #FFFFFF;
            border: 1px solid var(--red);
            box-shadow: 0 6px 16px rgba(228, 35, 19, 0.18);
        }

        .err-btn-primary:hover {
            background: var(--red-hover);
            border-color: var(--red-hover);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(228, 35, 19, 0.24);
        }

        .err-btn-secondary {
            background: #FFFFFF;
            color: var(--charcoal);
            border: 1px solid var(--border-strong);
        }

        .err-btn-secondary:hover {
            background: var(--surface-soft);
            transform: translateY(-1px);
        }

        /* Right Column: VITA Diagnostic Card */
        .err-card-wrap {
            position: relative;
        }

        .err-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 24px;
            box-shadow:
                0 1px 2px rgba(17, 19, 21, 0.04),
                0 12px 32px rgba(17, 19, 21, 0.06);
        }

        .err-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 16px;
            border-bottom: 1px solid rgba(28, 25, 23, 0.07);
        }

        .err-card-title {
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--charcoal);
        }

        .err-card-sub {
            font-size: 0.75rem;
            color: var(--muted);
            margin-top: 2px;
        }

        .err-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            background: var(--red-soft);
            border: 1px solid rgba(228, 35, 19, 0.2);
            color: #B91C1C;
            font-size: 0.72rem;
            font-weight: 600;
            white-space: nowrap;
        }

        /* Pulse visual */
        .err-pulse-box {
            margin-top: 18px;
            padding: 18px 16px;
            border-radius: 14px;
            background: var(--bg);
            border: 1px solid var(--border);
        }

        .err-pulse-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 0.74rem;
            color: var(--muted);
            margin-bottom: 10px;
        }

        .err-pulse-svg {
            width: 100%;
            height: 62px;
            display: block;
        }

        .err-pulse-line {
            stroke-dasharray: 420;
            stroke-dashoffset: 420;
            animation: drawPulse 2.4s var(--ease) forwards;
        }

        @keyframes drawPulse {
            to {
                stroke-dashoffset: 0;
            }
        }

        /* Quick links inside card */
        .err-shortcuts-label {
            margin: 18px 0 10px;
            font-size: 0.74rem;
            font-weight: 600;
            color: var(--muted);
        }

        .err-shortcuts {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .err-shortcut {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 14px;
            border-radius: 12px;
            background: #FFFFFF;
            border: 1px solid var(--border);
            color: var(--charcoal);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            transition: background-color 150ms var(--ease), border-color 150ms var(--ease), transform 150ms var(--ease);
        }

        .err-shortcut:hover {
            background: var(--bg);
            border-color: var(--border-strong);
            transform: translateX(2px);
        }

        .err-shortcut-path {
            font-size: 0.74rem;
            color: var(--muted);
            font-weight: 500;
        }

        /* Floating dark pill echoing landing page */
        .err-float-badge {
            margin-top: 14px;
            margin-left: auto;
            width: fit-content;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border-radius: 999px;
            background: var(--charcoal);
            color: #F5F5F4;
            font-size: 0.74rem;
            font-weight: 500;
            box-shadow: 0 8px 20px rgba(17, 19, 21, 0.16);
        }

        .err-float-dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #34D399;
        }

        /* Footer */
        .err-footer {
            padding: 20px 24px 28px;
            text-align: center;
            font-size: 0.78rem;
            color: var(--muted);
        }

        .err-footer strong {
            color: var(--charcoal);
        }

        @media (max-width: 860px) {
            .err-main {
                padding: 32px 20px 48px;
                align-items: flex-start;
            }

            .err-grid {
                grid-template-columns: 1fr;
                gap: 32px;
            }

            .err-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .err-btn {
                width: 100%;
            }

            .err-float-badge {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    @php
        $requestedPath = '/' . ltrim(request()->path(), '/');
        $dashboardUrl = auth()->check()
            ? (auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard'))
            : route('login');
    @endphp

    <header class="err-nav">
        <div class="err-nav-inner">
            <a href="{{ url('/') }}" class="err-brand">
                <img src="{{ asset('favicon.svg') }}?v=2" alt="VITA" width="26" height="26">
                <span>VITA</span>
            </a>
            <a href="{{ url('/') }}" class="err-nav-link">
                <span aria-hidden="true">←</span>
                <span>Beranda</span>
            </a>
        </div>
    </header>

    <main class="err-main">
        <div class="err-grid">
            <section>
                <div class="err-pill mono">
                    <span class="err-pill-dot" aria-hidden="true"></span>
                    <span>ERROR 404 · HALAMAN TIDAK DITEMUKAN</span>
                </div>

                <div class="err-code mono">404</div>

                <h1 class="err-heading">
                    Halaman ini <span class="err-heading-accent">keluar dari jadwal.</span>
                </h1>

                <p class="err-desc">
                    Maaf, halaman <span class="err-path-chip mono">{{ $requestedPath }}</span> tidak ditemukan, sudah dipindahkan, atau alamat URL-nya kurang tepat. Mari kembali ke jalur produktifmu.
                </p>

                <div class="err-actions">
                    <a href="{{ url('/') }}" class="err-btn err-btn-primary">
                        <span>Kembali ke Beranda</span>
                        <span aria-hidden="true">→</span>
                    </a>

                    @auth
                        <a href="{{ $dashboardUrl }}" class="err-btn err-btn-secondary">
                            <span>Buka Dashboard</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="err-btn err-btn-secondary">
                            <span>Masuk ke VITA</span>
                        </a>
                    @endauth
                </div>
            </section>

            <aside class="err-card-wrap" aria-label="Diagnostik rute dan tautan cepat">
                <div class="err-card">
                    <div class="err-card-head">
                        <div>
                            <div class="err-card-title">Diagnostik Rute VITA</div>
                            <div class="err-card-sub mono">HTTP 404 · Not Found</div>
                        </div>
                        <span class="err-status-badge mono">
                            <span class="err-pill-dot" aria-hidden="true"></span>
                            Rute kosong
                        </span>
                    </div>

                    <div class="err-pulse-box">
                        <div class="err-pulse-meta mono">
                            <span>Sinyal halaman</span>
                            <span>0 / 100 · Terputus</span>
                        </div>
                        <svg class="err-pulse-svg" viewBox="0 0 360 62" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Grafik sinyal rute terputus">
                            <line x1="0" y1="31" x2="360" y2="31" stroke="rgba(28,25,23,0.09)" stroke-width="1" stroke-dasharray="4 4"/>
                            <path
                                class="err-pulse-line"
                                d="M4 31 H74 L86 31 L96 14 L108 50 L120 8 L132 42 L142 31 H212"
                                stroke="#E42313"
                                stroke-width="2.6"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                            <circle cx="218" cy="31" r="4" fill="#E42313"/>
                            <line x1="228" y1="31" x2="354" y2="31" stroke="rgba(28,25,23,0.22)" stroke-width="2" stroke-dasharray="5 6" stroke-linecap="round"/>
                        </svg>
                    </div>

                    <div class="err-shortcuts-label">Mungkin halaman ini yang kamu cari?</div>
                    <div class="err-shortcuts">
                        <a href="{{ url('/') }}" class="err-shortcut">
                            <span>Halaman Utama VITA</span>
                            <span class="err-shortcut-path mono">/ →</span>
                        </a>
                        @auth
                            <a href="{{ $dashboardUrl }}" class="err-shortcut">
                                <span>Dashboard Harian</span>
                                <span class="err-shortcut-path mono">/dashboard →</span>
                            </a>
                            @if (! auth()->user()->isAdmin())
                                <a href="{{ route('vibot.index') }}" class="err-shortcut">
                                    <span>ViBOT Chat AI</span>
                                    <span class="err-shortcut-path mono">/vibot →</span>
                                </a>
                                <a href="{{ route('plans.index') }}" class="err-shortcut">
                                    <span>Paket &amp; Kuota AI</span>
                                    <span class="err-shortcut-path mono">/plans →</span>
                                </a>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="err-shortcut">
                                <span>Masuk ke Akun</span>
                                <span class="err-shortcut-path mono">/login →</span>
                            </a>
                            <a href="{{ route('register') }}" class="err-shortcut">
                                <span>Daftar Akun Baru</span>
                                <span class="err-shortcut-path mono">/register →</span>
                            </a>
                        @endauth
                    </div>
                </div>

                <div class="err-float-badge mono">
                    <span class="err-float-dot" aria-hidden="true"></span>
                    <span>Sistem VITA Aktif · Siap Membantu</span>
                </div>
            </aside>
        </div>
    </main>

    <footer class="err-footer">
        <strong>VITA</strong> — Virtual Intelligent Assistant
    </footer>
</body>
</html>
