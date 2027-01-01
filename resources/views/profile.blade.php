@extends('layouts.app')

@section('title', 'Profil & Kebiasaan')
@section('meta_description', 'Personalisasi data biometrik, jam tidur, jam layar, anggaran makan, dan nomor WhatsApp di VITA untuk rekomendasi harian yang lebih akurat.')

@section('content')
    <style>
        @import url('https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&display=swap');

        :root {
            --pf-bg: #FAF9F6;
            --pf-white: #FFFFFF;
            --pf-charcoal: #111315;
            --pf-ink: #1C1917;
            --pf-ink-secondary: #57534E;
            --pf-ink-muted: #78716C;
            --pf-border: #E7E5E4;
            --pf-border-strong: #D6D3D1;
            --pf-divider: #F5F5F4;
            --pf-accent: #E42313;
            --pf-accent-hover: #C81E10;
            --pf-ease: cubic-bezier(0.22, 1, 0.36, 1);
            --pf-shadow: 0 1px 2px rgba(28, 25, 23, 0.04), 0 6px 18px rgba(28, 25, 23, 0.04);
        }

        body:has(.profile-page) {
            background-color: var(--pf-bg) !important;
            color: var(--pf-ink);
        }

        .pf-mono {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
        }

        /* Header */
        .profile-header h1 {
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.15;
            color: var(--pf-ink);
            margin: 0 0 6px;
        }

        .profile-header p {
            font-size: 0.9375rem;
            color: var(--pf-ink-secondary);
            margin: 0;
        }

        /* Cards */
        .profile-card {
            background: var(--pf-white);
            border: 1px solid rgba(231, 229, 228, 0.95);
            border-radius: 16px;
            box-shadow: var(--pf-shadow);
        }

        .profile-card-head {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding-bottom: 16px;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--pf-divider);
        }

        .profile-card-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            height: 22px;
            margin-top: 2px;
            color: var(--pf-ink-muted);
            flex-shrink: 0;
        }

        .profile-card-title {
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--pf-ink);
            margin: 0 0 2px;
        }

        .profile-card-desc {
            font-size: 0.84rem;
            color: var(--pf-ink-secondary);
            margin: 0;
        }

        /* Left Summary Card */
        .profile-avatar {
            width: 4rem;
            height: 4rem;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            border-radius: 999px;
            overflow: hidden;
            background: var(--pf-charcoal);
            color: var(--pf-bg);
            font-size: 1.25rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            border: 1px solid var(--pf-border);
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .profile-avatar-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-top: 12px;
        }

        .btn-avatar-action {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            height: 30px;
            padding-inline: 10px;
            border-radius: 7px;
            border: 1px solid var(--pf-border);
            background: var(--pf-white);
            color: var(--pf-ink-secondary);
            font-size: 0.76rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 150ms var(--pf-ease), border-color 150ms var(--pf-ease), color 150ms var(--pf-ease);
        }

        .btn-avatar-action:hover {
            background: var(--pf-bg);
            border-color: var(--pf-border-strong);
            color: var(--pf-ink);
        }

        .btn-avatar-action.is-primary {
            background: var(--pf-charcoal);
            border-color: var(--pf-charcoal);
            color: var(--pf-white);
        }

        .btn-avatar-action.is-primary:hover {
            background: #27272A;
            border-color: #27272A;
        }

        .btn-avatar-action.is-danger {
            color: #B91C1C;
            border-color: #FECACA;
            background: var(--pf-white);
        }

        .btn-avatar-action.is-danger:hover {
            background: #FEF2F2;
            border-color: #FCA5A5;
        }

        .profile-identity {
            min-width: 0;
            flex: 1;
        }

        .profile-name {
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--pf-ink);
            margin: 0 0 2px;
        }

        .profile-email {
            font-size: 0.8rem;
            color: var(--pf-ink-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .profile-saved-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            background: #ECFDF5;
            color: #047857;
            border: 1px solid #A7F3D0;
        }

        .profile-saved-badge.is-incomplete {
            background: #FFFBEB;
            color: #B45309;
            border-color: #FDE68A;
        }

        .profile-saved-badge::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: currentColor;
        }

        .profile-metrics-stack {
            display: grid;
            gap: 10px;
            margin-bottom: 20px;
        }

        .profile-metric {
            background: var(--pf-bg);
            border: 1px solid var(--pf-border);
            border-radius: 12px;
            padding: 14px 16px;
        }

        .profile-metric-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--pf-ink-secondary);
        }

        .profile-metric-label svg {
            color: var(--pf-ink-muted);
            flex-shrink: 0;
        }

        .profile-metric-value {
            margin-top: 6px;
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
            font-size: 1.05rem;
            font-weight: 600;
            color: var(--pf-ink);
        }

        .profile-metric-sub {
            margin-top: 2px;
            font-size: 0.78rem;
            color: var(--pf-ink-muted);
        }

        .profile-info {
            background: var(--pf-bg);
            border: 1px solid var(--pf-border);
            border-left: 3px solid var(--pf-charcoal);
            border-radius: 8px;
            padding: 14px 16px;
            font-size: 0.82rem;
            line-height: 1.55;
            color: var(--pf-ink-secondary);
        }

        .profile-info-title {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 700;
            color: var(--pf-ink);
            margin-bottom: 4px;
        }

        .profile-info-title svg {
            color: var(--pf-accent);
        }

        /* Form Inputs & Labels */
        .profile-page .form-label {
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--pf-ink);
            margin-bottom: 6px;
        }

        .profile-page .form-control,
        .profile-page .form-select {
            height: 42px;
            background-color: var(--pf-white);
            border: 1px solid var(--pf-border);
            border-radius: 8px;
            color: var(--pf-ink);
            font-size: 0.9rem;
            box-shadow: 0 1px 2px rgba(28, 25, 23, 0.025);
            transition: border-color 160ms var(--pf-ease), box-shadow 160ms var(--pf-ease);
        }

        .profile-page .form-control:hover,
        .profile-page .form-select:hover {
            border-color: var(--pf-border-strong);
        }

        .profile-page .form-control:focus,
        .profile-page .form-select:focus {
            background-color: var(--pf-white);
            border-color: var(--pf-accent);
            box-shadow: 0 0 0 3px rgba(228, 35, 19, 0.12);
            outline: none;
        }

        .profile-page .form-control.is-invalid,
        .profile-page .form-select.is-invalid {
            border-color: #DC2626;
        }

        .profile-page .input-group .form-control {
            border-radius: 8px;
        }

        .profile-page .input-group > .form-control:not(:last-child) {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        .profile-page .input-group > .form-control:not(:first-child) {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }

        .profile-page .input-group-text {
            height: 42px;
            background-color: var(--pf-bg);
            border: 1px solid var(--pf-border);
            color: var(--pf-ink-secondary);
            font-size: 0.84rem;
            font-weight: 500;
            border-radius: 8px;
        }

        .profile-page .input-group > .input-group-text:first-child {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        .profile-page .input-group > .input-group-text:last-child {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }

        .profile-page input[type="number"],
        .profile-page input[type="time"],
        .profile-page #phone_number {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
            font-size: 0.875rem;
        }

        .profile-page .form-text {
            font-size: 0.8rem;
            color: var(--pf-ink-muted);
            margin-top: 6px;
        }

        /* WhatsApp Verified Pill */
        .wa-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1.3;
        }

        .wa-pill::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: currentColor;
            flex-shrink: 0;
        }

        .wa-pill-verified {
            background: #ECFDF5;
            color: #047857;
            border: 1px solid #A7F3D0;
        }

        .wa-pill-pending {
            background: #FFFBEB;
            color: #B45309;
            border: 1px solid #FDE68A;
        }

        .btn-wa-verify {
            height: 42px;
            border: 1px solid var(--pf-border-strong);
            background: var(--pf-white);
            color: var(--pf-ink);
            font-size: 0.84rem;
            font-weight: 600;
            padding-inline: 16px;
            border-top-right-radius: 8px !important;
            border-bottom-right-radius: 8px !important;
            transition: background-color 160ms var(--pf-ease), border-color 160ms var(--pf-ease), color 160ms var(--pf-ease);
        }

        .btn-wa-verify:hover {
            background: var(--pf-charcoal);
            border-color: var(--pf-charcoal);
            color: var(--pf-white);
        }

        /* Work Days Pills */
        .profile-day {
            background: var(--pf-white);
            border: 1px solid var(--pf-border);
            color: var(--pf-ink-secondary);
            padding: 6px 14px;
            font-size: 0.84rem;
            font-weight: 500;
            border-radius: 999px;
            transition: background-color 160ms var(--pf-ease), border-color 160ms var(--pf-ease), color 160ms var(--pf-ease);
        }

        .profile-day:hover {
            background: var(--pf-bg);
            border-color: #A8A29E;
            color: var(--pf-ink);
        }

        .btn-check:checked + .profile-day {
            background: var(--pf-charcoal);
            border-color: var(--pf-charcoal);
            color: var(--pf-white);
            font-weight: 600;
        }

        .btn-check:focus-visible + .profile-day {
            outline: 2px solid var(--pf-accent);
            outline-offset: 2px;
        }

        /* Action Buttons */
        .btn-pf-reset {
            height: 42px;
            padding-inline: 18px;
            border-radius: 8px;
            border: 1px solid var(--pf-border-strong);
            background: var(--pf-white);
            color: var(--pf-ink-secondary);
            font-size: 0.875rem;
            font-weight: 600;
            transition: background-color 160ms var(--pf-ease), color 160ms var(--pf-ease), border-color 160ms var(--pf-ease);
        }

        .btn-pf-reset:hover {
            background: var(--pf-bg);
            border-color: #A8A29E;
            color: var(--pf-ink);
        }

        .btn-pf-save {
            height: 42px;
            padding-inline: 22px;
            border-radius: 8px;
            border: 1px solid var(--pf-accent);
            background: var(--pf-accent);
            color: var(--pf-white);
            font-size: 0.875rem;
            font-weight: 600;
            box-shadow: 0 1px 2px rgba(228, 35, 19, 0.2), 0 4px 12px rgba(228, 35, 19, 0.14);
            transition: background-color 160ms var(--pf-ease), border-color 160ms var(--pf-ease), transform 160ms var(--pf-ease);
        }

        .btn-pf-save:hover {
            background: var(--pf-accent-hover);
            border-color: var(--pf-accent-hover);
            color: var(--pf-white);
            transform: translateY(-1px);
        }

        .btn-pf-save:active { transform: scale(0.99); }

        /* Late dinner notice */
        .pf-warn-banner {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 10px 14px;
            border-radius: 8px;
            background: #FFFBEB;
            border: 1px solid #FDE68A;
            border-left: 3px solid #D97706;
            color: #92400E;
            font-size: 0.82rem;
            line-height: 1.5;
        }

        /* OTP Modal Polish */
        #waOtpModal .modal-content {
            background: var(--pf-white);
            border: 1px solid var(--pf-border);
            border-radius: 16px;
        }

        #wa-otp-input {
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
            font-variant-numeric: tabular-nums;
            font-size: 1.45rem;
            font-weight: 600;
            letter-spacing: 0.35em;
            padding-left: calc(0.75rem + 0.35em);
            height: 54px;
            border: 1px solid var(--pf-border);
            border-radius: 8px;
        }

        #wa-otp-input:focus {
            border-color: var(--pf-accent);
            box-shadow: 0 0 0 3px rgba(228, 35, 19, 0.12);
        }

        @media (min-width: 992px) {
            .account-shell.is-profile-split {
                height: 100dvh;
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }
            .account-shell.is-profile-split .account-topbar {
                flex-shrink: 0;
            }
            .account-shell.is-profile-split .account-main {
                width: 100%;
                flex: 1 1 auto;
                min-height: 0;
                display: flex;
                flex-direction: column;
                overflow: hidden;
                padding-top: 24px;
                padding-bottom: 24px;
            }
            .account-shell.is-profile-split #vita-main-content {
                flex: 1 1 auto;
                min-height: 0;
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }
            .account-shell.is-profile-split .profile-page {
                flex: 1 1 auto;
                min-height: 0;
                height: 100%;
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }
            .account-shell.is-profile-split .profile-header {
                flex-shrink: 0;
            }
            .account-shell.is-profile-split .profile-layout-row {
                flex: 1 1 auto;
                min-height: 0;
                overflow: hidden;
            }
            .account-shell.is-profile-split .profile-summary-col {
                height: 100%;
                min-height: 0;
                overflow: hidden;
            }
            .account-shell.is-profile-split .profile-summary {
                max-height: 100%;
                overflow-y: auto;
                scrollbar-width: thin;
                scrollbar-color: #D6D3D1 transparent;
            }
            .account-shell.is-profile-split .profile-form-col {
                height: 100%;
                min-height: 0;
                overflow-y: auto;
                padding-right: 6px;
                padding-bottom: 24px;
                overscroll-behavior: contain;
                scrollbar-width: thin;
                scrollbar-color: #D6D3D1 transparent;
            }
            .account-shell.is-profile-split .profile-form-col::-webkit-scrollbar,
            .account-shell.is-profile-split .profile-summary::-webkit-scrollbar { width: 6px; }
            .account-shell.is-profile-split .profile-form-col::-webkit-scrollbar-track,
            .account-shell.is-profile-split .profile-summary::-webkit-scrollbar-track { background: transparent; }
            .account-shell.is-profile-split .profile-form-col::-webkit-scrollbar-thumb,
            .account-shell.is-profile-split .profile-summary::-webkit-scrollbar-thumb { border-radius: 999px; background: #D6D3D1; }
        }
        @media (min-width: 1200px) { .profile-routine-label { display: block; white-space: nowrap; font-size: .84rem; } }
    </style>

    <div class="profile-page">
        <script>document.querySelector('.account-shell')?.classList.add('is-profile-split');</script>
        <div class="profile-header mb-4">
            <h1>Profil &amp; Kebiasaan</h1>
            <p>Perbarui data yang digunakan VITA untuk menghitung insight dan menyiapkan rekomendasi harianmu.</p>
        </div>

        <div class="row g-4 profile-layout-row">
            <aside class="col-lg-4 profile-summary-col" aria-label="Ringkasan profil">
                <div class="profile-card profile-summary d-flex flex-column p-4">
                    <div class="mb-4 pb-3 border-bottom" style="border-color: var(--pf-divider) !important;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="profile-avatar" id="profile-avatar-preview" aria-hidden="true">
                                @if (auth()->user()->avatar_url)
                                    <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}">
                                @else
                                    <span>{{ auth()->user()->initials }}</span>
                                @endif
                            </div>
                            <div class="profile-identity">
                                <h2 class="profile-name text-truncate">{{ auth()->user()->name }}</h2>
                                <div class="profile-email" title="{{ auth()->user()->email }}">{{ auth()->user()->email }}</div>
                                <span class="profile-saved-badge {{ $profile ? '' : 'is-incomplete' }}">{{ $profile ? 'Profil tersimpan' : 'Profil belum lengkap' }}</span>
                            </div>
                        </div>

                        <div class="profile-avatar-actions">
                            <form method="post" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data" id="profile-avatar-form" class="d-inline-flex align-items-center gap-2">
                                @csrf
                                <input type="file" id="profile-avatar-input" name="avatar" accept="image/jpeg,image/png,image/webp" class="d-none">
                                <button type="button" class="btn-avatar-action" id="profile-avatar-pick-btn">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                                    <span>Ubah foto</span>
                                </button>
                                <button type="submit" class="btn-avatar-action is-primary d-none" id="profile-avatar-save-btn">Simpan foto</button>
                            </form>
                            @if (auth()->user()->avatar_url)
                                <form method="post" action="{{ route('profile.avatar.destroy') }}" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-avatar-action is-danger">Hapus foto</button>
                                </form>
                            @endif
                        </div>
                        @error('avatar')
                            <div class="small mt-2" style="color: #DC2626; font-weight: 500;">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="profile-metrics-stack" aria-live="polite">
                        <div class="profile-metric">
                            <div class="profile-metric-label">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                                <span>BMI &amp; Status Tubuh</span>
                            </div>
                            <div class="profile-metric-value" id="profile-bmi">—</div>
                            <div class="profile-metric-sub" id="profile-bmi-status">Isi berat dan tinggi badan</div>
                        </div>

                        <div class="profile-metric">
                            <div class="profile-metric-label">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                                <span>Durasi Istirahat / Tidur</span>
                            </div>
                            <div class="profile-metric-value" id="profile-sleep-duration">—</div>
                        </div>

                        <div class="profile-metric">
                            <div class="profile-metric-label">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="3" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/></svg>
                                <span>Jam Kerja &amp; Layar</span>
                            </div>
                            <div class="profile-metric-value" id="profile-screen-duration">—</div>
                        </div>
                    </div>

                    <div class="profile-info mt-auto">
                        <div class="profile-info-title">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/></svg>
                            <span>Burnout Shield</span>
                        </div>
                        <p class="mb-0">VITA menggunakan kebiasaan ini untuk membantu merencanakan fokus, jeda, dan olahraga. Ringkasan ini bukan diagnosis medis.</p>
                    </div>
                </div>
            </aside>

            <div class="col-lg-8 profile-form-col">
                <form id="vita-profile-form" method="post" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')

                    <section class="profile-card p-4 mb-3" aria-labelledby="profile-identity-heading">
                        <div class="profile-card-head">
                            <span class="profile-card-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            </span>
                            <div>
                                <h2 class="profile-card-title" id="profile-identity-heading">Identitas &amp; Biometrik</h2>
                                <p class="profile-card-desc">Informasi dasar untuk rekomendasi yang lebih personal.</p>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label" for="name">Nama</label>
                                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" maxlength="255" value="{{ old('name', auth()->user()->name) }}" autocomplete="name" required>
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="age">Umur</label>
                                <div class="input-group">
                                    <input class="form-control @error('age') is-invalid @enderror" id="age" name="age" type="number" min="13" max="120" value="{{ old('age', $profile?->age) }}" required>
                                    <span class="input-group-text">tahun</span>
                                    @error('age') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            @php
                                $currentPhone = old('phone_number', auth()->user()->phone_number);
                                $isPhoneVerified = auth()->user()->phone_verified_at !== null && filled(auth()->user()->phone_number) && $currentPhone === auth()->user()->phone_number;
                            @endphp
                            <div class="col-12">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                    <label class="form-label mb-0" for="phone_number">
                                        Nomor Handphone / WhatsApp <span style="color: var(--pf-ink-muted); font-weight: 400;">(Opsional)</span>
                                    </label>
                                    <span id="wa-status-badge"
                                          class="wa-pill {{ $isPhoneVerified ? 'wa-pill-verified' : (filled($currentPhone) ? 'wa-pill-pending' : 'd-none') }}">
                                        {{ $isPhoneVerified ? 'Terverifikasi' : 'Belum Diverifikasi' }}
                                    </span>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-whatsapp text-success" aria-hidden="true"></i></span>
                                    <input class="form-control @error('phone_number') is-invalid @enderror"
                                           id="phone_number"
                                           name="phone_number"
                                           type="text"
                                           inputmode="tel"
                                           maxlength="25"
                                           placeholder="081234567890 atau 6281234567890"
                                           value="{{ $currentPhone }}">
                                    <button class="btn btn-wa-verify {{ (! $isPhoneVerified && filled($currentPhone)) ? '' : 'd-none' }}"
                                            type="button"
                                            id="wa-verify-btn">
                                        Verifikasi
                                    </button>
                                    @error('phone_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="form-text">Hubungkan nomor WhatsApp untuk menerima pengingat jadwal -30 menit dan mengobrol langsung dengan VITA AI via WhatsApp.</div>
                                @if (! auth()->user()->canUseWhatsappBot())
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2 px-3 py-2 rounded-3" style="background: #FAF9F6; border: 1px solid rgba(214, 211, 209, 0.9); font-size: 0.78rem; color: #57534E;">
                                        <span>Pengingat otomatis -30 menit &amp; Bot WhatsApp aktif di paket <strong style="color: #111315;">Pro &amp; Ultra</strong>.</span>
                                        <a href="{{ route('plans.index') }}" class="fw-semibold text-decoration-none" style="color: #E42313;">Lihat Paket →</a>
                                    </div>
                                @endif
                                <div class="small fw-semibold mt-1 d-none" style="color: #047857;" id="wa-inline-verified-msg">
                                    <i class="bi bi-check-circle-fill me-1"></i>Nomor WhatsApp berhasil diverifikasi.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="weight_kg">Berat badan</label>
                                <div class="input-group">
                                    <input class="form-control @error('weight_kg') is-invalid @enderror" id="weight_kg" name="weight_kg" type="number" min="20" max="300" step="0.01" value="{{ old('weight_kg', $profile?->weight_kg) }}" required>
                                    <span class="input-group-text">kg</span>
                                    @error('weight_kg') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="height_cm">Tinggi badan</label>
                                <div class="input-group">
                                    <input class="form-control @error('height_cm') is-invalid @enderror" id="height_cm" name="height_cm" type="number" min="100" max="250" step="0.01" value="{{ old('height_cm', $profile?->height_cm) }}" required>
                                    <span class="input-group-text">cm</span>
                                    @error('height_cm') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="profile-card p-4 mb-3" aria-labelledby="profile-routine-heading">
                        <div class="profile-card-head">
                            <span class="profile-card-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            </span>
                            <div>
                                <h2 class="profile-card-title" id="profile-routine-heading">Jam Aktivitas, Screen Time &amp; Istirahat</h2>
                                <p class="profile-card-desc">Bantu VITA memahami ritme aktivitas harianmu.</p>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-sm-6 col-xl-3">
                                <label class="form-label profile-routine-label" for="wake_time">Jam bangun</label>
                                <input class="form-control @error('wake_time') is-invalid @enderror" id="wake_time" name="wake_time" type="time" value="{{ old('wake_time', $profile?->wake_time ? substr($profile->wake_time, 0, 5) : '') }}" required>
                                @error('wake_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <label class="form-label profile-routine-label" for="sleep_time">Jam tidur</label>
                                <input class="form-control @error('sleep_time') is-invalid @enderror" id="sleep_time" name="sleep_time" type="time" value="{{ old('sleep_time', $profile?->sleep_time ? substr($profile->sleep_time, 0, 5) : '') }}" required>
                                @error('sleep_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <label class="form-label profile-routine-label" for="screen_start">Mulai Aktivitas</label>
                                <input class="form-control @error('screen_start') is-invalid @enderror" id="screen_start" name="screen_start" type="time" value="{{ old('screen_start', $profile?->screen_start ? substr($profile->screen_start, 0, 5) : '') }}" required>
                                @error('screen_start') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <label class="form-label profile-routine-label" for="screen_end">Selesai Aktivitas</label>
                                <input class="form-control @error('screen_end') is-invalid @enderror" id="screen_end" name="screen_end" type="time" value="{{ old('screen_end', $profile?->screen_end ? substr($profile->screen_end, 0, 5) : '') }}" required>
                                @error('screen_end') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="form-text mt-3">Rentang ini adalah jam fokus di depan layar pada hari kerja aktif. Durasi mendukung waktu melewati tengah malam dan bukan ukuran waktu layar aktif.</div>
                        @php
                            $selectedWorkDays = old('work_days_present')
                                ? old('work_days', [])
                                : old('work_days', $profile?->effectiveWorkDays() ?? \App\Models\HealthProfile::DEFAULT_WORK_DAYS);
                            $selectedWorkDays = is_array($selectedWorkDays) ? $selectedWorkDays : [];
                        @endphp
                        <fieldset class="mt-4">
                            <legend class="float-none w-100 form-label mb-2">Hari Kerja</legend>
                            <input type="hidden" name="work_days_present" value="1">
                            <div class="d-flex flex-wrap gap-2">
                                @foreach (['Mon' => 'Senin', 'Tue' => 'Selasa', 'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu', 'Sun' => 'Minggu'] as $day => $label)
                                    <input class="btn-check" id="work-day-{{ $day }}" type="checkbox" name="work_days[]" value="{{ $day }}" @checked(in_array($day, $selectedWorkDays, true))>
                                    <label class="btn btn-sm profile-day" for="work-day-{{ $day }}">{{ $label }}</label>
                                @endforeach
                            </div>
                            <div class="form-text">Pilih hari kerja aktif; kosongkan jika tidak ada hari kerja tetap.</div>
                            @error('work_days') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            @error('work_days.*') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </fieldset>
                    </section>

                    <section class="profile-card p-4 mb-3" aria-labelledby="profile-nutrition-heading">
                        <div class="profile-card-head">
                            <span class="profile-card-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>
                            </span>
                            <div>
                                <h2 class="profile-card-title" id="profile-nutrition-heading">Kebiasaan Makan &amp; Target Kesehatan</h2>
                                <p class="profile-card-desc">Sesuaikan waktu makan dan tujuan keseharianmu.</p>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="breakfast_time">Jam makan pagi</label>
                                <input class="form-control @error('breakfast_time') is-invalid @enderror" id="breakfast_time" name="breakfast_time" type="time" value="{{ old('breakfast_time', $profile?->breakfast_time ? substr($profile->breakfast_time, 0, 5) : '') }}" required>
                                @error('breakfast_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="lunch_time">Jam makan siang</label>
                                <input class="form-control @error('lunch_time') is-invalid @enderror" id="lunch_time" name="lunch_time" type="time" value="{{ old('lunch_time', $profile?->lunch_time ? substr($profile->lunch_time, 0, 5) : '') }}" required>
                                @error('lunch_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="dinner_time">Jam makan malam</label>
                                <input class="form-control @error('dinner_time') is-invalid @enderror" id="dinner_time" name="dinner_time" type="time" value="{{ old('dinner_time', $profile?->dinner_time ? substr($profile->dinner_time, 0, 5) : '') }}" required>
                                @error('dinner_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12" id="profile-late-dinner-warning" @if (($dinnerSleepGapMinutes ?? null) === null || $dinnerSleepGapMinutes <= 0 || $dinnerSleepGapMinutes > 120) hidden @endif>
                                <div class="pf-warn-banner" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
                                    <span>Jarak makan malam dan jam tidur terlalu dekat (±<strong data-gap-minutes>{{ $dinnerSleepGapMinutes ?? 0 }}</strong> menit). Beri jeda minimal 2 jam agar kualitas tidur dan pencernaan tetap optimal.</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="daily_food_budget">Budget makan harian (Rp)</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input class="form-control @error('daily_food_budget') is-invalid @enderror" id="daily_food_budget" name="daily_food_budget" type="number" min="10000" max="1000000" step="1000" value="{{ old('daily_food_budget', $profile?->daily_food_budget ?? 50000) }}" required>
                                    @error('daily_food_budget') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="fitness_goal">Target kebugaran</label>
                                <select class="form-select @error('fitness_goal') is-invalid @enderror" id="fitness_goal" name="fitness_goal" required>
                                    @foreach ([
                                        'weight_loss' => 'Menurunkan berat badan',
                                        'weight_gain' => 'Menaikkan berat badan',
                                        'maintenance' => 'Mempertahankan kondisi',
                                        'muscle_gain' => 'Meningkatkan massa otot',
                                        'burnout_recovery' => 'Pemulihan burnout',
                                    ] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('fitness_goal', $profile?->fitness_goal ?? 'burnout_recovery') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('fitness_goal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </section>

                    <div class="profile-card p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <p class="small mb-0" style="color: var(--pf-ink-secondary);">Menyimpan profil juga menjalankan analisis AI menggunakan data profil.</p>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-pf-reset" type="reset">Reset Perubahan</button>
                            <button class="btn btn-pf-save" type="submit">Simpan Perubahan Profil</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="waOtpModal" tabindex="-1" aria-labelledby="waOtpModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow-lg overflow-hidden">
                <div class="modal-header border-bottom pb-3" style="border-color: var(--pf-divider) !important;">
                    <div>
                        <h5 class="modal-title fw-bold mb-1" style="color: var(--pf-ink); letter-spacing: -0.02em;" id="waOtpModalLabel">Verifikasi Nomor WhatsApp</h5>
                        <p class="small mb-0" style="color: var(--pf-ink-secondary);">Kode 6 digit dikirim ke <strong class="pf-mono" id="wa-modal-phone">—</strong></p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body pt-4">
                    <div class="alert alert-danger py-2 px-3 small d-none" id="wa-otp-error" role="alert"></div>
                    <div class="alert alert-success py-2 px-3 small d-none" id="wa-otp-info" role="status"></div>

                    <label class="form-label fw-semibold small" style="color: var(--pf-ink);" for="wa-otp-input">Masukkan Kode OTP (6 Digit)</label>
                    <input type="text"
                           class="form-control text-center"
                           id="wa-otp-input"
                           maxlength="6"
                           inputmode="numeric"
                           autocomplete="one-time-code"
                           placeholder="000000">
                    <div class="d-flex align-items-center justify-content-between mt-3">
                        <span class="small" style="color: var(--pf-ink-muted);" id="wa-resend-timer">Kirim ulang tersedia dalam 60 detik</span>
                        <button type="button" class="btn btn-link btn-sm p-0 fw-semibold text-decoration-none d-none" style="color: var(--pf-accent);" id="wa-resend-btn">
                            Kirim Ulang Kode
                        </button>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-pf-reset" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-pf-save" id="wa-confirm-otp-btn">Konfirmasi</button>
                </div>
            </div>
        </div>
    </div>

    <script data-vita-page-script="profile-avatar">
        (() => {
            const avatarPickBtn = document.getElementById('profile-avatar-pick-btn');
            const avatarInput = document.getElementById('profile-avatar-input');
            const avatarSaveBtn = document.getElementById('profile-avatar-save-btn');
            const avatarPreview = document.getElementById('profile-avatar-preview');
            if (!avatarPickBtn || !avatarInput || !avatarPreview) return;

            avatarPickBtn.addEventListener('click', () => avatarInput.click());
            avatarInput.addEventListener('change', () => {
                const file = avatarInput.files?.[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = (event) => {
                    avatarPreview.innerHTML = `<img src="${event.target.result}" alt="Preview foto profil">`;
                    avatarSaveBtn?.classList.remove('d-none');
                };
                reader.readAsDataURL(file);
            });
        })();
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const phoneInput = document.getElementById('phone_number');
            const statusBadge = document.getElementById('wa-status-badge');
            const verifyBtn = document.getElementById('wa-verify-btn');
            const inlineVerifiedMsg = document.getElementById('wa-inline-verified-msg');
            const modalEl = document.getElementById('waOtpModal');
            if (!phoneInput || !verifyBtn || !modalEl) return;

            const modalPhone = document.getElementById('wa-modal-phone');
            const otpInput = document.getElementById('wa-otp-input');
            const otpError = document.getElementById('wa-otp-error');
            const otpInfo = document.getElementById('wa-otp-info');
            const resendTimer = document.getElementById('wa-resend-timer');
            const resendBtn = document.getElementById('wa-resend-btn');
            const confirmBtn = document.getElementById('wa-confirm-otp-btn');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            let verifiedPhone = @json($isPhoneVerified ? auth()->user()->phone_number : null);
            let countdownHandle = null;

            const normalizePhone = (value) => {
                const digits = (value || '').replace(/\D+/g, '');
                if (!digits) return '';
                if (digits.startsWith('0')) return '62' + digits.slice(1);
                if (digits.startsWith('8')) return '62' + digits;
                return digits;
            };

            const syncBadgeState = () => {
                const normalized = normalizePhone(phoneInput.value);
                inlineVerifiedMsg?.classList.add('d-none');

                if (!normalized) {
                    statusBadge.className = 'wa-pill d-none';
                    verifyBtn.classList.add('d-none');
                    return;
                }

                if (verifiedPhone && normalized === verifiedPhone) {
                    statusBadge.className = 'wa-pill wa-pill-verified';
                    statusBadge.textContent = 'Terverifikasi';
                    verifyBtn.classList.add('d-none');
                } else {
                    statusBadge.className = 'wa-pill wa-pill-pending';
                    statusBadge.textContent = 'Belum Diverifikasi';
                    verifyBtn.classList.remove('d-none');
                }
            };

            const startCountdown = () => {
                if (countdownHandle) clearInterval(countdownHandle);
                let seconds = 60;
                resendBtn.classList.add('d-none');
                resendTimer.classList.remove('d-none');
                resendTimer.textContent = `Kirim ulang tersedia dalam ${seconds} detik`;

                countdownHandle = setInterval(() => {
                    seconds -= 1;
                    if (seconds <= 0) {
                        clearInterval(countdownHandle);
                        countdownHandle = null;
                        resendTimer.classList.add('d-none');
                        resendBtn.classList.remove('d-none');
                    } else {
                        resendTimer.textContent = `Kirim ulang tersedia dalam ${seconds} detik`;
                    }
                }, 1000);
            };

            const showError = (msg) => {
                otpError.textContent = msg;
                otpError.classList.remove('d-none');
                otpInfo.classList.add('d-none');
            };

            const showInfo = (msg) => {
                otpInfo.textContent = msg;
                otpInfo.classList.remove('d-none');
                otpError.classList.add('d-none');
            };

            const requestOtp = async (openModal = true) => {
                verifyBtn.disabled = true;
                resendBtn.disabled = true;
                otpError.classList.add('d-none');

                try {
                    const response = await fetch(@json(route('profile.phone.send-otp')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ phone_number: phoneInput.value }),
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        const errMsg = data?.message || 'Gagal mengirim kode OTP.';
                        if (openModal) {
                            modalPhone.textContent = normalizePhone(phoneInput.value) || phoneInput.value;
                            window.bootstrap?.Modal.getOrCreateInstance(modalEl).show();
                        }
                        showError(errMsg);
                        return;
                    }

                    if (data.phone_number) {
                        phoneInput.value = data.phone_number;
                        modalPhone.textContent = data.phone_number;
                    }
                    verifiedPhone = null;
                    syncBadgeState();
                    otpInput.value = '';
                    showInfo(data.message || 'Kode OTP dikirim ke WhatsApp.');
                    startCountdown();

                    if (openModal) {
                        window.bootstrap?.Modal.getOrCreateInstance(modalEl).show();
                        setTimeout(() => otpInput.focus(), 250);
                    }
                } catch {
                    if (openModal) {
                        window.bootstrap?.Modal.getOrCreateInstance(modalEl).show();
                    }
                    showError('Terjadi gangguan jaringan saat mengirim OTP.');
                } finally {
                    verifyBtn.disabled = false;
                    resendBtn.disabled = false;
                }
            };

            phoneInput.addEventListener('input', syncBadgeState);
            verifyBtn.addEventListener('click', () => requestOtp(true));
            resendBtn.addEventListener('click', () => requestOtp(false));

            otpInput.addEventListener('input', () => {
                otpInput.value = otpInput.value.replace(/\D+/g, '').slice(0, 6);
            });

            confirmBtn.addEventListener('click', async () => {
                const otp = otpInput.value.trim();
                if (!/^\d{6}$/.test(otp)) {
                    showError('Masukkan 6 digit kode OTP.');
                    return;
                }

                confirmBtn.disabled = true;
                confirmBtn.textContent = 'Memeriksa...';

                try {
                    const response = await fetch(@json(route('profile.phone.verify-otp')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ otp }),
                    });

                    const data = await response.json();
                    if (!response.ok) {
                        showError(data?.message || 'Kode OTP salah atau sudah kedaluwarsa.');
                        return;
                    }

                    verifiedPhone = data.phone_number || normalizePhone(phoneInput.value);
                    syncBadgeState();
                    inlineVerifiedMsg?.classList.remove('d-none');
                    window.bootstrap?.Modal.getOrCreateInstance(modalEl).hide();
                } catch {
                    showError('Terjadi gangguan jaringan saat memverifikasi OTP.');
                } finally {
                    confirmBtn.disabled = false;
                    confirmBtn.textContent = 'Konfirmasi';
                }
            });
        });
    </script>
@endsection
