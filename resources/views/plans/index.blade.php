@extends('layouts.app')

@section('title', 'Paket & Kuota AI')
@section('meta_description', 'Bandingkan paket Free, Pro, dan Ultra VITA. Pilih kapasitas kredit AI, analisis foto jadwal, pengingat WhatsApp, dan manajemen tim sesuai kebutuhanmu.')

@section('content')
    <style>
        .pln-page {
            --pln-bg: #FAF9F6;
            --pln-surface: #FFFFFF;
            --pln-ink: #111315;
            --pln-ink-soft: #44403C;
            --pln-muted: #78716C;
            --pln-border: rgba(214, 211, 209, 0.9);
            --pln-divider: #F5F5F4;
            --pln-red: #E42313;
            --pln-red-hover: #C81D0F;
            --pln-mono: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--pln-ink);
        }

        .pln-mono {
            font-family: var(--pln-mono);
            font-variant-numeric: tabular-nums;
        }

        .pln-header {
            margin-bottom: 20px;
        }

        .pln-title {
            font-size: clamp(1.5rem, 2.2vw, 1.875rem);
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.15;
            color: var(--pln-ink);
            margin: 0;
        }

        .pln-subtitle {
            font-size: 0.92rem;
            color: var(--pln-muted);
            margin: 6px 0 0;
        }

        .pln-card {
            background: var(--pln-surface);
            border: 1px solid var(--pln-border);
            border-radius: 16px;
            box-shadow: 0 1px 2px rgba(28, 25, 23, 0.04);
        }

        .pln-usage-strip {
            padding: 18px 22px;
            margin-bottom: 24px;
        }

        .pln-progress-track {
            height: 7px;
            border-radius: 999px;
            background: #E7E5E4;
            overflow: hidden;
        }

        .pln-progress-fill {
            height: 100%;
            border-radius: 999px;
            transition: width 0.25s ease;
        }

        .pln-tier-card {
            padding: 24px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 20px;
            transition: border-color 0.16s ease, box-shadow 0.16s ease;
        }

        .pln-tier-card.is-popular {
            border-color: rgba(220, 38, 38, 0.8);
            box-shadow: 0 4px 16px rgba(28, 25, 23, 0.05);
        }

        .pln-badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: 8px;
            font-size: 0.7rem;
            font-weight: 600;
            border: 1px solid transparent;
            white-space: nowrap;
        }

        .pln-badge-current {
            background: #ECFDF5;
            color: #047857;
            border-color: #A7F3D0;
        }

        .pln-badge-popular {
            background: #FEF2F2;
            color: #B91C1C;
            border-color: #FECACA;
        }

        .pln-badge-tier {
            background: #F5F5F4;
            color: #44403C;
            border-color: #E7E5E4;
        }

        .pln-tier-name {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--pln-ink);
            margin: 0;
        }

        .pln-price {
            font-size: 1.75rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--pln-ink);
            line-height: 1.15;
        }

        .pln-period {
            font-size: 0.82rem;
            color: var(--pln-muted);
            font-weight: 500;
        }

        .pln-quota-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            border-radius: 10px;
            background: #FAF9F6;
            border: 1px solid var(--pln-border);
            font-size: 0.76rem;
            color: var(--pln-ink-soft);
        }

        .pln-feature-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        .pln-feature-list li {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 0.84rem;
            color: var(--pln-ink-soft);
            line-height: 1.4;
        }

        .pln-check {
            color: #047857;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .pln-cta {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 10px 16px;
            border-radius: 11px;
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid transparent;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .pln-cta-upgrade {
            background: #111315;
            color: #FFFFFF;
            border-color: #111315;
        }

        .pln-cta-upgrade:hover {
            background: var(--pln-red);
            border-color: var(--pln-red);
            color: #FFFFFF;
        }

        .pln-cta-active {
            background: #F5F5F4;
            color: #78716C;
            border-color: #E7E5E4;
            cursor: default;
            pointer-events: none;
        }

        .pln-cta-outline {
            background: #FFFFFF;
            color: var(--pln-ink-soft);
            border-color: var(--pln-border);
        }

        .pln-cta-outline:hover {
            background: #FAF9F6;
            color: var(--pln-ink);
            border-color: #D6D3D1;
        }

        .pln-compare-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
        }

        .pln-compare-table thead th {
            padding: 14px 20px;
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--pln-ink);
            background: #FAF9F6;
            border-bottom: 1px solid var(--pln-border);
            white-space: nowrap;
        }

        .pln-compare-table tbody tr.pln-group-row td {
            padding: 10px 20px;
            font-size: 0.74rem;
            font-weight: 700;
            color: var(--pln-muted);
            background: rgba(250, 249, 246, 0.7);
            border-top: 1px solid var(--pln-border);
            border-bottom: 1px solid var(--pln-divider);
        }

        .pln-compare-table tbody td {
            padding: 13px 20px;
            border-bottom: 1px solid var(--pln-divider);
            color: var(--pln-ink-soft);
            vertical-align: middle;
        }

        .pln-compare-table tbody tr:last-child td {
            border-bottom: none;
        }

        .pln-alert-success {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            margin-bottom: 20px;
            border-radius: 14px;
            background: #ECFDF5;
            border: 1px solid #A7F3D0;
            color: #065F46;
            font-size: 0.87rem;
        }

        .pln-support-footer {
            margin-top: 20px;
            text-align: center;
            font-size: 0.82rem;
            color: var(--pln-muted);
        }

        .pln-support-footer a {
            color: var(--pln-ink);
            font-weight: 600;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .pln-support-footer a:hover {
            color: var(--pln-red);
        }
    </style>

    <div class="pln-page">
        <header class="pln-header">
            <h1 class="pln-title">Paket &amp; Kuota AI</h1>
            <p class="pln-subtitle">Pilih kapasitas kredit AI yang sesuai dengan ritme kerjamu.</p>
        </header>

        @if (request('payment') === 'success')
            @php
                $paidInvoice = trim((string) request('invoice', ''));
            @endphp
            <div class="pln-alert-success" role="status">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <span>
                    @if ($paidInvoice !== '')
                        Pembayaran berhasil (Invoice: <strong class="pln-mono">#{{ $paidInvoice }}</strong>). Paketmu kini aktif dan berlaku selama 30 hari.
                    @else
                        Pembayaran berhasil. Paketmu kini aktif dan berlaku selama 30 hari.
                    @endif
                </span>
            </div>
        @endif

        @php
            $percent = (int) ($usage['total_percent'] ?? 0);
            $fillColor = $percent >= 80 ? '#E42313' : '#111315';
        @endphp

        <section class="pln-card pln-usage-strip" aria-label="Ringkasan pemakaian kuota siklus saat ini">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="pln-badge pln-badge-current">{{ $usage['plan_label'] }} · {{ $usage['multiplier_label'] }}</span>
                    <span class="small fw-semibold" style="color: var(--pln-ink);">
                        Kuota kredit AI siklus ini:
                        <span class="pln-mono">{{ number_format((int) $usage['total_used'], 0, ',', '.') }} / {{ number_format((int) $usage['total_limit'], 0, ',', '.') }} kredit</span>
                    </span>
                </div>
                <span class="pln-mono small fw-semibold" style="color: {{ $percent >= 80 ? 'var(--pln-red)' : 'var(--pln-ink)' }};">{{ $percent }}% terpakai</span>
            </div>

            <div class="pln-progress-track mb-2" aria-hidden="true">
                <div class="pln-progress-fill" style="width: {{ $percent }}%; background: {{ $fillColor }};"></div>
            </div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2" style="font-size: 0.76rem; color: var(--pln-muted);">
                <span class="pln-mono">ViBOT {{ number_format((int) $usage['vibot_used'], 0, ',', '.') }} · Voice {{ number_format((int) $usage['voice_used'], 0, ',', '.') }}</span>
                <span>Reset setiap tgl 1 pukul 07:00 WIB @if (! empty($usage['next_reset_label'])) · Berikutnya: <span class="pln-mono">{{ $usage['next_reset_label'] }}</span> @endif</span>
            </div>
        </section>

        <section class="row g-4 mb-4" aria-label="Pilihan paket VITA">
            @foreach ($tiers as $tier)
                @php
                    $isCurrent = $currentPlan === $tier['key'];
                    $isUpgrade = $tier['rank'] > $currentRank;
                    $isDowngrade = $tier['rank'] < $currentRank;
                @endphp
                <div class="col-12 col-md-4">
                    <article class="pln-card pln-tier-card {{ $tier['popular'] ? 'is-popular' : '' }}">
                        <div>
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <h2 class="pln-tier-name">{{ $tier['name'] }}</h2>
                                    <span class="pln-badge pln-badge-tier pln-mono">{{ $tier['multiplier_label'] }}</span>
                                </div>
                                @if ($isCurrent)
                                    <span class="pln-badge pln-badge-current">Paket Saat Ini</span>
                                @elseif ($tier['popular'])
                                    <span class="pln-badge pln-badge-popular">Paling Populer</span>
                                @endif
                            </div>

                            <div class="d-flex align-items-baseline gap-1 mb-2">
                                <span class="pln-price pln-mono">{{ $tier['price'] }}</span>
                                <span class="pln-period">{{ $tier['period'] }}</span>
                            </div>

                            <p class="small mb-3" style="color: var(--pln-muted); line-height: 1.45;">{{ $tier['description'] }}</p>

                            <div class="pln-quota-pill pln-mono mb-3">
                                <span>{{ number_format((int) $tier['limit'], 0, ',', '.') }} kredit / bulan</span>
                            </div>

                            <ul class="pln-feature-list">
                                @foreach ($tier['highlights'] as $highlight)
                                    <li>
                                        <svg class="pln-check" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                        <span>{{ $highlight }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="pt-2">
                            @if ($isCurrent)
                                <button type="button" class="pln-cta pln-cta-active" disabled>Paket Aktif</button>
                            @elseif ($isUpgrade && in_array($tier['key'], ['pro', 'ultra'], true))
                                <form action="{{ route('plans.checkout') }}" method="POST" class="m-0">
                                    @csrf
                                    <input type="hidden" name="plan" value="{{ $tier['key'] }}">
                                    <button type="submit" class="pln-cta pln-cta-upgrade">
                                        <span>{{ $tier['cta_label'] }}</span>
                                        <span aria-hidden="true">→</span>
                                    </button>
                                </form>
                            @elseif ($isDowngrade)
                                @if ($supportWaUrl)
                                    <a href="{{ $supportWaUrl }}" target="_blank" rel="noopener noreferrer" class="pln-cta pln-cta-outline">
                                        <span>Hubungi Admin</span>
                                    </a>
                                @endif
                            @endif
                        </div>
                    </article>
                </div>
            @endforeach
        </section>

        <section class="pln-card overflow-hidden" aria-labelledby="pln-compare-heading">
            <div class="px-4 py-3 border-bottom" style="border-color: var(--pln-divider) !important;">
                <h2 class="fs-6 fw-bold mb-0" id="pln-compare-heading" style="color: var(--pln-ink);">Perbandingan Fitur Lengkap</h2>
            </div>

            <div class="table-responsive">
                <table class="pln-compare-table">
                    <thead>
                        <tr>
                            <th style="min-width: 240px;">Fitur</th>
                            <th class="text-center">Free (1×)</th>
                            <th class="text-center" style="color: #047857;">Pro (5×)</th>
                            <th class="text-center" style="color: #B91C1C;">Ultra (10×)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="pln-group-row">
                            <td colspan="4">Kuota &amp; AI</td>
                        </tr>
                        <tr>
                            <td class="fw-medium" style="color: var(--pln-ink);">Kuota Kredit AI / Siklus</td>
                            <td class="text-center pln-mono">{{ number_format($freeLimit, 0, ',', '.') }}</td>
                            <td class="text-center pln-mono fw-semibold" style="color: #047857;">{{ number_format($proLimit, 0, ',', '.') }}</td>
                            <td class="text-center pln-mono fw-semibold" style="color: #B91C1C;">{{ number_format($ultraLimit, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="fw-medium" style="color: var(--pln-ink);">ViBOT Chat &amp; VITA Live Voice</td>
                            @for ($i = 0; $i < 3; $i++)
                                <td class="text-center">
                                    <svg class="pln-check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-label="Tersedia"><polyline points="20 6 9 17 4 12"/></svg>
                                </td>
                            @endfor
                        </tr>
                        <tr>
                            <td class="fw-medium" style="color: var(--pln-ink);">Analisis Foto Jadwal (Vision)</td>
                            <td class="text-center" style="color: #A8A29E;">—</td>
                            <td class="text-center">
                                <svg class="pln-check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-label="Tersedia"><polyline points="20 6 9 17 4 12"/></svg>
                            </td>
                            <td class="text-center">
                                <svg class="pln-check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-label="Tersedia"><polyline points="20 6 9 17 4 12"/></svg>
                            </td>
                        </tr>
                        <tr>
                            <td class="fw-medium" style="color: var(--pln-ink);">Siklus Reset</td>
                            <td class="text-center pln-mono" style="font-size: 0.78rem;">Tgl 1, 07:00 WIB</td>
                            <td class="text-center pln-mono" style="font-size: 0.78rem;">Tgl 1, 07:00 WIB</td>
                            <td class="text-center pln-mono" style="font-size: 0.78rem;">Tgl 1, 07:00 WIB</td>
                        </tr>

                        <tr class="pln-group-row">
                            <td colspan="4">Produktivitas &amp; Otomasi</td>
                        </tr>
                        <tr>
                            <td class="fw-medium" style="color: var(--pln-ink);">Tambah Jadwal &amp; Olahraga Manual</td>
                            <td class="text-center pln-mono" style="font-size: 0.78rem;">Unlimited</td>
                            <td class="text-center pln-mono" style="font-size: 0.78rem;">Unlimited</td>
                            <td class="text-center pln-mono" style="font-size: 0.78rem;">Unlimited</td>
                        </tr>
                        <tr>
                            <td class="fw-medium" style="color: var(--pln-ink);">Burnout Shield &amp; Pusat Persetujuan</td>
                            @for ($i = 0; $i < 3; $i++)
                                <td class="text-center">
                                    <svg class="pln-check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-label="Tersedia"><polyline points="20 6 9 17 4 12"/></svg>
                                </td>
                            @endfor
                        </tr>
                        <tr>
                            <td class="fw-medium" style="color: var(--pln-ink);">Pengingat &amp; Bot WhatsApp (-30 mnt)</td>
                            <td class="text-center" style="color: #A8A29E;">—</td>
                            <td class="text-center">
                                <svg class="pln-check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-label="Tersedia"><polyline points="20 6 9 17 4 12"/></svg>
                            </td>
                            <td class="text-center">
                                <svg class="pln-check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-label="Tersedia"><polyline points="20 6 9 17 4 12"/></svg>
                            </td>
                        </tr>
                        <tr>
                            <td class="fw-medium" style="color: var(--pln-ink);">Kapasitas Tim Kerja</td>
                            <td class="text-center pln-mono" style="font-size: 0.78rem;">Maks. 1 tim</td>
                            <td class="text-center pln-mono fw-semibold" style="font-size: 0.78rem; color: #047857;">Maks. 5 tim</td>
                            <td class="text-center pln-mono fw-semibold" style="font-size: 0.78rem; color: #B91C1C;">Unlimited</td>
                        </tr>
                        <tr>
                            <td class="fw-medium" style="color: var(--pln-ink);">Export Laporan Tim (PDF)</td>
                            <td class="text-center" style="color: #A8A29E;">—</td>
                            <td class="text-center">
                                <svg class="pln-check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-label="Tersedia"><polyline points="20 6 9 17 4 12"/></svg>
                            </td>
                            <td class="text-center">
                                <svg class="pln-check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-label="Tersedia"><polyline points="20 6 9 17 4 12"/></svg>
                            </td>
                        </tr>

                        <tr class="pln-group-row">
                            <td colspan="4">Dukungan</td>
                        </tr>
                        <tr>
                            <td class="fw-medium" style="color: var(--pln-ink);">Bantuan via WhatsApp</td>
                            <td class="text-center">Standar</td>
                            <td class="text-center fw-semibold" style="color: var(--pln-ink);">Prioritas</td>
                            <td class="text-center fw-semibold" style="color: var(--pln-ink);">Prioritas Utama</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        @if ($supportWaUrl)
            <p class="pln-support-footer">
                Kendala pembayaran? <a href="{{ $supportWaUrl }}" target="_blank" rel="noopener noreferrer">Hubungi Admin via WhatsApp</a>
            </p>
        @endif
    </div>

    <script>
        document.body.style.backgroundColor = '#FAF9F6';
    </script>
@endsection
