<style>
    .vita-pwa-banner {
        position: fixed;
        left: 50%;
        bottom: 18px;
        transform: translateX(-50%);
        z-index: 1085;
        width: min(calc(100vw - 24px), 460px);
        background: #FAF9F6;
        color: #111315;
        border: 1px solid rgba(214, 211, 209, 0.95);
        border-radius: 14px;
        padding: 11px 14px;
        box-shadow: 0 10px 28px rgba(17, 19, 21, 0.12), 0 1px 3px rgba(17, 19, 21, 0.06);
        display: flex;
        align-items: center;
        gap: 12px;
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
    }

    .vita-pwa-banner[hidden] {
        display: none !important;
    }

    .vita-pwa-icon {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        overflow: hidden;
        flex-shrink: 0;
        border: 1px solid rgba(17, 19, 21, 0.08);
    }

    .vita-pwa-icon img {
        width: 100%;
        height: 100%;
        display: block;
    }

    .vita-pwa-copy {
        flex: 1 1 auto;
        min-width: 0;
    }

    .vita-pwa-title {
        font-size: 0.84rem;
        font-weight: 700;
        line-height: 1.25;
        color: #111315;
        margin: 0;
    }

    .vita-pwa-desc {
        font-size: 0.75rem;
        line-height: 1.35;
        color: #57534E;
        margin: 2px 0 0;
    }

    .vita-pwa-actions {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }

    .vita-pwa-install-btn {
        appearance: none;
        border: 1px solid #111315;
        background: #111315;
        color: #FFFFFF;
        font-family: inherit;
        font-size: 0.76rem;
        font-weight: 600;
        padding: 7px 13px;
        border-radius: 9px;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
        white-space: nowrap;
    }

    .vita-pwa-install-btn:hover {
        background: #E42313;
        border-color: #E42313;
    }

    .vita-pwa-close-btn {
        appearance: none;
        width: 28px;
        height: 28px;
        border-radius: 8px;
        border: 1px solid transparent;
        background: transparent;
        color: #78716C;
        font-size: 1.05rem;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .vita-pwa-close-btn:hover {
        background: rgba(17, 19, 21, 0.06);
        color: #111315;
    }

    .vita-pwa-share-icon {
        display: inline-block;
        vertical-align: -2px;
        color: #E42313;
    }
</style>

<div id="vita-pwa-install-banner" class="vita-pwa-banner" role="region" aria-label="Pasang Aplikasi VITA" hidden>
    <div class="vita-pwa-icon" aria-hidden="true">
        <img src="{{ asset('icons/icon-192x192.png') }}" alt="VITA" width="36" height="36">
    </div>
    <div class="vita-pwa-copy">
        <p class="vita-pwa-title">Pasang Aplikasi VITA</p>
        <p class="vita-pwa-desc" id="vita-pwa-install-desc">Akses lebih cepat langsung dari layar utama.</p>
    </div>
    <div class="vita-pwa-actions">
        <button type="button" id="vita-pwa-install-btn" class="vita-pwa-install-btn" hidden>Pasang</button>
        <button type="button" id="vita-pwa-dismiss-btn" class="vita-pwa-close-btn" aria-label="Tutup banner pemasangan">&times;</button>
    </div>
</div>

<script>
    (function () {
        const STORAGE_KEY = 'vita_pwa_install_dismissed';
        const banner = document.getElementById('vita-pwa-install-banner');
        const descEl = document.getElementById('vita-pwa-install-desc');
        const installBtn = document.getElementById('vita-pwa-install-btn');
        const dismissBtn = document.getElementById('vita-pwa-dismiss-btn');

        if (!banner || !descEl || !installBtn || !dismissBtn) {
            return;
        }

        const isStandalone =
            (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) ||
            window.navigator.standalone === true;

        let isDismissed = false;
        try {
            isDismissed = localStorage.getItem(STORAGE_KEY) === '1';
        } catch {
            isDismissed = false;
        }

        if (isStandalone || isDismissed) {
            return;
        }

        let deferredPrompt = null;

        function dismissBanner() {
            banner.hidden = true;
            try {
                localStorage.setItem(STORAGE_KEY, '1');
            } catch {
                // ignore storage restrictions
            }
        }

        dismissBtn.addEventListener('click', dismissBanner);

        // Android / Chrome / Edge install prompt
        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            deferredPrompt = event;
            descEl.textContent = 'Akses lebih cepat langsung dari layar utama.';
            installBtn.hidden = false;
            banner.hidden = false;
        });

        installBtn.addEventListener('click', async () => {
            if (!deferredPrompt) {
                return;
            }
            installBtn.disabled = true;
            try {
                deferredPrompt.prompt();
                const choice = await deferredPrompt.userChoice;
                if (choice && choice.outcome === 'accepted') {
                    banner.hidden = true;
                }
            } catch {
                // ignore prompt errors
            } finally {
                deferredPrompt = null;
                installBtn.disabled = false;
            }
        });

        window.addEventListener('appinstalled', () => {
            banner.hidden = true;
            deferredPrompt = null;
        });

        // iOS Safari detection (non-standalone)
        const ua = window.navigator.userAgent || '';
        const isIos =
            /iPad|iPhone|iPod/.test(ua) ||
            (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);
        const isSafari = /Safari/i.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS/i.test(ua);

        if (isIos && isSafari) {
            descEl.innerHTML =
                'Ketuk ikon <svg class="vita-pwa-share-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><polyline points="16 6 12 2 8 6"/><line x1="12" y1="2" x2="12" y2="15"/></svg> Share, lalu pilih <strong>\'Tambah ke Layar Utama\'</strong>.';
            installBtn.hidden = true;
            banner.hidden = false;
        }
    })();
</script>
