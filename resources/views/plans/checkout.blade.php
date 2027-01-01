@extends('layouts.app')

@section('title', 'Checkout Pembayaran · ' . $transaction->invoice_number)

@section('content')
    <style>
        .chk-page {
            --chk-bg: #FAF9F6;
            --chk-surface: #FFFFFF;
            --chk-ink: #111315;
            --chk-ink-soft: #44403C;
            --chk-muted: #78716C;
            --chk-border: rgba(214, 211, 209, 0.9);
            --chk-divider: #F5F5F4;
            --chk-red: #E42313;
            --chk-red-hover: #C81D0F;
            --chk-mono: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--chk-ink);
        }

        .chk-mono {
            font-family: var(--chk-mono);
            font-variant-numeric: tabular-nums;
        }

        .chk-header {
            margin-bottom: 20px;
        }

        .chk-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--chk-muted);
            text-decoration: none;
            margin-bottom: 10px;
            transition: color 0.15s ease;
        }

        .chk-back:hover {
            color: var(--chk-ink);
        }

        .chk-title {
            font-size: clamp(1.45rem, 2.1vw, 1.8rem);
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.15;
            color: var(--chk-ink);
            margin: 0;
        }

        .chk-subtitle {
            font-size: 0.9rem;
            color: var(--chk-muted);
            margin: 6px 0 0;
        }

        .chk-card {
            background: var(--chk-surface);
            border: 1px solid var(--chk-border);
            border-radius: 16px;
            box-shadow: 0 1px 2px rgba(28, 25, 23, 0.04);
        }

        .chk-demo-note {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 14px;
            border-radius: 12px;
            background: #FAF9F6;
            border: 1px solid var(--chk-border);
            font-size: 0.8rem;
            color: var(--chk-ink-soft);
        }

        .chk-demo-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: var(--chk-ink);
            flex-shrink: 0;
        }

        .chk-method-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .chk-method-option {
            display: block;
            border: 1px solid var(--chk-border);
            border-radius: 12px;
            padding: 14px 16px;
            cursor: pointer;
            background: #FFFFFF;
            transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }

        .chk-method-option:hover {
            border-color: #A8A29E;
            background: #FAFAF9;
        }

        .chk-method-option.is-selected {
            border-color: var(--chk-ink);
            background: #FFFFFF;
            box-shadow: 0 0 0 1px var(--chk-ink);
        }

        .chk-radio-ring {
            width: 18px;
            height: 18px;
            border-radius: 999px;
            border: 1.75px solid #A8A29E;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: border-color 0.15s ease;
        }

        .chk-method-option.is-selected .chk-radio-ring {
            border-color: var(--chk-ink);
        }

        .chk-radio-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: var(--chk-ink);
            transform: scale(0);
            transition: transform 0.15s ease;
        }

        .chk-method-option.is-selected .chk-radio-dot {
            transform: scale(1);
        }

        .chk-method-badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 600;
            background: #F5F5F4;
            color: var(--chk-ink-soft);
            border: 1px solid #E7E5E4;
        }

        .chk-detail-box {
            margin-top: 16px;
            padding: 18px;
            border-radius: 12px;
            background: #FAF9F6;
            border: 1px solid var(--chk-border);
        }

        .chk-qr-frame {
            width: 176px;
            height: 176px;
            padding: 12px;
            border-radius: 12px;
            background: #FFFFFF;
            border: 1px solid var(--chk-border);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .chk-va-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 10px;
            background: #FFFFFF;
            border: 1px solid var(--chk-border);
        }

        .chk-copy-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--chk-ink);
            background: #FAF9F6;
            border: 1px solid var(--chk-border);
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease;
            flex-shrink: 0;
        }

        .chk-copy-btn:hover {
            background: #F5F5F4;
            border-color: #A8A29E;
        }

        .chk-ewallet-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 12px;
            border-radius: 9px;
            font-size: 0.78rem;
            font-weight: 600;
            background: #FFFFFF;
            color: var(--chk-ink-soft);
            border: 1px solid var(--chk-border);
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
        }

        .chk-ewallet-pill.is-active {
            background: var(--chk-ink);
            color: #FFFFFF;
            border-color: var(--chk-ink);
        }

        .chk-pay-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            padding: 13px 18px;
            border-radius: 12px;
            border: 1px solid var(--chk-red);
            background: var(--chk-red);
            color: #FFFFFF;
            font-size: 0.9rem;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
        }

        .chk-pay-btn:hover:not(:disabled) {
            background: var(--chk-red-hover);
            border-color: var(--chk-red-hover);
        }

        .chk-pay-btn:disabled {
            opacity: 0.85;
            cursor: wait;
        }

        .chk-summary-card {
            position: sticky;
            top: 88px;
        }

        .chk-summary-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 0.86rem;
            color: var(--chk-ink-soft);
        }

        .chk-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 9px;
            border-radius: 8px;
            font-size: 0.72rem;
            font-weight: 600;
            background: #FFFBEB;
            color: #92400E;
            border: 1px solid #FDE68A;
        }

        @keyframes chkSpin {
            to { transform: rotate(360deg); }
        }

        .chk-spinner {
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: #FFFFFF;
            border-radius: 999px;
            animation: chkSpin 0.7s linear infinite;
            display: none;
        }

        .chk-pay-btn.is-loading .chk-spinner {
            display: inline-block;
        }
    </style>

    @php
        $formattedAmount = 'Rp ' . number_format((int) $transaction->amount, 0, ',', '.');
        $selectedMethod = old('payment_method', $transaction->payment_method ?: 'qris');
    @endphp

    <div class="chk-page">
        <header class="chk-header">
            <a href="{{ route('plans.index') }}" class="chk-back">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                <span>Kembali ke Paket &amp; Kuota</span>
            </a>
            <h1 class="chk-title">Checkout Pembayaran</h1>
            <p class="chk-subtitle">Pilih metode pembayaran untuk mengaktifkan paket {{ $planName }} selama 30 hari.</p>
        </header>

        @if ($errors->any())
            <div class="alert alert-danger rounded-3 border mb-4" role="alert" style="font-size: 0.86rem;">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="row g-4 align-items-start">
            <div class="col-12 col-lg-7">
                <form
                    id="vita-checkout-form"
                    action="{{ route('plans.checkout.pay', ['invoice' => $transaction->invoice_number]) }}"
                    method="POST"
                    class="chk-card p-4"
                >
                    @csrf

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h2 class="fs-6 fw-bold mb-0" style="color: var(--chk-ink);">Metode Pembayaran</h2>
                        <span class="chk-mono" style="font-size: 0.74rem; color: var(--chk-muted);">Batas bayar: {{ $expiresAtLabel }}</span>
                    </div>

                    <div class="chk-demo-note mb-3">
                        <span class="chk-demo-dot" aria-hidden="true"></span>
                        <span><strong>Mode Simulasi Checkout Internal (Demo)</strong> — Tidak ada saldo asli yang terpotong. Paket aktif otomatis setelah konfirmasi.</span>
                    </div>

                    <div class="chk-method-list" role="radiogroup" aria-label="Pilih metode pembayaran">
                        <label class="chk-method-option {{ $selectedMethod === 'qris' ? 'is-selected' : '' }}" data-method-card="qris">
                            <input type="radio" name="payment_method" value="qris" class="visually-hidden" {{ $selectedMethod === 'qris' ? 'checked' : '' }}>
                            <div class="d-flex align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="chk-radio-ring" aria-hidden="true"><span class="chk-radio-dot"></span></span>
                                    <div>
                                        <div class="fw-semibold" style="font-size: 0.88rem; color: var(--chk-ink);">QRIS</div>
                                        <div style="font-size: 0.77rem; color: var(--chk-muted);">Scan dari semua aplikasi mobile banking &amp; e-wallet</div>
                                    </div>
                                </div>
                                <span class="chk-method-badge chk-mono">Instan</span>
                            </div>
                        </label>

                        <label class="chk-method-option {{ $selectedMethod === 'va_bca' ? 'is-selected' : '' }}" data-method-card="va_bca">
                            <input type="radio" name="payment_method" value="va_bca" class="visually-hidden" {{ $selectedMethod === 'va_bca' ? 'checked' : '' }}>
                            <div class="d-flex align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="chk-radio-ring" aria-hidden="true"><span class="chk-radio-dot"></span></span>
                                    <div>
                                        <div class="fw-semibold" style="font-size: 0.88rem; color: var(--chk-ink);">Virtual Account BCA</div>
                                        <div style="font-size: 0.77rem; color: var(--chk-muted);">Transfer via myBCA, BCA mobile, atau ATM BCA</div>
                                    </div>
                                </div>
                                <span class="chk-method-badge chk-mono">BCA VA</span>
                            </div>
                        </label>

                        <label class="chk-method-option {{ $selectedMethod === 'va_mandiri' ? 'is-selected' : '' }}" data-method-card="va_mandiri">
                            <input type="radio" name="payment_method" value="va_mandiri" class="visually-hidden" {{ $selectedMethod === 'va_mandiri' ? 'checked' : '' }}>
                            <div class="d-flex align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="chk-radio-ring" aria-hidden="true"><span class="chk-radio-dot"></span></span>
                                    <div>
                                        <div class="fw-semibold" style="font-size: 0.88rem; color: var(--chk-ink);">Virtual Account Mandiri</div>
                                        <div style="font-size: 0.77rem; color: var(--chk-muted);">Transfer via Livin' by Mandiri atau ATM Mandiri</div>
                                    </div>
                                </div>
                                <span class="chk-method-badge chk-mono">Mandiri VA</span>
                            </div>
                        </label>

                        <label class="chk-method-option {{ $selectedMethod === 'ewallet' ? 'is-selected' : '' }}" data-method-card="ewallet">
                            <input type="radio" name="payment_method" value="ewallet" class="visually-hidden" {{ $selectedMethod === 'ewallet' ? 'checked' : '' }}>
                            <div class="d-flex align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="chk-radio-ring" aria-hidden="true"><span class="chk-radio-dot"></span></span>
                                    <div>
                                        <div class="fw-semibold" style="font-size: 0.88rem; color: var(--chk-ink);">e-Wallet</div>
                                        <div style="font-size: 0.77rem; color: var(--chk-muted);">GoPay, OVO, atau DANA</div>
                                    </div>
                                </div>
                                <span class="chk-method-badge chk-mono">Instan</span>
                            </div>
                        </label>
                    </div>

                    {{-- Detail Panel: QRIS --}}
                    <div class="chk-detail-box" data-method-panel="qris" style="{{ $selectedMethod === 'qris' ? '' : 'display:none;' }}">
                        <div class="d-flex flex-column flex-sm-row align-items-center gap-4">
                            <div class="chk-qr-frame" aria-label="Kode QRIS simulasi">
                                <svg width="148" height="148" viewBox="0 0 148 148" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="QRIS Simulasi VITA">
                                    <rect width="148" height="148" fill="#FFFFFF"/>
                                    {{-- Top-left finder --}}
                                    <rect x="8" y="8" width="36" height="36" rx="4" stroke="#111315" stroke-width="5"/>
                                    <rect x="19" y="19" width="14" height="14" rx="1.5" fill="#111315"/>
                                    {{-- Top-right finder --}}
                                    <rect x="104" y="8" width="36" height="36" rx="4" stroke="#111315" stroke-width="5"/>
                                    <rect x="115" y="19" width="14" height="14" rx="1.5" fill="#111315"/>
                                    {{-- Bottom-left finder --}}
                                    <rect x="8" y="104" width="36" height="36" rx="4" stroke="#111315" stroke-width="5"/>
                                    <rect x="19" y="115" width="14" height="14" rx="1.5" fill="#111315"/>
                                    {{-- Data modules --}}
                                    <rect x="54" y="10" width="8" height="8" fill="#111315"/>
                                    <rect x="70" y="10" width="8" height="8" fill="#111315"/>
                                    <rect x="86" y="10" width="8" height="8" fill="#111315"/>
                                    <rect x="62" y="22" width="12" height="8" fill="#111315"/>
                                    <rect x="82" y="22" width="10" height="8" fill="#111315"/>
                                    <rect x="54" y="34" width="10" height="8" fill="#111315"/>
                                    <rect x="74" y="34" width="16" height="8" fill="#111315"/>
                                    <rect x="10" y="54" width="12" height="8" fill="#111315"/>
                                    <rect x="30" y="54" width="14" height="8" fill="#111315"/>
                                    <rect x="54" y="54" width="8" height="14" fill="#111315"/>
                                    <rect x="86" y="54" width="8" height="14" fill="#111315"/>
                                    <rect x="104" y="54" width="12" height="8" fill="#111315"/>
                                    <rect x="126" y="54" width="12" height="8" fill="#111315"/>
                                    <rect x="10" y="70" width="8" height="16" fill="#111315"/>
                                    <rect x="26" y="70" width="16" height="8" fill="#111315"/>
                                    <rect x="104" y="70" width="8" height="18" fill="#111315"/>
                                    <rect x="120" y="70" width="18" height="8" fill="#111315"/>
                                    <rect x="22" y="86" width="14" height="8" fill="#111315"/>
                                    <rect x="54" y="86" width="14" height="8" fill="#111315"/>
                                    <rect x="78" y="86" width="16" height="8" fill="#111315"/>
                                    <rect x="120" y="86" width="10" height="8" fill="#111315"/>
                                    <rect x="54" y="104" width="8" height="16" fill="#111315"/>
                                    <rect x="70" y="104" width="16" height="8" fill="#111315"/>
                                    <rect x="94" y="104" width="14" height="14" fill="#111315"/>
                                    <rect x="118" y="104" width="20" height="8" fill="#111315"/>
                                    <rect x="70" y="120" width="14" height="18" fill="#111315"/>
                                    <rect x="92" y="126" width="16" height="12" fill="#111315"/>
                                    <rect x="118" y="120" width="10" height="18" fill="#111315"/>
                                    <rect x="132" y="128" width="8" height="10" fill="#111315"/>
                                    {{-- Center VITA marker --}}
                                    <rect x="64" y="64" width="20" height="20" rx="5" fill="#E42313"/>
                                    <path d="M69 74H71.5L73 70L75 78L76.5 74H79" stroke="#FFFFFF" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                            <div class="flex-grow-1 text-center text-sm-start">
                                <div class="fw-bold mb-1" style="font-size: 0.9rem; color: var(--chk-ink);">VITA AI TECHNOLOGIES · QRIS</div>
                                <div class="chk-mono fw-bold mb-2" style="font-size: 1.05rem; color: var(--chk-ink);">{{ $formattedAmount }}</div>
                                <p class="mb-0" style="font-size: 0.8rem; color: var(--chk-muted); line-height: 1.5;">
                                    Pindai kode QR menggunakan aplikasi pembayaran pilihanmu, lalu tekan tombol <strong>Konfirmasi &amp; Bayar Sekarang</strong> di bawah untuk menyelesaikan simulasi.
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Detail Panel: VA BCA --}}
                    <div class="chk-detail-box" data-method-panel="va_bca" style="{{ $selectedMethod === 'va_bca' ? '' : 'display:none;' }}">
                        <div class="small fw-semibold mb-2" style="color: var(--chk-ink);">Nomor Virtual Account BCA</div>
                        <div class="chk-va-box mb-2">
                            <span class="chk-mono fw-bold" style="font-size: 1.05rem; letter-spacing: 0.04em; color: var(--chk-ink);">{{ $vaBcaNumber }}</span>
                            <button type="button" class="chk-copy-btn" data-copy-value="{{ $vaBcaNumber }}">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                <span>Salin</span>
                            </button>
                        </div>
                        <p class="mb-0" style="font-size: 0.78rem; color: var(--chk-muted); line-height: 1.5;">
                            Transfer tepat sebesar <span class="chk-mono fw-semibold" style="color: var(--chk-ink);">{{ $formattedAmount }}</span> ke nomor Virtual Account di atas, lalu klik tombol konfirmasi di bawah.
                        </p>
                    </div>

                    {{-- Detail Panel: VA Mandiri --}}
                    <div class="chk-detail-box" data-method-panel="va_mandiri" style="{{ $selectedMethod === 'va_mandiri' ? '' : 'display:none;' }}">
                        <div class="small fw-semibold mb-2" style="color: var(--chk-ink);">Nomor Virtual Account Mandiri</div>
                        <div class="chk-va-box mb-2">
                            <span class="chk-mono fw-bold" style="font-size: 1.05rem; letter-spacing: 0.04em; color: var(--chk-ink);">{{ $vaMandiriNumber }}</span>
                            <button type="button" class="chk-copy-btn" data-copy-value="{{ $vaMandiriNumber }}">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                <span>Salin</span>
                            </button>
                        </div>
                        <p class="mb-0" style="font-size: 0.78rem; color: var(--chk-muted); line-height: 1.5;">
                            Masukkan nomor Virtual Account Mandiri di Livin' by Mandiri atau ATM dengan nominal <span class="chk-mono fw-semibold" style="color: var(--chk-ink);">{{ $formattedAmount }}</span>, lalu klik konfirmasi.
                        </p>
                    </div>

                    {{-- Detail Panel: e-Wallet --}}
                    <div class="chk-detail-box" data-method-panel="ewallet" style="{{ $selectedMethod === 'ewallet' ? '' : 'display:none;' }}">
                        <div class="small fw-semibold mb-2" style="color: var(--chk-ink);">Pilih Aplikasi e-Wallet</div>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <button type="button" class="chk-ewallet-pill is-active" data-ewallet-choice="GoPay">GoPay</button>
                            <button type="button" class="chk-ewallet-pill" data-ewallet-choice="OVO">OVO</button>
                            <button type="button" class="chk-ewallet-pill" data-ewallet-choice="DANA">DANA</button>
                        </div>
                        <p class="mb-0" style="font-size: 0.78rem; color: var(--chk-muted); line-height: 1.5;">
                            Tagihan <span class="chk-mono fw-semibold" style="color: var(--chk-ink);">{{ $formattedAmount }}</span> akan diproses melalui <strong id="chk-ewallet-label" style="color: var(--chk-ink);">GoPay</strong>. Tekan tombol konfirmasi di bawah untuk menyelesaikan pembayaran.
                        </p>
                    </div>

                    <div class="mt-4">
                        @if (config('vita.allow_simulated_checkout'))
                            <button type="submit" id="vita-pay-submit" class="chk-pay-btn">
                                <span class="chk-spinner" aria-hidden="true"></span>
                                <span id="vita-pay-submit-label">Konfirmasi &amp; Bayar Sekarang</span>
                            </button>
                        @else
                            <div class="chk-demo-note" role="status">
                                <span class="chk-demo-dot" aria-hidden="true"></span>
                                <span>Simulasi pembayaran checkout sedang dinonaktifkan pada lingkungan ini. Hubungi admin untuk aktivasi paket.</span>
                            </div>
                        @endif
                    </div>
                </form>
            </div>

            <div class="col-12 col-lg-5">
                <aside class="chk-card chk-summary-card p-4" aria-label="Ringkasan pesanan">
                    <div class="d-flex align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom" style="border-color: var(--chk-divider) !important;">
                        <h2 class="fs-6 fw-bold mb-0" style="color: var(--chk-ink);">Ringkasan Pesanan</h2>
                        <span class="chk-status-pill">Menunggu Pembayaran</span>
                    </div>

                    <div class="d-flex flex-column gap-2 pb-3 mb-3 border-bottom" style="border-color: var(--chk-divider) !important;">
                        <div class="chk-summary-row">
                            <span style="color: var(--chk-muted);">Nomor Invoice</span>
                            <span class="chk-mono fw-semibold" style="color: var(--chk-ink);">#{{ $transaction->invoice_number }}</span>
                        </div>
                        <div class="chk-summary-row">
                            <span style="color: var(--chk-muted);">Paket</span>
                            <span class="fw-semibold" style="color: var(--chk-ink);">{{ $planName }}</span>
                        </div>
                        <div class="chk-summary-row">
                            <span style="color: var(--chk-muted);">Kuota Kredit AI</span>
                            <span class="chk-mono" style="color: var(--chk-ink);">{{ number_format((int) $planLimit, 0, ',', '.') }} / siklus</span>
                        </div>
                        <div class="chk-summary-row">
                            <span style="color: var(--chk-muted);">Durasi Aktif</span>
                            <span class="chk-mono" style="color: var(--chk-ink);">30 Hari</span>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-2 pb-3 mb-3 border-bottom" style="border-color: var(--chk-divider) !important;">
                        <div class="chk-summary-row">
                            <span>Harga Paket</span>
                            <span class="chk-mono">{{ $formattedAmount }}</span>
                        </div>
                        <div class="chk-summary-row">
                            <span>Biaya Layanan</span>
                            <span class="chk-mono">Rp 0</span>
                        </div>
                    </div>

                    <div class="d-flex align-items-baseline justify-content-between gap-2 mb-4">
                        <span class="fw-bold" style="font-size: 0.95rem; color: var(--chk-ink);">Total Pembayaran</span>
                        <span class="chk-mono fw-bold" style="font-size: 1.3rem; color: var(--chk-ink);">{{ $formattedAmount }}</span>
                    </div>

                    <a href="{{ route('plans.index') }}" class="d-inline-flex align-items-center justify-content-center w-100 py-2 px-3 rounded-3 text-decoration-none fw-semibold" style="font-size: 0.82rem; color: var(--chk-ink-soft); border: 1px solid var(--chk-border); background: #FAF9F6;">
                        Batalkan &amp; Kembali ke Paket
                    </a>
                </aside>
            </div>
        </div>
    </div>

    <script>
        document.body.style.backgroundColor = '#FAF9F6';

        (function () {
            const methodCards = document.querySelectorAll('[data-method-card]');
            const methodPanels = document.querySelectorAll('[data-method-panel]');
            const form = document.getElementById('vita-checkout-form');
            const submitBtn = document.getElementById('vita-pay-submit');
            const submitLabel = document.getElementById('vita-pay-submit-label');
            const ewalletPills = document.querySelectorAll('[data-ewallet-choice]');
            const ewalletLabel = document.getElementById('chk-ewallet-label');
            const copyButtons = document.querySelectorAll('[data-copy-value]');

            function selectMethod(method) {
                methodCards.forEach((card) => {
                    const isSelected = card.getAttribute('data-method-card') === method;
                    card.classList.toggle('is-selected', isSelected);
                    const radio = card.querySelector('input[type="radio"]');
                    if (radio) {
                        radio.checked = isSelected;
                    }
                });

                methodPanels.forEach((panel) => {
                    const isMatch = panel.getAttribute('data-method-panel') === method;
                    panel.style.display = isMatch ? '' : 'none';
                });
            }

            methodCards.forEach((card) => {
                card.addEventListener('click', function () {
                    const method = card.getAttribute('data-method-card');
                    if (method) {
                        selectMethod(method);
                    }
                });
            });

            ewalletPills.forEach((pill) => {
                pill.addEventListener('click', function () {
                    const name = pill.getAttribute('data-ewallet-choice') || 'GoPay';
                    ewalletPills.forEach((item) => item.classList.toggle('is-active', item === pill));
                    if (ewalletLabel) {
                        ewalletLabel.textContent = name;
                    }
                });
            });

            copyButtons.forEach((btn) => {
                btn.addEventListener('click', function () {
                    const value = btn.getAttribute('data-copy-value') || '';
                    const textNode = btn.querySelector('span');
                    if (!value) {
                        return;
                    }

                    const finish = () => {
                        if (!textNode) return;
                        const prev = textNode.textContent;
                        textNode.textContent = 'Tersalin';
                        setTimeout(() => {
                            textNode.textContent = prev || 'Salin';
                        }, 1600);
                    };

                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(value).then(finish).catch(finish);
                    } else {
                        const tmp = document.createElement('input');
                        tmp.value = value;
                        document.body.appendChild(tmp);
                        tmp.select();
                        document.execCommand('copy');
                        tmp.remove();
                        finish();
                    }
                });
            });

            if (form && submitBtn) {
                let submitting = false;
                form.addEventListener('submit', function (event) {
                    if (submitting) {
                        return;
                    }

                    event.preventDefault();
                    submitting = true;
                    submitBtn.disabled = true;
                    submitBtn.classList.add('is-loading');
                    if (submitLabel) {
                        submitLabel.textContent = 'Memverifikasi pembayaran...';
                    }

                    window.setTimeout(function () {
                        form.submit();
                    }, 1000);
                });
            }
        })();
    </script>
@endsection
