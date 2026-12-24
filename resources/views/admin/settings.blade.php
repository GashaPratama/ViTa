@extends('layouts.app')

@section('title', 'Pengaturan Sistem')

@section('content')
    @include('admin.partials.styles')

    <style>
        .adm-switch {
            width: 44px;
            height: 24px;
            cursor: pointer;
            background-color: #D6D3D1;
            border-color: #D6D3D1;
        }

        .adm-switch:checked {
            background-color: #E42313;
            border-color: #E42313;
        }

        .adm-switch:focus {
            box-shadow: 0 0 0 3px rgba(228, 35, 19, 0.16);
            border-color: #E42313;
        }

        .adm-pause-box {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            padding: 16px;
            border-radius: 12px;
            border: 1px solid var(--adm-border);
            background: #FAF9F6;
        }

        .adm-pause-box.is-paused {
            border-color: rgba(228, 35, 19, 0.35);
            background: #FEF2F2;
        }
    </style>

    <div class="adm-page">
        <header class="adm-header">
            <div>
                <h1 class="adm-title">Pengaturan Sistem</h1>
                <p class="adm-subtitle">Atur batas kuota paket Free, kontak WhatsApp admin, mode darurat AI, dan asumsi tarif API</p>
            </div>
            <a href="{{ route('admin.tokens') }}" class="adm-btn">Monitoring Token →</a>
        </header>

        <form method="post" action="{{ route('admin.settings.update') }}" class="d-flex flex-column gap-4">
            @csrf
            <input type="hidden" name="_settings_scope" value="full">

            <section class="adm-card overflow-hidden" aria-labelledby="settings-quota-title">
                <div class="adm-section-head">
                    <div>
                        <h2 class="adm-section-title" id="settings-quota-title">Batas Kuota Paket Free</h2>
                        <p class="adm-section-sub">Berlaku langsung sebagai batas token bulanan untuk seluruh pengguna Free Plan · Reset setiap tgl 1 pukul 07:00 WIB</p>
                    </div>
                </div>
                <div class="p-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="settingAiLimit" class="form-label small fw-semibold mb-1" style="color: #111315;">Limit AI Bulanan (Free)</label>
                            <div class="input-group">
                                <input type="number" id="settingAiLimit" name="ai_daily_tokens" value="{{ old('ai_daily_tokens', $freeAiLimit) }}" min="1000" max="20000000" step="1000" required class="form-control adm-search-input adm-mono" style="border-top-right-radius: 0; border-bottom-right-radius: 0;">
                                <span class="input-group-text adm-mono small" style="background: #FAF9F6; border-color: rgba(214, 211, 209, 0.9); color: #78716C; border-top-right-radius: 10px; border-bottom-right-radius: 10px;">token / bulan</span>
                            </div>
                            <div id="settingAiPreview" class="adm-mono mt-1" style="font-size: 0.7rem; color: #78716C;">
                                Pro (5×): {{ number_format($freeAiLimit * 5, 0, ',', '.') }} · Ultra (10×): {{ number_format($freeAiLimit * 10, 0, ',', '.') }}
                            </div>
                            @if (! empty($nextResetLabel))
                                <div class="mt-1" style="font-size: 0.7rem; color: #78716C;">Reset berikutnya: <span class="adm-mono">{{ $nextResetLabel }}</span></div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            <section class="adm-card overflow-hidden" aria-labelledby="settings-wa-title">
                <div class="adm-section-head">
                    <div>
                        <h2 class="adm-section-title" id="settings-wa-title">Upgrade Manual WhatsApp &amp; Mode Darurat</h2>
                        <p class="adm-section-sub">Kontak aktivasi Pro Plan dan sakelar jeda sementara seluruh fitur AI</p>
                    </div>
                    <span class="adm-badge {{ $aiPaused ? 'adm-badge-admin' : 'adm-badge-pro' }}">
                        {{ $aiPaused ? 'AI Dijeda' : 'AI Aktif' }}
                    </span>
                </div>
                <div class="p-4 d-flex flex-column gap-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="settingAdminWa" class="form-label small fw-semibold mb-1" style="color: #111315;">Nomor WhatsApp Admin</label>
                            <input type="text" id="settingAdminWa" name="admin_whatsapp" value="{{ old('admin_whatsapp', $adminWhatsapp) }}" placeholder="628xxxxxxxxxx" class="adm-search-input adm-mono">
                            <div class="small mt-1" style="color: #78716C; font-size: 0.74rem;">Format kode negara tanpa tanda +, misalnya 6285326994413.</div>
                        </div>
                    </div>

                    <div class="adm-pause-box {{ $aiPaused ? 'is-paused' : '' }}">
                        <div class="min-w-0">
                            <label for="settingAiPaused" class="fw-semibold small d-block mb-1" style="color: #111315; cursor: pointer;">Jeda AI Sementara (Maintenance AI)</label>
                            <p class="small mb-0" style="color: #57534E;">Jika diaktifkan, seluruh permintaan ViBOT dan VITA Live Voice diblokir sementara dengan pesan pemeliharaan. Pengguna tetap dapat menambah jadwal manual di halaman Aktivitas Harian dan Jadwal Olahraga.</p>
                        </div>
                        <div class="form-check form-switch m-0 pt-1">
                            <input type="hidden" name="ai_paused" value="0">
                            <input class="form-check-input adm-switch" type="checkbox" role="switch" id="settingAiPaused" name="ai_paused" value="1" @checked(old('ai_paused', $aiPaused ? '1' : '0') == '1')>
                        </div>
                    </div>
                </div>
            </section>

            <section class="adm-card overflow-hidden" aria-labelledby="settings-cost-title">
                <div class="adm-section-head">
                    <div>
                        <h2 class="adm-section-title" id="settings-cost-title">Asumsi Estimasi Biaya API</h2>
                        <p class="adm-section-sub">Digunakan untuk menghitung estimasi biaya OpenAI API di halaman Monitoring Token</p>
                    </div>
                </div>
                <div class="p-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="settingUsdToIdr" class="form-label small fw-semibold mb-1" style="color: #111315;">Kurs USD → IDR</label>
                            <div class="input-group">
                                <span class="input-group-text adm-mono small" style="background: #FAF9F6; border-color: rgba(214, 211, 209, 0.9); color: #78716C; border-top-left-radius: 10px; border-bottom-left-radius: 10px;">Rp</span>
                                <input type="number" id="settingUsdToIdr" name="usd_to_idr_rate" value="{{ old('usd_to_idr_rate', (int) $usdToIdrRate) }}" min="1000" max="100000" step="50" required class="form-control adm-search-input adm-mono" style="border-top-left-radius: 0; border-bottom-left-radius: 0;">
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="settingVibotCost" class="form-label small fw-semibold mb-1" style="color: #111315;">Tarif ViBOT per 1 juta token (USD)</label>
                            <div class="input-group">
                                <span class="input-group-text adm-mono small" style="background: #FAF9F6; border-color: rgba(214, 211, 209, 0.9); color: #78716C; border-top-left-radius: 10px; border-bottom-left-radius: 10px;">$</span>
                                <input type="number" id="settingVibotCost" name="vibot_cost_per_1m_tokens_usd" value="{{ old('vibot_cost_per_1m_tokens_usd', number_format($vibotCostPer1m, 2, '.', '')) }}" min="0" max="1000" step="0.01" required class="form-control adm-search-input adm-mono" style="border-top-left-radius: 0; border-bottom-left-radius: 0;">
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="settingVoiceCost" class="form-label small fw-semibold mb-1" style="color: #111315;">Tarif Voice per 1 juta token (USD)</label>
                            <div class="input-group">
                                <span class="input-group-text adm-mono small" style="background: #FAF9F6; border-color: rgba(214, 211, 209, 0.9); color: #78716C; border-top-left-radius: 10px; border-bottom-left-radius: 10px;">$</span>
                                <input type="number" id="settingVoiceCost" name="voice_cost_per_1m_tokens_usd" value="{{ old('voice_cost_per_1m_tokens_usd', number_format($voiceCostPer1m, 2, '.', '')) }}" min="0" max="1000" step="0.01" required class="form-control adm-search-input adm-mono" style="border-top-left-radius: 0; border-bottom-left-radius: 0;">
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                <a href="{{ route('admin.dashboard') }}" class="adm-btn">Kembali ke Overview</a>
                <button type="submit" class="adm-btn adm-btn-red px-4 py-2">Simpan Pengaturan</button>
            </div>
        </form>
    </div>

    <script>
        (function () {
            document.body.style.backgroundColor = '#FAF9F6';

            function bindMultiplierPreview(inputId, previewId) {
                var input = document.getElementById(inputId);
                var preview = document.getElementById(previewId);
                if (!input || !preview) return;
                input.addEventListener('input', function () {
                    var val = Math.max(0, parseInt(input.value || '0', 10) || 0);
                    preview.textContent = 'Pro (5×): ' + (val * 5).toLocaleString('id-ID') + ' · Ultra (10×): ' + (val * 10).toLocaleString('id-ID');
                });
            }

            bindMultiplierPreview('settingAiLimit', 'settingAiPreview');
        })();
    </script>
@endsection
