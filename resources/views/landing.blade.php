<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    @include('partials.pwa-head')
    <title>VITA — Pengatur Aktivitas Harian &amp; Perisai Burnout</title>
    @include('partials.seo-meta', [
        'seoTitle' => 'VITA — Pengatur Aktivitas Harian & Perisai Burnout',
        'seoDescription' => 'Atur kuliah, kerja, olahraga, makan, dan istirahat tanpa burnout bersama VITA. Agen AI suara & chat dengan Burnout Shield dan pemantauan fokus tim.',
    ])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #F7F4EE;
            --white: #FFFFFF;
            --surface: #FDFBF7;
            --surface-raised: #EFE9DF;
            --charcoal: #111315;
            --charcoal-surface: #181B1F;
            --charcoal-raised: #20242A;
            --ink: #1F1B16;
            --ink-secondary: #5E554A;
            --ink-muted: #6E655A;
            --hairline: rgba(31, 27, 22, 0.08);
            --hairline-strong: rgba(31, 27, 22, 0.14);
            --hairline-dark: rgba(255, 255, 255, 0.09);
            --hairline-dark-strong: rgba(255, 255, 255, 0.16);
            --accent: #E42313;
            --accent-hover: #C81E10;
            --accent-soft: rgba(228, 35, 19, 0.08);
            --accent-ink: #B91C1C;
            --positive: #1F6F4A;
            --positive-bg: rgba(31, 111, 74, 0.09);
            --seg-study: #4E5D8C;
            --seg-focus: #1F1B16;
            --seg-meal: #B27A34;
            --seg-rest: #2F7D57;
            --seg-sleep: #D8D0C4;
            --ease: cubic-bezier(0.22, 1, 0.36, 1);
            --shadow-sm: 0 1px 2px rgba(31, 27, 22, 0.05);
            --shadow-card: 0 1px 2px rgba(31, 27, 22, 0.04), 0 6px 16px rgba(31, 27, 22, 0.04);
            --shadow-card-hover: 0 2px 4px rgba(31, 27, 22, 0.05), 0 12px 28px rgba(31, 27, 22, 0.07);
            --shadow-panel: 0 1px 2px rgba(31, 27, 22, 0.04), 0 10px 24px rgba(31, 27, 22, 0.05), 0 24px 48px rgba(31, 27, 22, 0.07);
            --shadow-panel-hover: 0 2px 4px rgba(31, 27, 22, 0.05), 0 14px 32px rgba(31, 27, 22, 0.07), 0 32px 56px rgba(31, 27, 22, 0.09);
            --shadow-float: 0 4px 12px rgba(31, 27, 22, 0.08), 0 12px 24px rgba(31, 27, 22, 0.07);
        }

        *, *::before, *::after { box-sizing: border-box; }

        html {
            scroll-behavior: smooth;
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
        }

        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            font-size: 15px;
            line-height: 1.6;
            font-weight: 400;
            color: var(--ink);
            background-color: var(--bg);
        }

        a { color: inherit; text-decoration: none; }

        button { font: inherit; color: inherit; }

        :focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        section[id] { scroll-margin-top: 92px; }

        .mono {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
        }

        .container {
            width: 100%;
            max-width: 1160px;
            margin-inline: auto;
            padding-inline: 24px;
        }

        /* Navigation */
        .site-header {
            position: sticky;
            top: 0;
            z-index: 40;
            background-color: rgba(250, 249, 246, 0.88);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(231, 229, 228, 0.9);
        }

        .nav-inner {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            height: 76px;
            gap: 24px;
        }

        .brand {
            justify-self: start;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1;
            color: #1C1917;
            flex-shrink: 0;
        }

        .site-header nav {
            justify-self: center;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 8px;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .nav-links a {
            display: inline-flex;
            align-items: center;
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 15px;
            font-weight: 500;
            color: #44403C;
            transition: color 160ms var(--ease), background-color 160ms var(--ease);
        }

        .nav-links a:hover {
            color: #0C0A09;
            background-color: rgba(28, 25, 23, 0.05);
        }

        .nav-actions {
            justify-self: end;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-nav-login {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 42px;
            padding-inline: 20px;
            border-radius: 999px;
            border: 1px solid #D6D3D1;
            background-color: rgba(255, 255, 255, 0.9);
            font-size: 14.5px;
            font-weight: 600;
            color: #292524;
            box-shadow: 0 1px 2px rgba(28, 25, 23, 0.04);
            transition: background-color 160ms var(--ease), border-color 160ms var(--ease), color 160ms var(--ease), transform 160ms var(--ease);
        }

        .btn-nav-login:hover {
            background-color: #FFFFFF;
            border-color: #A8A29E;
            color: #0C0A09;
            transform: translateY(-1px);
        }

        .btn-nav-login:active { transform: scale(0.98); }

        .btn-nav-cta {
            height: 42px;
            padding-inline: 20px;
            border-radius: 999px;
            font-size: 14.5px;
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(228, 35, 19, 0.24), 0 6px 16px rgba(228, 35, 19, 0.14);
        }

        .btn-nav-cta:hover {
            box-shadow: 0 3px 8px rgba(228, 35, 19, 0.3), 0 10px 22px rgba(228, 35, 19, 0.18);
        }

        .btn:hover svg.icon-arrow-ur {
            transform: translate(2px, -2px);
        }

        .nav-toggle {
            display: none;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: 1px solid var(--hairline-strong);
            background: var(--white);
            cursor: pointer;
            transition: background-color 160ms var(--ease), border-color 160ms var(--ease);
        }

        .nav-toggle:hover { background: var(--surface-raised); }

        .mobile-drawer {
            display: none;
            border-top: 1px solid var(--hairline);
            background: var(--bg);
            padding: 16px 24px 24px;
        }

        .mobile-drawer.is-open { display: block; }

        .mobile-drawer ul {
            list-style: none;
            margin: 0 0 16px;
            padding: 0;
            display: grid;
            gap: 4px;
        }

        .mobile-drawer li a {
            display: block;
            padding: 10px 0;
            font-size: 15px;
            color: var(--ink-secondary);
            border-bottom: 1px solid var(--hairline);
        }

        .mobile-drawer-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            padding-top: 8px;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-radius: 8px;
            font-weight: 500;
            line-height: 1;
            border: 1px solid transparent;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 180ms var(--ease), border-color 180ms var(--ease), color 180ms var(--ease), box-shadow 180ms var(--ease), transform 180ms var(--ease);
        }

        .btn svg {
            transition: transform 180ms var(--ease);
        }

        .btn:hover svg.icon-arrow {
            transform: translateX(3px);
        }

        .btn:active { transform: scale(0.98); }

        .btn-sm {
            height: 36px;
            padding-inline: 16px;
            font-size: 14px;
        }

        .btn-lg {
            height: 44px;
            padding-inline: 20px;
            font-size: 15px;
        }

        .btn-pill {
            border-radius: 999px;
        }

        .btn-primary {
            background-color: var(--accent);
            border-color: var(--accent);
            color: var(--white);
            box-shadow: 0 1px 2px rgba(228, 35, 19, 0.18), 0 4px 12px rgba(31, 27, 22, 0.08);
        }

        .btn-primary:hover {
            background-color: var(--accent-hover);
            border-color: var(--accent-hover);
            color: var(--white);
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(228, 35, 19, 0.22), 0 8px 20px rgba(31, 27, 22, 0.12);
        }

        .btn-secondary {
            background-color: var(--white);
            border-color: var(--hairline-strong);
            color: var(--ink);
            box-shadow: var(--shadow-sm);
        }

        .btn-secondary:hover {
            background-color: var(--surface);
            border-color: rgba(31, 27, 22, 0.26);
            transform: translateY(-1px);
            box-shadow: var(--shadow-card);
        }

        .btn-light {
            background-color: var(--white);
            border-color: var(--white);
            color: var(--charcoal);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
        }

        .btn-light:hover {
            background-color: var(--bg);
            border-color: var(--bg);
            transform: translateY(-1px);
        }

        /* Hero with Subtle Architectural Dot-Grid */
        .hero {
            position: relative;
            overflow: clip;
            padding-block: 64px 88px;
            background-color: var(--bg);
            border-bottom: 1px solid var(--hairline);
        }

        .hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(31, 27, 22, 0.11) 1px, transparent 1px);
            background-size: 24px 24px;
            mask-image: radial-gradient(ellipse 85% 75% at 50% 42%, #000 35%, transparent 100%);
            -webkit-mask-image: radial-gradient(ellipse 85% 75% at 50% 42%, #000 35%, transparent 100%);
            pointer-events: none;
        }

        .hero-grid {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: minmax(0, 0.92fr) minmax(0, 1.08fr);
            gap: 48px;
            align-items: center;
            min-height: min(640px, calc(100vh - 160px));
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            margin-bottom: 20px;
            border-radius: 999px;
            background: var(--white);
            border: 1px solid var(--hairline-strong);
            box-shadow: var(--shadow-sm);
            font-size: 12px;
            font-weight: 500;
            color: var(--ink-secondary);
            animation: fadeUp 420ms var(--ease) both;
        }

        .badge-dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: var(--accent);
            box-shadow: 0 0 0 3px rgba(228, 35, 19, 0.14);
            flex-shrink: 0;
        }

        .hero-title {
            margin: 0 0 20px;
            font-size: clamp(36px, 4.5vw, 54px);
            line-height: 1.08;
            font-weight: 800;
            letter-spacing: -0.032em;
            color: #1C1917;
            max-width: 15.5ch;
            animation: fadeUp 460ms var(--ease) 60ms both;
        }

        .hero-accent {
            color: #DC2626;
            text-decoration: underline;
            text-decoration-color: rgba(220, 38, 38, 0.24);
            text-decoration-thickness: 3px;
            text-underline-offset: 6px;
        }

        .hero-subhead {
            margin: 0 0 32px;
            font-size: 17px;
            line-height: 1.65;
            font-weight: 400;
            color: #57534E;
            max-width: 46ch;
            animation: fadeUp 460ms var(--ease) 120ms both;
        }

        .hero-subhead strong {
            font-weight: 600;
            color: #1C1917;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            animation: fadeUp 460ms var(--ease) 180ms both;
        }

        .hero-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 28px;
            animation: fadeUp 480ms var(--ease) 220ms both;
        }

        .hero-pill-item {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 12px;
            border-radius: 999px;
            background: var(--white);
            border: 1px solid #E7E5E4;
            box-shadow: 0 1px 2px rgba(28, 25, 23, 0.05);
            font-size: 13px;
            font-weight: 600;
            color: #292524;
            transition: border-color 180ms var(--ease), color 180ms var(--ease), transform 180ms var(--ease), box-shadow 180ms var(--ease);
        }

        .hero-pill-item svg {
            color: var(--accent);
            flex-shrink: 0;
            transition: transform 180ms var(--ease);
        }

        .hero-pill-item:hover {
            border-color: #D6D3D1;
            color: #0C0A09;
            transform: translateY(-1px);
            box-shadow: 0 2px 6px rgba(28, 25, 23, 0.08);
        }

        /* Product Preview: VITA Daily Rhythm */
        .preview-stage {
            position: relative;
            padding-bottom: 16px;
            animation: fadeUp 520ms var(--ease) 140ms both;
        }

        .preview-panel {
            background: var(--white);
            border: 1px solid var(--hairline-strong);
            border-radius: 16px;
            padding: 20px;
            box-shadow: var(--shadow-panel);
            transition: transform 240ms var(--ease), box-shadow 240ms var(--ease), border-color 240ms var(--ease);
        }

        .preview-panel:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-panel-hover);
            border-color: rgba(31, 27, 22, 0.2);
        }

        .floating-chip {
            position: absolute;
            right: 20px;
            bottom: 0;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border-radius: 10px;
            background: var(--charcoal);
            color: var(--bg);
            border: 1px solid rgba(255, 255, 255, 0.12);
            box-shadow: var(--shadow-float);
            font-size: 12px;
            font-weight: 500;
            transition: transform 240ms var(--ease);
        }

        .preview-stage:hover .floating-chip {
            transform: translateY(-2px);
        }

        .floating-chip-dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #34D399;
            box-shadow: 0 0 0 3px rgba(52, 211, 153, 0.18);
            flex-shrink: 0;
        }

        .floating-chip-meta {
            color: #A1A1AA;
            font-weight: 400;
        }

        .preview-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--hairline);
        }

        .preview-title-group {
            display: flex;
            align-items: baseline;
            gap: 10px;
            flex-wrap: wrap;
        }

        .preview-title {
            font-size: 15px;
            font-weight: 500;
            color: var(--ink);
        }

        .preview-date {
            font-size: 12px;
            color: var(--ink-muted);
        }

        .shield-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 500;
            color: var(--positive);
            background: var(--positive-bg);
            padding: 4px 10px;
            border-radius: 6px;
            white-space: nowrap;
        }

        .status-dot {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: currentColor;
            flex-shrink: 0;
        }

        /* Signature 24h Rhythm Bar */
        .rhythm-block {
            padding: 16px 0;
            border-bottom: 1px solid var(--hairline);
        }

        .rhythm-meta {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 10px;
        }

        .rhythm-label {
            font-size: 13px;
            color: var(--ink-secondary);
        }

        .fatigue-readout {
            display: flex;
            align-items: baseline;
            gap: 8px;
        }

        .fatigue-score {
            font-size: 18px;
            font-weight: 500;
            color: var(--ink);
        }

        .fatigue-unit {
            font-size: 12px;
            color: var(--ink-muted);
        }

        .rhythm-bar {
            display: flex;
            height: 10px;
            border-radius: 4px;
            overflow: hidden;
            background: var(--surface-raised);
            gap: 2px;
            margin-bottom: 8px;
        }

        .rhythm-seg { height: 100%; }
        .seg-sleep { background: var(--seg-sleep); }
        .seg-study { background: var(--seg-study); }
        .seg-focus { background: var(--seg-focus); }
        .seg-meal { background: var(--seg-meal); }
        .seg-rest { background: var(--seg-rest); }
        .seg-pulse { background: var(--accent); }

        .rhythm-ticks {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: var(--ink-muted);
        }

        .legend-swatch {
            width: 8px;
            height: 8px;
            border-radius: 2px;
            flex-shrink: 0;
        }

        /* Schedule Rows inside Preview */
        .schedule-list {
            list-style: none;
            margin: 0;
            padding: 6px 0;
        }

        .schedule-row {
            display: grid;
            grid-template-columns: 8px 46px minmax(0, 1fr) auto;
            align-items: center;
            gap: 12px;
            padding: 12px 6px;
            border-radius: 8px;
            transition: background-color 160ms var(--ease);
        }

        .schedule-row:hover {
            background-color: var(--surface);
        }

        .schedule-row + .schedule-row {
            border-top: 1px solid var(--hairline);
            border-top-left-radius: 0;
            border-top-right-radius: 0;
        }

        .schedule-time {
            font-size: 12px;
            color: var(--ink-muted);
            white-space: nowrap;
        }

        .schedule-main { min-width: 0; }

        .schedule-name {
            font-size: 14px;
            font-weight: 500;
            color: var(--ink);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .schedule-cat {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: var(--ink-muted);
            margin-top: 2px;
        }

        .schedule-dur {
            font-size: 12px;
            color: var(--ink-secondary);
            text-align: right;
            white-space: nowrap;
        }

        /* Rationale Box (Human-in-the-Loop) */
        .rationale-box {
            margin-top: 8px;
            margin-bottom: 12px;
            background: var(--bg);
            border: 1px solid var(--hairline);
            border-left: 3px solid var(--accent);
            border-radius: 8px;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .rationale-text {
            margin: 0;
            font-size: 12.5px;
            line-height: 1.45;
            color: var(--ink-secondary);
        }

        .rationale-text strong {
            font-weight: 600;
            color: var(--ink);
            margin-right: 6px;
        }

        .rationale-tag {
            font-size: 11px;
            color: var(--accent-ink);
            white-space: nowrap;
            flex-shrink: 0;
        }

        /* Section Backgrounds & Shared Typography */
        .section {
            padding-block: 96px;
            border-bottom: 1px solid var(--hairline);
        }

        .section-white { background-color: var(--white); }

        .section-paper { background-color: var(--bg); }

        .section-dark {
            position: relative;
            background-color: var(--charcoal);
            color: var(--bg);
            border-bottom: 1px solid var(--hairline-dark);
        }

        .section-dark::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, 0.06) 1px, transparent 1px);
            background-size: 28px 28px;
            mask-image: radial-gradient(ellipse 90% 80% at 50% 50%, #000 30%, transparent 100%);
            -webkit-mask-image: radial-gradient(ellipse 90% 80% at 50% 50%, #000 30%, transparent 100%);
            pointer-events: none;
        }

        .section-dark > .container {
            position: relative;
            z-index: 1;
        }

        .section-kicker {
            font-size: 13px;
            font-weight: 500;
            color: var(--ink-muted);
            margin: 0 0 12px;
        }

        .section-dark .section-kicker {
            color: #A1A1AA;
        }

        .section-heading {
            margin: 0 0 16px;
            font-size: clamp(28px, 3.2vw, 36px);
            line-height: 1.15;
            font-weight: 500;
            letter-spacing: -0.02em;
            color: var(--ink);
            max-width: 24ch;
        }

        .section-dark .section-heading {
            color: var(--white);
        }

        .section-lead {
            margin: 0;
            font-size: 16px;
            line-height: 1.65;
            color: var(--ink-secondary);
            max-width: 56ch;
        }

        .section-dark .section-lead {
            color: #A1A1AA;
        }

        /* Problems Section: 3 Clean Elevated White Cards */
        .problem-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 24px;
            margin-top: 48px;
        }

        .problem-card {
            background: var(--white);
            border: 1px solid var(--hairline-strong);
            border-radius: 12px;
            padding: 28px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            box-shadow: var(--shadow-card);
            transition: transform 200ms var(--ease), border-color 200ms var(--ease), box-shadow 200ms var(--ease);
        }

        .problem-card:hover {
            transform: translateY(-2px);
            border-color: rgba(31, 27, 22, 0.22);
            box-shadow: var(--shadow-card-hover);
        }

        .problem-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .problem-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 1px solid var(--hairline);
            background: var(--bg);
            color: var(--ink);
            flex-shrink: 0;
        }

        .problem-icon-accent {
            background: var(--accent-soft);
            border-color: rgba(228, 35, 19, 0.16);
            color: var(--accent);
        }

        .item-index {
            font-size: 12px;
            color: var(--ink-muted);
        }

        .item-title {
            margin: 0;
            font-size: 18px;
            line-height: 1.3;
            font-weight: 500;
            color: var(--ink);
        }

        .item-body {
            margin: 0;
            font-size: 14px;
            line-height: 1.65;
            color: var(--ink-secondary);
        }

        /* Features Section: Warm Paper with Crisp White Cards */
        .section-header-split {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 24px;
            margin-bottom: 48px;
        }

        .feature-lead-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .feature-card {
            background: var(--white);
            border: 1px solid var(--hairline-strong);
            border-radius: 12px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            box-shadow: var(--shadow-card);
            transition: transform 200ms var(--ease), border-color 200ms var(--ease), box-shadow 200ms var(--ease);
        }

        .feature-card:hover {
            transform: translateY(-2px);
            border-color: rgba(31, 27, 22, 0.24);
            box-shadow: var(--shadow-card-hover);
        }

        .feature-card-primary {
            padding: 28px;
        }

        .feature-head {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .icon-slot {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            color: var(--ink-muted);
            flex-shrink: 0;
            transition: color 180ms var(--ease);
        }

        .feature-card:hover .icon-slot {
            color: var(--accent);
        }

        .feature-meta {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid var(--hairline);
            font-size: 12px;
            color: var(--ink-muted);
        }

        .feature-sub-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        /* How it works: Dark Charcoal Accent Section */
        .steps-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 24px;
            margin-top: 48px;
        }

        .step-card {
            background: var(--charcoal-surface);
            border: 1px solid var(--hairline-dark);
            border-radius: 12px;
            padding: 28px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            transition: transform 200ms var(--ease), border-color 200ms var(--ease), background-color 200ms var(--ease);
        }

        .step-card:hover {
            transform: translateY(-2px);
            border-color: var(--hairline-dark-strong);
            background: var(--charcoal-raised);
        }

        .step-rail {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 4px;
        }

        .step-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 28px;
            padding-inline: 10px;
            border-radius: 6px;
            background: rgba(228, 35, 19, 0.14);
            border: 1px solid rgba(228, 35, 19, 0.3);
            font-size: 12px;
            font-weight: 500;
            color: #FCA5A5;
            flex-shrink: 0;
        }

        .step-line {
            height: 1px;
            flex: 1;
            background: var(--hairline-dark);
        }

        .section-dark .item-title {
            color: var(--white);
        }

        .section-dark .item-body {
            color: #A1A1AA;
        }

        /* Audience Section: Clean White Split */
        .audience-grid {
            display: grid;
            grid-template-columns: minmax(0, 0.85fr) minmax(0, 1.15fr);
            gap: 48px;
            align-items: start;
        }

        .audience-note {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid var(--hairline);
            font-size: 13px;
            line-height: 1.6;
            color: var(--ink-muted);
            max-width: 44ch;
        }

        .audience-list {
            border-top: 1px solid var(--hairline-strong);
        }

        .audience-row {
            display: grid;
            grid-template-columns: 28px minmax(0, 1fr);
            gap: 16px;
            padding: 24px 0;
            border-bottom: 1px solid var(--hairline);
            align-items: start;
        }

        .audience-row .icon-slot {
            margin-top: 2px;
            color: var(--ink);
        }

        .audience-row h3 {
            margin: 0 0 6px;
            font-size: 16px;
            font-weight: 500;
            color: var(--ink);
        }

        /* Closing CTA on Warm Paper */
        .cta-section {
            padding-block: 80px;
            background-color: var(--bg);
        }

        .cta-box {
            background: var(--charcoal);
            color: var(--bg);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 48px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 32px;
            box-shadow: var(--shadow-panel);
        }

        .cta-kicker {
            margin: 0 0 8px;
            font-size: 13px;
            color: #A1A1AA;
        }

        .cta-title {
            margin: 0 0 12px;
            font-size: clamp(24px, 3vw, 32px);
            line-height: 1.18;
            font-weight: 500;
            letter-spacing: -0.02em;
            color: var(--white);
            max-width: 24ch;
        }

        .cta-desc {
            margin: 0;
            font-size: 15px;
            line-height: 1.6;
            color: #A1A1AA;
            max-width: 50ch;
        }

        /* Footer */
        .site-footer {
            background-color: var(--bg);
            border-top: 1px solid var(--hairline);
            padding-block: 28px;
            font-size: 13px;
            color: var(--ink-muted);
        }

        .footer-inner {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px 24px;
        }

        .footer-brand {
            font-weight: 500;
            color: var(--ink);
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 960px) {
            .hero-grid,
            .audience-grid {
                grid-template-columns: 1fr;
                gap: 40px;
                min-height: auto;
            }

            .hero { padding-block: 48px 64px; }
            .section { padding-block: 64px; }

            .problem-grid,
            .steps-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .feature-lead-grid,
            .feature-sub-grid {
                grid-template-columns: 1fr;
            }

            .cta-box { padding: 32px 24px; }
        }

        @media (max-width: 768px) {
            .nav-inner {
                display: flex;
                justify-content: space-between;
                height: 68px;
            }

            .site-header nav,
            .nav-links,
            .nav-actions { display: none; }
            .nav-toggle { display: inline-flex; }

            .schedule-row {
                grid-template-columns: 8px 44px minmax(0, 1fr) auto;
                gap: 8px;
            }

            .rationale-box {
                flex-direction: column;
                align-items: flex-start;
                gap: 6px;
            }

            .preview-stage { padding-bottom: 0; }

            .floating-chip {
                position: static;
                margin-top: 12px;
                width: fit-content;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .hero-badge, .hero-title, .hero-subhead, .hero-actions, .hero-pills, .preview-stage { animation: none; }
            .btn, .btn svg, .hero-pill-item, .hero-pill-item svg, .preview-panel, .floating-chip, .problem-card, .feature-card, .step-card, .nav-links a, .nav-text-link { transition: none; }
            .btn:hover, .hero-pill-item:hover, .preview-panel:hover, .problem-card:hover, .feature-card:hover, .step-card:hover { transform: none; }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container nav-inner">
            <a class="brand" href="{{ route('home') }}">
                <svg width="28" height="28" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                    <path d="M32 56.5C32 56.5 7 40.8 7 22.8C7 14.3 13.7 8 21.6 8C26.4 8 30.2 10.4 32 13.7C33.8 10.4 37.6 8 42.4 8C50.3 8 57 14.3 57 22.8C57 40.8 32 56.5 32 56.5Z" fill="#E42313"/>
                    <path d="M7 31H19.5L23.5 38.5L30.5 18.5L37.5 41.5L42.5 31H57" stroke="#FDFBF7" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>VITA</span>
            </a>

            <nav aria-label="Navigasi utama">
                <ul class="nav-links">
                    <li><a href="#masalah">Tantangan</a></li>
                    <li><a href="#fitur">Fitur</a></li>
                    <li><a href="#cara-kerja">Cara kerja</a></li>
                    <li><a href="#ekonomi-digital">Untuk siapa</a></li>
                </ul>
            </nav>

            <div class="nav-actions">
                @guest
                    <a class="btn-nav-login" href="{{ route('login') }}">Masuk</a>
                    <a class="btn btn-primary btn-nav-cta btn-pill" href="{{ route('register') }}">
                        <span>Mulai gratis</span>
                        <svg class="icon-arrow-ur" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                    </a>
                @else
                    <a class="btn btn-primary btn-nav-cta btn-pill" href="{{ route('dashboard') }}">
                        <span>Buka dashboard</span>
                        <svg class="icon-arrow-ur" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                    </a>
                @endguest
            </div>

            <button class="nav-toggle" type="button" id="navToggle" aria-controls="mobileDrawer" aria-expanded="false" aria-label="Buka navigasi">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">
                    <line x1="4" y1="7" x2="20" y2="7"/>
                    <line x1="4" y1="12" x2="20" y2="12"/>
                    <line x1="4" y1="17" x2="20" y2="17"/>
                </svg>
            </button>
        </div>

        <div class="mobile-drawer" id="mobileDrawer">
            <ul>
                <li><a href="#masalah">Tantangan</a></li>
                <li><a href="#fitur">Fitur</a></li>
                <li><a href="#cara-kerja">Cara kerja</a></li>
                <li><a href="#ekonomi-digital">Untuk siapa</a></li>
            </ul>
            <div class="mobile-drawer-actions">
                @guest
                    <a class="btn btn-primary btn-sm btn-pill" href="{{ route('register') }}">
                        <span>Mulai gratis</span>
                        <svg class="icon-arrow-ur" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                    </a>
                    <a class="btn-nav-login" href="{{ route('login') }}">Masuk</a>
                @else
                    <a class="btn btn-primary btn-sm btn-pill" href="{{ route('dashboard') }}">
                        <span>Buka dashboard</span>
                        <svg class="icon-arrow-ur" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                    </a>
                @endguest
            </div>
        </div>
    </header>

    <main>
        <section class="hero">
            <div class="container">
                <div class="hero-grid">
                    <div class="hero-copy">
                        
                        <h1 class="hero-title">Atur aktivitas harian, Fokus & <span class="hero-accent">Pemulihan</span> Tanpa Burnout.</h1>
                        <p class="hero-subhead">Bicara lewat <strong>VITA Live Voice</strong> atau ketik di <strong>ViBOT</strong>. Jadwal harian disusun mengikuti jam produktif, anggaran makan, dan waktu tidurmu tetap di bawah persetujuanmu.</p>
                        <div class="hero-actions">
                            <a class="btn btn-primary btn-lg" href="{{ auth()->check() ? route('dashboard') : route('register') }}">
                                <span>Mulai sekarang</span>
                                <svg class="icon-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                            </a>
                            <a class="btn btn-secondary btn-lg" href="#fitur">Lihat fitur</a>
                        </div>
                        <div class="hero-pills" aria-label="Kapabilitas inti VITA">
                            <span class="hero-pill-item">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" x2="12" y1="19" y2="22"/></svg>
                                <span>VITA Live Voice</span>
                            </span>
                            <span class="hero-pill-item">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                <span>ViBOT Chat</span>
                            </span>
                            <span class="hero-pill-item">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
                                <span>Burnout Shield</span>
                            </span>
                            <span class="hero-pill-item">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg>
                                <span>Human-in-the-Loop</span>
                            </span>
                        </div>
                    </div>

                    <div class="preview-stage" aria-label="Contoh tampilan ritme harian VITA">
                        <div class="preview-panel">
                            <div class="preview-head">
                                <div class="preview-title-group">
                                    <span class="preview-title">Ritme harian</span>
                                    <span class="preview-date mono">Selasa, 14 Okt</span>
                                </div>
                                <span class="shield-status">
                                    <span class="status-dot" aria-hidden="true"></span>
                                    <span>Burnout Shield</span>
                                </span>
                            </div>

                            <div class="rhythm-block">
                                <div class="rhythm-meta">
                                    <span class="rhythm-label">Kelelahan digital</span>
                                    <div class="fatigue-readout mono">
                                        <span class="fatigue-score">34</span>
                                        <span class="fatigue-unit">/100 · Aman</span>
                                    </div>
                                </div>

                                <div class="rhythm-bar" role="img" aria-label="Distribusi 24 jam: tidur, kuliah, fokus, makan, dan pemulihan">
                                    <div class="rhythm-seg seg-sleep" style="width: 24%"></div>
                                    <div class="rhythm-seg seg-study" style="width: 14%"></div>
                                    <div class="rhythm-seg seg-focus" style="width: 20%"></div>
                                    <div class="rhythm-seg seg-meal" style="width: 6%"></div>
                                    <div class="rhythm-seg seg-focus" style="width: 14%"></div>
                                    <div class="rhythm-seg seg-pulse" style="width: 3%"></div>
                                    <div class="rhythm-seg seg-rest" style="width: 9%"></div>
                                    <div class="rhythm-seg seg-sleep" style="width: 10%"></div>
                                </div>

                                <div class="rhythm-ticks mono" aria-hidden="true">
                                    <span>06:00</span>
                                    <span>12:00</span>
                                    <span>23:00</span>
                                </div>
                            </div>

                            <ul class="schedule-list">
                                <li class="schedule-row">
                                    <span class="legend-swatch seg-study" aria-hidden="true"></span>
                                    <span class="schedule-time mono">07:30</span>
                                    <div class="schedule-name">Pengantar Sistem Informasi</div>
                                    <span class="schedule-dur mono">100m</span>
                                </li>
                                <li class="schedule-row">
                                    <span class="legend-swatch seg-focus" aria-hidden="true"></span>
                                    <span class="schedule-time mono">10:00</span>
                                    <div class="schedule-name">Live coding &amp; review PR</div>
                                    <span class="schedule-dur mono">120m</span>
                                </li>
                                <li class="schedule-row">
                                    <span class="legend-swatch seg-meal" aria-hidden="true"></span>
                                    <span class="schedule-time mono">12:15</span>
                                    <div class="schedule-name">Makan siang · Rp22.000</div>
                                    <span class="schedule-dur mono">45m</span>
                                </li>
                                <li class="schedule-row">
                                    <span class="legend-swatch seg-rest" aria-hidden="true"></span>
                                    <span class="schedule-time mono">16:30</span>
                                    <div class="schedule-name">Jogging &amp; peregangan</div>
                                    <span class="schedule-dur mono">45m</span>
                                </li>
                            </ul>

                            <div class="rationale-box">
                                <p class="rationale-text"><strong>VITA</strong>Bebas bentrok makan, jeda tidur aman 23:00 WIB</p>
                                <span class="rationale-tag mono">Draf</span>
                            </div>
                        </div>

                        <div class="floating-chip" aria-label="Status pengingat WhatsApp">
                            <span class="floating-chip-dot" aria-hidden="true"></span>
                            <span>WA Reminder H-15 Aktif</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="masalah" class="section section-white">
            <div class="container">
                <p class="section-kicker">Tantangan sehari-hari</p>
                <h2 class="section-heading">Produktif setiap hari tanpa mengorbankan kesehatan</h2>
                <p class="section-lead">Jadwal kuliah, pekerjaan, dan target pribadi sering bertumpuk. Tanpa perencanaan yang sadar, ritme harian cepat berantakan.</p>

                <div class="problem-grid">
                    <article class="problem-card">
                        <div class="problem-card-top">
                            <span class="problem-icon problem-icon-accent" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="3" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/><path d="M7 10h2l1.5-2.5L13 12.5 14.5 10H17"/></svg>
                            </span>
                            <span class="item-index mono">01</span>
                        </div>
                        <h3 class="item-title">Kelelahan layar &amp; overwork</h3>
                        <p class="item-body">Aktivitas di luar jam produktif yang menumpuk tanpa jeda pemulihan membuat energi cepat terkuras.</p>
                    </article>

                    <article class="problem-card">
                        <div class="problem-card-top">
                            <span class="problem-icon" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/><path d="m10 14 4 4"/><path d="m14 14-4 4"/></svg>
                            </span>
                            <span class="item-index mono">02</span>
                        </div>
                        <h3 class="item-title">Aktivitas terpecah-pecah</h3>
                        <p class="item-body">Kuliah, kerja, olahraga, dan waktu santai sulit diatur jika tersebar di catatan dan pengingat yang terpisah.</p>
                    </article>

                    <article class="problem-card">
                        <div class="problem-card-top">
                            <span class="problem-icon" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/><path d="M19 3v4"/><path d="M21 5h-4"/></svg>
                            </span>
                            <span class="item-index mono">03</span>
                        </div>
                        <h3 class="item-title">Makan &amp; tidur terlewat</h3>
                        <p class="item-body">Makan malam terlalu dekat dengan jam tidur atau anggaran makan yang tidak terencana mengganggu kualitas istirahat.</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="fitur" class="section section-paper">
            <div class="container">
                <div class="section-header-split">
                    <div>
                        <p class="section-kicker">Fitur utama</p>
                        <h2 class="section-heading" style="margin-bottom: 0;">Dirancang untuk ritme kuliah, kerja, dan istirahatmu</h2>
                    </div>
                    <p class="section-lead" style="max-width: 38ch;">Asisten suara, ruang teks, jadwal harian, dan pengingat kebiasaan sehat terhubung dalam satu sistem dengan kendali penuh di tanganmu.</p>
                </div>

                <div class="feature-lead-grid">
                    <article class="feature-card feature-card-primary">
                        <div class="feature-head">
                            <span class="icon-slot" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" x2="12" y1="19" y2="22"/></svg>
                            </span>
                            <h3 class="item-title">VITA Live Voice</h3>
                        </div>
                        <p class="item-body">Interaksi suara dua arah via WebRTC dengan respons cepat, pemotongan bicara alami, dan kesadaran jam tidur WIB.</p>
                        <div class="feature-meta mono">WebRTC realtime · Zona waktu WIB</div>
                    </article>

                    <article class="feature-card feature-card-primary">
                        <div class="feature-head">
                            <span class="icon-slot" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            </span>
                            <h3 class="item-title">ViBOT Text</h3>
                        </div>
                        <p class="item-body">Ruang percakapan teks untuk menyusun draf jadwal, menganalisis beban tugas, hingga memperbarui profil kebiasaan kesehatan.</p>
                        <div class="feature-meta mono">Draf jadwal · Analisis beban harian</div>
                    </article>
                </div>

                <div class="feature-sub-grid">
                    <article class="feature-card">
                        <div class="feature-head">
                            <span class="icon-slot" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                            </span>
                            <h3 class="item-title">Aktivitas Harian Terpadu</h3>
                        </div>
                        <p class="item-body">Satu halaman terpusat untuk Kerja / Fokus, Kuliah / Belajar, Istirahat / Santai, dan Pribadi beserta filter hari dan ekspor kalender.</p>
                    </article>

                    <article class="feature-card">
                        <div class="feature-head">
                            <span class="icon-slot" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
                            </span>
                            <h3 class="item-title">Burnout Shield &amp; Pusat Persetujuan</h3>
                        </div>
                        <p class="item-body">Peringatan saat jadwal berada di luar jam aktivitas dengan opsi pindah ke slot aman atau jeda pemulihan 15 menit, melalui persetujuan Human-in-the-Loop.</p>
                    </article>

                    <article class="feature-card">
                        <div class="feature-head">
                            <span class="icon-slot" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>
                            </span>
                            <h3 class="item-title">Menu Makan Hemat &amp; Late Meal Guard</h3>
                        </div>
                        <p class="item-body">Rekomendasi 3 menu harian sesuai anggaran dan target kebugaran, disertai pengingat saat makan malam terlalu dekat dengan jam tidur.</p>
                    </article>

                    <article class="feature-card">
                        <div class="feature-head">
                            <span class="icon-slot" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </span>
                            <h3 class="item-title">Olahraga &amp; Tim Kerja</h3>
                        </div>
                        <p class="item-body">Jadwal pemulihan fisik terukur serta ruang kolaborasi Tim Kerja dengan kode undangan untuk menyelaraskan ritme tim.</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="cara-kerja" class="section section-dark">
            <div class="container">
                <p class="section-kicker">Cara kerja</p>
                <h2 class="section-heading">Tiga langkah menjaga ritme harian</h2>
                <p class="section-lead">Dari pengaturan kebiasaan hingga eksekusi jadwal, semua proses berjalan transparan dan tetap mudah dikendalikan.</p>

                <div class="steps-grid">
                    <div class="step-card">
                        <div class="step-rail">
                            <span class="step-num mono">01</span>
                            <span class="step-line" aria-hidden="true"></span>
                        </div>
                        <h3 class="item-title">Atur profil, jam tidur &amp; target</h3>
                        <p class="item-body">Isi jam bangun, jam tidur, jam aktivitas harian, anggaran makan, dan target kebugaran di Profil &amp; Kebiasaan.</p>
                    </div>

                    <div class="step-card">
                        <div class="step-rail">
                            <span class="step-num mono">02</span>
                            <span class="step-line" aria-hidden="true"></span>
                        </div>
                        <h3 class="item-title">Bicara ke VITA atau ketik di ViBOT</h3>
                        <p class="item-body">Minta buat jadwal kuliah, blok kerja, olahraga, atau ubah agenda jadi rutin mingguan. VITA memeriksa bentrok dan menyertakan alasannya.</p>
                    </div>

                    <div class="step-card">
                        <div class="step-rail">
                            <span class="step-num mono">03</span>
                        </div>
                        <h3 class="item-title">Tinjau di Pusat Persetujuan</h3>
                        <p class="item-body">Setujui, ubah hari atau jam, atau tolak draf sebelum masuk ke Aktivitas Harian dan Timeline Jadwal Terpadu.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="ekonomi-digital" class="section section-white">
            <div class="container">
                <div class="audience-grid">
                    <div>
                        <p class="section-kicker">Untuk siapa</p>
                        <h2 class="section-heading">Dari mahasiswa hingga pekerja remote</h2>
                        <p class="section-lead">Saat mengejar tenggat proyek, menyusun jadwal kuliah, maupun menjaga kebugaran di sela kesibukan, VITA membantu menata hari secara realistis.</p>
                        <p class="audience-note">Setiap metrik dan saran dirancang sebagai panduan produktivitas dan kebugaran umum untuk membantu pengambilan keputusan — bukan diagnosis medis.</p>
                    </div>

                    <div class="audience-list">
                        <div class="audience-row">
                            <span class="icon-slot" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                            </span>
                            <div>
                                <h3>Mahasiswa &amp; pembelajar</h3>
                                <p class="item-body">Kelola jadwal mata kuliah rutin mingguan, tugas tenggat, dan waktu istirahat dalam satu tampilan.</p>
                            </div>
                        </div>

                        <div class="audience-row">
                            <span class="icon-slot" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="12" x="3" y="4" rx="2"/><line x1="2" x2="22" y1="20" y2="20"/></svg>
                            </span>
                            <div>
                                <h3>Developer, kreator &amp; pekerja digital</h3>
                                <p class="item-body">Lindungi blok fokus dari overwork dengan Burnout Shield dan jeda pemulihan otomatis.</p>
                            </div>
                        </div>

                        <div class="audience-row">
                            <span class="icon-slot" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <div>
                                <h3>Transparan &amp; kendali manusia</h3>
                                <p class="item-body">Setiap jadwal baru masuk sebagai draf untuk ditinjau terlebih dahulu, lengkap dengan alasan penempatannya.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="cta-section">
            <div class="container">
                <div class="cta-box">
                    <div>
                        <p class="cta-kicker">Mulai dengan VITA</p>
                        <h2 class="cta-title">Lebih fokus berkarya, tetap terjaga energinya</h2>
                        <p class="cta-desc">Masuk ke ruang kerja VITA untuk menyusun aktivitas harian, menu makan, dan pemulihanmu hari ini.</p>
                    </div>
                    <a class="btn btn-light btn-lg" href="{{ auth()->check() ? route('dashboard') : route('login') }}">
                        <span>Masuk ke Workspace VITA</span>
                        <svg class="icon-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <span><span class="footer-brand">VITA</span> — Virtual Intelligent Assistant</span>
            <span>Panduan produktivitas &amp; kebugaran umum · Bukan diagnosis medis</span>
        </div>
    </footer>

    <script>
        (function () {
            const toggle = document.getElementById('navToggle');
            const drawer = document.getElementById('mobileDrawer');
            if (!toggle || !drawer) return;

            const closeDrawer = () => {
                drawer.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            };

            toggle.addEventListener('click', () => {
                const open = drawer.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', String(open));
            });

            drawer.querySelectorAll('a[href^="#"]').forEach((link) => {
                link.addEventListener('click', closeDrawer);
            });
        })();
    </script>
    <x-pwa-install-prompt />
    @include('partials.pwa-sw')
</body>
</html>
