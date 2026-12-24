<section class="assistant-widget" aria-label="Asisten VITA">
    <div class="collapse assistant-panel assistant-shell" id="vitaAssistantPanel">
        <div class="assistant-heading px-3 py-3 d-flex align-items-center gap-2">
            <span class="assistant-brand-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 10v4"/><path d="M6 6v12"/><path d="M10 3v18"/><path d="M14 8v8"/><path d="M18 5v14"/><path d="M22 10v4"/>
                </svg>
            </span>
            <div class="assistant-heading-copy">
                <div class="assistant-title">VITA Assistant</div>
                <div class="assistant-status">
                    <span class="assistant-status-dot"></span>
                    <span class="assistant-status-text" id="vita-voice-status">Siap membantu, {{ auth()->user()->name }}</span>
                </div>
            </div>
            <div class="assistant-controls">
                <button class="assistant-control" type="button" id="vita-sound-toggle" aria-pressed="true" aria-label="Bisukan suara VITA">
                    <i class="bi bi-volume-up-fill"></i>
                </button>
                <button class="assistant-control assistant-collapse" type="button" data-bs-toggle="collapse" data-bs-target="#vitaAssistantPanel" aria-expanded="false" aria-controls="vitaAssistantPanel" aria-label="Minimalkan VITA">
                    <i class="bi bi-dash-lg"></i>
                </button>
            </div>
        </div>
        <div class="assistant-body">
            <style>
                .assistant-shell {
                    background: #FFFFFF;
                    border: 1px solid rgba(231, 229, 228, 0.95);
                    border-radius: 20px;
                    box-shadow: 0 4px 12px rgba(28, 25, 23, 0.06), 0 18px 42px rgba(28, 25, 23, 0.12);
                }
                .assistant-heading {
                    min-height: 74px;
                    background: #FAF9F6;
                    color: #1C1917;
                    border-top: 0;
                    border-bottom: 1px solid #E7E5E4;
                }
                .assistant-brand-icon {
                    width: 2.5rem;
                    height: 2.5rem;
                    border-radius: 10px;
                    background: #E42313;
                    color: #FFFFFF;
                    box-shadow: 0 2px 6px rgba(228, 35, 19, 0.22);
                }
                .assistant-title {
                    color: #1C1917;
                    font-weight: 700;
                    letter-spacing: -0.02em;
                }
                .assistant-status {
                    color: #78716C;
                }
                .assistant-control {
                    border: 1px solid #E7E5E4;
                    border-radius: 8px;
                    background: #FFFFFF;
                    color: #57534E;
                    transition: background-color 160ms cubic-bezier(0.22, 1, 0.36, 1), color 160ms cubic-bezier(0.22, 1, 0.36, 1), border-color 160ms cubic-bezier(0.22, 1, 0.36, 1);
                }
                .assistant-control:hover {
                    background: #F5F5F4;
                    border-color: #D6D3D1;
                    color: #1C1917;
                    transform: none;
                }
                .assistant-body {
                    background: #FFFFFF;
                    padding: 1rem 1.1rem 1.1rem;
                    gap: 0.75rem;
                }
                .assistant-voice-button {
                    min-height: 44px;
                    border-radius: 999px;
                    border: 1px solid #E42313;
                    background: #E42313;
                    color: #FFFFFF;
                    font-size: 0.875rem;
                    font-weight: 600;
                    letter-spacing: -0.01em;
                    box-shadow: 0 2px 6px rgba(228, 35, 19, 0.22), 0 6px 14px rgba(228, 35, 19, 0.14);
                    transition: background-color 160ms cubic-bezier(0.22, 1, 0.36, 1), border-color 160ms cubic-bezier(0.22, 1, 0.36, 1), transform 160ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 160ms cubic-bezier(0.22, 1, 0.36, 1);
                }
                .assistant-voice-button:hover {
                    background: #C81E10;
                    border-color: #C81E10;
                    color: #FFFFFF;
                    transform: translateY(-1px);
                    box-shadow: 0 3px 8px rgba(228, 35, 19, 0.26), 0 8px 18px rgba(228, 35, 19, 0.18);
                }
                .assistant-voice-button:active { transform: scale(0.99); }
                .assistant-launcher {
                    background: #E42313;
                    border: 1px solid rgba(255, 255, 255, 0.14);
                    box-shadow: 0 4px 12px rgba(28, 25, 23, 0.14), 0 10px 24px rgba(228, 35, 19, 0.28);
                    transition: transform 180ms cubic-bezier(0.22, 1, 0.36, 1), background-color 180ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 180ms cubic-bezier(0.22, 1, 0.36, 1);
                }
                .assistant-launcher:hover {
                    background: #C81E10;
                    transform: translateY(-2px);
                    box-shadow: 0 6px 16px rgba(28, 25, 23, 0.16), 0 14px 28px rgba(228, 35, 19, 0.34);
                }
                .assistant-secondary-link {
                    color: #57534E;
                    font-weight: 500;
                    transition: color 160ms cubic-bezier(0.22, 1, 0.36, 1);
                }
                .assistant-secondary-link:hover { color: #1C1917; }
                .assistant-vibot-link {
                    color: #1C1917;
                    font-weight: 600;
                    text-decoration: underline;
                    text-decoration-color: #D6D3D1;
                    text-underline-offset: 3px;
                    transition: color 160ms cubic-bezier(0.22, 1, 0.36, 1), text-decoration-color 160ms cubic-bezier(0.22, 1, 0.36, 1);
                }
                .assistant-vibot-link:hover {
                    color: #E42313;
                    text-decoration-color: #E42313;
                }

                .vita-core-stage {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    gap: .35rem;
                    padding: 24px 14px 20px;
                    min-height: 204px;
                    border-radius: 14px;
                    background: #FAF9F6;
                    border: 1px solid #F0EEEA;
                    transition: padding .25s ease;
                }
                .vita-core-stage.is-compact { padding: .35rem .5rem; min-height: auto; }
                .vita-core-orb {
                    position: relative;
                    width: 104px;
                    height: 104px;
                    display: grid;
                    place-items: center;
                    transition: width .25s ease, height .25s ease;
                }
                .vita-core-stage.is-compact .vita-core-orb { width: 54px; height: 54px; }
                .vita-core-svg { position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; }
                .vita-ring-1 { transform-origin: 50px 50px; animation: vita-spin 16s linear infinite; }
                .vita-ring-2 { transform-origin: 50px 50px; animation: vita-spin-rev 12s linear infinite; }
                .vita-ring-3 { transform-origin: 50px 50px; animation: vita-spin 24s linear infinite; }
                .vita-core-glow {
                    width: 46px;
                    height: 46px;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    gap: 3px;
                    background: #E42313;
                    box-shadow: 0 4px 14px rgba(228, 35, 19, 0.24);
                    animation: vita-breathe 3.6s ease-in-out infinite;
                    transition: width .25s ease, height .25s ease, background-color .25s ease, box-shadow .25s ease;
                }
                .vita-core-stage.is-compact .vita-core-glow { width: 30px; height: 30px; gap: 2px; }
                .vita-wave-bar {
                    width: 2.5px;
                    height: 7px;
                    border-radius: 999px;
                    background: rgba(255, 255, 255, .94);
                    transition: height .18s ease;
                }
                .vita-core-stage.is-compact .vita-wave-bar { width: 2px; height: 5px; }
                .vita-core-radar {
                    position: absolute;
                    inset: 6px;
                    border-radius: 50%;
                    border: 1px solid rgba(228, 35, 19, .35);
                    opacity: 0;
                    pointer-events: none;
                }
                .vita-core-caption {
                    margin-top: 14px;
                    font-size: 0.92rem;
                    font-weight: 700;
                    letter-spacing: -0.015em;
                    text-transform: none;
                    color: #1C1917;
                }
                .vita-core-subcaption {
                    margin-top: 2px;
                    font-size: 0.78rem;
                    color: #78716C;
                    text-align: center;
                    max-width: 240px;
                }

                /* Listening */
                .vita-core-stage[data-vita-state="listening"] .vita-core-radar { animation: vita-radar 1.5s ease-out infinite; }
                .vita-core-stage[data-vita-state="listening"] .vita-core-glow {
                    box-shadow: 0 0 0 6px rgba(228, 35, 19, .12), 0 6px 20px rgba(228, 35, 19, .32);
                    animation: vita-pulse-fast 1.4s ease-in-out infinite;
                }
                .vita-core-stage[data-vita-state="listening"] .vita-wave-bar { animation: vita-wave 1.1s ease-in-out infinite; }
                .vita-core-stage[data-vita-state="listening"] .vita-wave-bar:nth-child(2) { animation-delay: .15s; }
                .vita-core-stage[data-vita-state="listening"] .vita-wave-bar:nth-child(3) { animation-delay: .3s; }
                .vita-core-stage[data-vita-state="listening"] .vita-wave-bar:nth-child(4) { animation-delay: .18s; }
                .vita-core-stage[data-vita-state="listening"] .vita-wave-bar:nth-child(5) { animation-delay: .05s; }
                .vita-core-stage[data-vita-state="listening"] .vita-core-caption { color: #E42313; }

                /* Thinking */
                .vita-core-stage[data-vita-state="thinking"] .vita-ring-1 { animation-duration: 2.6s; }
                .vita-core-stage[data-vita-state="thinking"] .vita-ring-2 { animation-duration: 2s; }
                .vita-core-stage[data-vita-state="thinking"] .vita-ring-3 { animation-duration: 3.4s; }
                .vita-core-stage[data-vita-state="thinking"] .vita-core-glow {
                    background: #111315;
                    box-shadow: 0 0 0 6px rgba(17, 19, 21, .08), 0 6px 18px rgba(17, 19, 21, .24);
                    animation: vita-pulse-fast .95s ease-in-out infinite;
                }
                .vita-core-stage[data-vita-state="thinking"] .vita-core-caption { color: #1C1917; }

                /* Speaking */
                .vita-core-stage[data-vita-state="speaking"] .vita-core-glow {
                    box-shadow: 0 0 0 8px rgba(228, 35, 19, .14), 0 6px 22px rgba(228, 35, 19, .36);
                    animation: vita-speak-pulse .65s ease-in-out infinite;
                }
                .vita-core-stage[data-vita-state="speaking"] .vita-wave-bar { animation: vita-wave .55s ease-in-out infinite; }
                .vita-core-stage[data-vita-state="speaking"] .vita-wave-bar:nth-child(2) { animation-delay: .12s; }
                .vita-core-stage[data-vita-state="speaking"] .vita-wave-bar:nth-child(3) { animation-delay: .24s; }
                .vita-core-stage[data-vita-state="speaking"] .vita-wave-bar:nth-child(4) { animation-delay: .1s; }
                .vita-core-stage[data-vita-state="speaking"] .vita-wave-bar:nth-child(5) { animation-delay: .2s; }
                .vita-core-stage[data-vita-state="speaking"] .vita-core-caption { color: #E42313; }

                @keyframes vita-spin { to { transform: rotate(360deg); } }
                @keyframes vita-spin-rev { to { transform: rotate(-360deg); } }
                @keyframes vita-breathe { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.04); } }
                @keyframes vita-pulse-fast { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.07); } }
                @keyframes vita-speak-pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.09); } }
                @keyframes vita-radar {
                    0% { transform: scale(.86); opacity: .7; }
                    100% { transform: scale(1.38); opacity: 0; }
                }
                @keyframes vita-wave {
                    0%, 100% { height: 5px; }
                    50% { height: 17px; }
                }
                @media (prefers-reduced-motion: reduce) {
                    .vita-ring-1, .vita-ring-2, .vita-ring-3, .vita-core-glow, .vita-core-radar, .vita-wave-bar { animation: none !important; }
                }
                .vita-voice-dropzone {
                    position: relative;
                    border: 1.5px dashed #E42313;
                    border-radius: 12px;
                    background: #FAF9F6;
                    padding: 16px 14px;
                    text-align: center;
                    transition: background-color .16s ease, transform .16s ease;
                }
                .vita-voice-dropzone.is-dragover {
                    background: #FEF2F2;
                    transform: scale(1.01);
                }
                .vita-voice-dropzone[hidden] { display: none !important; }
                .vita-voice-dropzone-close {
                    position: absolute;
                    top: 8px;
                    right: 8px;
                    width: 24px;
                    height: 24px;
                    border: 0;
                    border-radius: 50%;
                    background: #E7E5E4;
                    color: #57534E;
                    display: grid;
                    place-items: center;
                    font-size: 0.9rem;
                    line-height: 1;
                }
                .vita-voice-dropzone-close:hover { background: #111315; color: #fff; }
            </style>
            <div class="vita-core-stage" id="vitaCore" data-vita-state="idle">
                <div class="vita-core-orb">
                    <span class="vita-core-radar"></span>
                    <svg class="vita-core-svg" viewBox="0 0 100 100">
                        <circle class="vita-ring-3" cx="50" cy="50" r="46" fill="none" stroke="rgba(28,25,23,0.1)" stroke-width="1" stroke-dasharray="16 10 4 10" />
                        <circle class="vita-ring-1" cx="50" cy="50" r="39" fill="none" stroke="rgba(228,35,19,0.24)" stroke-width="1.15" stroke-dasharray="32 14 8 14" />
                        <circle class="vita-ring-2" cx="50" cy="50" r="32" fill="none" stroke="rgba(228,35,19,0.42)" stroke-width="1" stroke-dasharray="20 12" />
                    </svg>
                    <div class="vita-core-glow">
                        <span class="vita-wave-bar"></span>
                        <span class="vita-wave-bar"></span>
                        <span class="vita-wave-bar"></span>
                        <span class="vita-wave-bar"></span>
                        <span class="vita-wave-bar"></span>
                    </div>
                </div>
                <div class="vita-core-caption" id="vita-core-caption">VITA siap ngobrol</div>
                <div class="vita-core-subcaption" id="vita-core-subcaption">Tekan tombol di bawah untuk mulai bicara.</div>
            </div>
            <div class="vita-voice-dropzone" id="vitaVoiceDropzone" hidden>
                <button type="button" class="vita-voice-dropzone-close" id="vitaVoiceDropzoneClose" aria-label="Tutup kotak unggah">&times;</button>
                <input type="file" id="vitaVoiceFileInput" class="d-none" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,.csv,.ics,image/jpeg,image/png,image/webp,application/pdf,text/plain,text/csv,text/calendar">
                <div id="vitaVoiceDropzoneIdle">
                    <i class="bi bi-cloud-arrow-up fs-3 text-danger d-block mb-1" aria-hidden="true"></i>
                    <div class="fw-bold small text-dark">Lepaskan file atau foto di sini</div>
                    <div class="text-secondary mb-2" style="font-size: 0.72rem;" id="vitaVoiceDropzoneHint">JPG, PNG, WEBP, PDF, TXT, CSV, ICS · Maks. 5 MB</div>
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" id="vitaVoiceBrowseBtn">
                        <i class="bi bi-folder2-open me-1"></i>Pilih File
                    </button>
                </div>
                <div id="vitaVoiceDropzoneLoading" hidden>
                    <div class="spinner-border spinner-border-sm text-danger mb-2" role="status" aria-hidden="true"></div>
                    <div class="fw-semibold small text-danger">VITA sedang menganalisis file...</div>
                </div>
            </div>
            @php
                $assistantProfile = auth()->user()?->healthProfile;
                $assistantSleepStart = substr((string) ($assistantProfile?->sleep_start ?: '22:00'), 0, 5);
                $assistantWakeTime = substr((string) ($assistantProfile?->wake_time ?: '05:00'), 0, 5);
            @endphp
            <div id="vita-agent-response" class="visually-hidden" role="status" aria-live="polite">
                Hai, {{ auth()->user()->name }}! Silakan tanyakan sesuatu kepada VITA.
            </div>
            
            <div class="d-grid">
                <button class="btn btn-primary assistant-voice-button" type="button" id="vita-voice-toggle" aria-pressed="false">
                    <i class="bi bi-mic-fill me-2"></i>Aktifkan VITA (Voice)
                </button>
            </div>
            <div class="text-center small" style="color: #78716C;">
                Ingin mengetik? <a class="vita-nav-link assistant-vibot-link" href="{{ route('vibot.index') }}">Gunakan ViBOT</a>.
            </div>
            <a class="vita-nav-link assistant-secondary-link small text-center text-decoration-none" href="{{ route('approvals.index') }}">
                <i class="bi bi-shield-check me-1" aria-hidden="true"></i>Pusat Persetujuan
            </a>
        </div>
    </div>
    <button class="assistant-launcher" type="button" data-bs-toggle="collapse" data-bs-target="#vitaAssistantPanel" aria-expanded="false" aria-controls="vitaAssistantPanel" aria-label="Buka atau tutup VITA Assistant">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" x2="12" y1="19" y2="22"/>
        </svg>
    </button>
</section>

@push('scripts')
    <script>
        (() => {
            const interactUrl = @json(route('agent.interact'));
            const voiceButton = document.getElementById('vita-voice-toggle');
            const soundButton = document.getElementById('vita-sound-toggle');
            const voiceStatus = document.getElementById('vita-voice-status');
            const answer = document.getElementById('vita-agent-response');
            const vitaCore = document.getElementById('vitaCore');
            const vitaCoreCaption = document.getElementById('vita-core-caption');
            const vitaCoreSubcaption = document.getElementById('vita-core-subcaption');
            const token = document.querySelector('meta[name="csrf-token"]').content;
            const userName = @json(auth()->user()->name);
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            let recognition = null;
            let voiceEnabled = false;
            let isListening = false;
            let isStartingRecognition = false;
            let isSpeaking = false;
            let isProcessing = false;
            let soundEnabled = true;
            let waitingForCommand = false;
            let activeChatController = null;
            let chatRequestSequence = 0;
            let speechSequence = 0;
            let currentSpeechText = '';
            let interruptedSpeechText = '';
            let recognitionStartTimer = null;
            const shieldModal = document.getElementById('burnoutShieldModal');
            const shieldVoiceStatus = document.getElementById('burnoutShieldVoiceStatus');
            let shieldVoiceActive = false;
            let shieldVoiceReady = false;
            let burnoutShieldCooldownUntil = 0;
            let externalSpeechActive = false;
            let isPersonalizing = false;
            let revealFallbackTimer = null;
            let realtimePeerConnection = null;
            let realtimeDataChannel = null;
            let realtimeMicStream = null;
            let realtimeAudioElement = null;
            let realtimeLiveTranscript = '';
            let realtimeUserStatements = [];
            const realtimeEnabled = @json((bool) config('services.openai.realtime_enabled', false));
            const realtimeSessionUrl = @json(route('vita.realtime.session'));
            const realtimeToolUrl = @json(route('vita.realtime.tool'));
            const historyStorageKey = 'vita_widget_history_{{ auth()->id() }}';
            const loadWidgetHistory = () => {
                if (Array.isArray(window.vitaWidgetHistory)) return window.vitaWidgetHistory;
                try {
                    const stored = JSON.parse(sessionStorage.getItem(historyStorageKey) || '[]');
                    window.vitaWidgetHistory = Array.isArray(stored) ? stored.slice(-10) : [];
                } catch {
                    window.vitaWidgetHistory = [];
                }
                return window.vitaWidgetHistory;
            };
            const saveWidgetHistory = (history) => {
                window.vitaWidgetHistory = history.slice(-10);
                try {
                    sessionStorage.setItem(historyStorageKey, JSON.stringify(window.vitaWidgetHistory));
                } catch {
                    // Ignore storage quota errors
                }
            };
            let widgetHistory = loadWidgetHistory();
            function setVoiceStatus(message) {
                voiceStatus.textContent = message;
            }

            function syncVitaCoreState(overrideState = null) {
                const state = overrideState
                    || (isSpeaking ? 'speaking' : ((isProcessing || isPersonalizing) ? 'thinking' : (isListening ? 'listening' : 'idle')));
                if (vitaCore) {
                    vitaCore.dataset.vitaState = state;
                }
                const captions = {
                    idle: 'VITA siap ngobrol',
                    listening: 'Mendengarkan kamu...',
                    thinking: 'Sebentar ya...',
                    speaking: 'VITA sedang berbicara...',
                };
                const subcaptions = {
                    idle: 'Tekan tombol di bawah untuk mulai bicara.',
                    listening: 'Silakan bicara, aku menyimak.',
                    thinking: 'Sedang mengecek jadwal & datamu.',
                    speaking: 'Kamu bisa langsung menyela kapan saja.',
                };
                if (vitaCoreCaption) {
                    vitaCoreCaption.textContent = captions[state] || captions.idle;
                }
                if (vitaCoreSubcaption) {
                    vitaCoreSubcaption.textContent = subcaptions[state] || subcaptions.idle;
                }
                const statusLabels = {
                    idle: `Siap ngobrol, ${userName}`,
                    listening: 'Mendengarkan...',
                    thinking: 'Sebentar ya...',
                    speaking: 'VITA sedang berbicara...',
                };
                setVoiceStatus(statusLabels[state] || statusLabels.idle);
            }

            function setCompactCore() {}

            function setVoiceEnabled(enabled) {
                voiceEnabled = enabled;
                voiceButton.innerHTML = enabled
                    ? '<i class="bi bi-mic-mute-fill me-2"></i>Matikan VITA Voice'
                    : '<i class="bi bi-mic-fill me-2"></i>Aktifkan VITA (Voice)';
                voiceButton.setAttribute('aria-pressed', String(enabled));
            }

            function cancelVitaSpeech() {
                speechSequence++;
                window.stopVitaVoice();
                isSpeaking = false;
                currentSpeechText = '';
                syncVitaCoreState();
            }

            function interruptVitaForNewInput() {
                cancelVitaSpeech();
                if (activeChatController) {
                    activeChatController.abort();
                    activeChatController = null;
                }
                setVoiceStatus('Mendengarkan / Memproses perintah baru...');
                answer.textContent = 'VITA menerima perintah baru...';
            }

            function speak(message, onComplete = null, base64Audio = null) {
                cancelVitaSpeech();
                const sequence = speechSequence;

                if (!soundEnabled) {
                    isSpeaking = false;
                    syncVitaCoreState();
                    if (onComplete) onComplete();
                    return;
                }

                isSpeaking = true;
                currentSpeechText = message;
                if (recognition && (isListening || isStartingRecognition)) {
                    try { recognition.abort(); } catch {}
                }
                syncVitaCoreState('speaking');
                window.playVitaAudioBase64(base64Audio, message, () => {
                    if (sequence !== speechSequence) return;
                    isSpeaking = false;
                    currentSpeechText = '';
                    syncVitaCoreState();
                    if (onComplete) onComplete();
                    resumeVoiceListening();
                });
            }

            function cleanVitaResponse(text) {
                return String(text)
                    .replace(/```(?:[\w+-]+)?\s*([\s\S]*?)```/g, '$1')
                    .replace(/^\s{0,3}#{1,6}\s*/gm, '')
                    .replace(/\*\*(.*?)\*\*/gs, '$1')
                    .replace(/__(.*?)__/gs, '$1')
                    .replace(/(^|[^*])\*([^*\n]+)\*(?!\*)/g, '$1$2')
                    .replace(/`([^`\n]+)`/g, '$1')
                    .replace(/^\s*[-+*]\s+/gm, '• ')
                    .replace(/^\s*>\s?/gm, '')
                    .replace(/\n{3,}/g, '\n\n')
                    .trim();
            }

            function speakVitaResponse(text, base64Audio = null) {
                if (shieldVoiceActive) return;
                const cleanText = cleanVitaResponse(text)
                    .replace(/[*#_`~]/g, ' ')
                    .replace(/[\p{Extended_Pictographic}\p{Emoji_Modifier}\p{Regional_Indicator}\uFE0E\uFE0F\u200D]/gu, '')
                    .replace(/\s+/g, ' ')
                    .trim();

                if (cleanText) speak(cleanText, null, base64Audio);
            }

            function resumeVoiceListening() {
                if ((!shieldVoiceActive && (externalSpeechActive || isProcessing || isSpeaking)) || !(shieldVoiceActive ? shieldVoiceReady : voiceEnabled) || isListening || isStartingRecognition || !recognition || recognitionStartTimer !== null) return;
                recognitionStartTimer = window.setTimeout(startRecognition, 250);
            }

            function startRecognition() {
                if (recognitionStartTimer !== null) {
                    window.clearTimeout(recognitionStartTimer);
                    recognitionStartTimer = null;
                }
                if ((!shieldVoiceActive && (externalSpeechActive || isProcessing || isSpeaking)) || !(shieldVoiceActive ? shieldVoiceReady : voiceEnabled) || isListening || isStartingRecognition || !recognition) return;
                try {
                    isStartingRecognition = true;
                    recognition.start();
                } catch (error) {
                    isStartingRecognition = false;
                    if (shieldVoiceActive) {
                        shieldVoiceStatus.textContent = 'Mikrofon belum siap. Gunakan tombol pada jendela ini.';
                        shieldVoiceReady = false;
                        return;
                    }
                    setVoiceEnabled(false);
                    setVoiceStatus('Mikrofon belum siap. Coba aktifkan kembali.');
                    answer.textContent = 'VITA belum dapat menerima suara. Periksa izin mikrofon browser, lalu coba lagi.';
                }
            }

            async function sendPrompt(prompt, source = 'chat') {
                const trimmedPrompt = prompt.trim();
                if (!trimmedPrompt || isPersonalizing || isProcessing || isSpeaking) {
                    if (isPersonalizing) answer.textContent = 'Tunggu personalisasi VITA selesai.';
                    return;
                }

                if (recognition && (isListening || isStartingRecognition)) {
                    try { recognition.abort(); } catch {}
                }
                interruptVitaForNewInput();
                const controller = new AbortController();
                const requestSequence = ++chatRequestSequence;
                activeChatController = controller;
                isProcessing = true;
                syncVitaCoreState('thinking');
                let redirectingToVerification = false;

                try {
                    const response = await fetch(interactUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        signal: controller.signal,
                        body: JSON.stringify({
                            prompt: trimmedPrompt,
                            trigger_source: source,
                            synthesize_audio: soundEnabled,
                            history: widgetHistory.slice(-6),
                        }),
                    });
                    const result = await response.json();
                    if (redirectToEmailVerification(response, result)) {
                        redirectingToVerification = true;
                        return;
                    }
                    if (!response.ok) throw new Error(result.message || 'VITA belum dapat memproses permintaan.');

                    const reply = result.reply ?? result.response;
                    if (typeof reply !== 'string' || !reply.trim()) {
                        throw new Error('VITA tidak mengirim jawaban yang bisa ditampilkan.');
                    }
                    const cleanReply = cleanVitaResponse(reply);
                    if (!cleanReply) {
                        throw new Error('VITA tidak mengirim jawaban yang bisa ditampilkan.');
                    }
                    answer.textContent = cleanReply;
                    setCompactCore(cleanReply.length > 90);
                    widgetHistory.push(
                        { role: 'user', content: trimmedPrompt },
                        { role: 'assistant', content: cleanReply },
                    );
                    widgetHistory = widgetHistory.slice(-6);
                    saveWidgetHistory(widgetHistory);
                    if (result.conversation_id && result.user_message && result.assistant_message) {
                        window.dispatchEvent(new CustomEvent('vita:message-sent', { detail: result }));
                    }
                    if (result.profile_updated) {
                        const profileForm = document.getElementById('vita-profile-form');
                        if (profileForm) {
                            profileForm.querySelectorAll('input, select').forEach((field) => {
                                if (field.type === 'checkbox' || field.type === 'radio') {
                                    field.checked = field.defaultChecked;
                                } else {
                                    field.value = field.defaultValue;
                                }
                            });
                        }
                    }
                    if (result.burnout_shield_prompt) {
                        window.showVitaBurnoutShield?.(result.burnout_shield_prompt);
                    }
                    if (result.file_upload_prompt?.open_file_dropzone) {
                        openVitaVoiceDropzone(result.file_upload_prompt);
                    }
                    speakVitaResponse(cleanReply, result.audio_base64);
                } catch (error) {
                    if (error.name !== 'AbortError' && requestSequence === chatRequestSequence) {
                        answer.textContent = error.message;
                    }
                } finally {
                    if (requestSequence === chatRequestSequence) {
                        if (!redirectingToVerification && !controller.signal.aborted) {
                            refreshDynamicContainers().catch((error) => {
                                console.error('Pembaruan tampilan VITA gagal.', error);
                                showVitaNotification('Tampilan belum diperbarui. Periksa koneksi atau muat ulang halaman.', true);
                            });
                        }
                        activeChatController = null;
                        isProcessing = false;
                        syncVitaCoreState();
                        resumeVoiceListening();
                    }
                }
            }

            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-vita-prompt]');
                if (button) {
                    window.unlockVitaAudio?.();
                    const panel = document.getElementById('vitaAssistantPanel');
                    if (!panel.classList.contains('show')) {
                        bootstrap.Collapse.getOrCreateInstance(panel, { toggle: false }).show();
                    }
                    const promptText = button.dataset.vitaPrompt || '';
                    if (promptText.trim() && !isProcessing && !isSpeaking) {
                        syncVitaCoreState('thinking');
                        sendPrompt(promptText, 'chat');
                    }
                }
            });

            document.addEventListener('submit', async (event) => {
                const personalizeForm = event.target.closest('#vita-personalize-form');
                if (!personalizeForm) return;
                event.preventDefault();
                const status = document.getElementById('vita-personalize-status');
                if (isProcessing) {
                    status.textContent = 'Tunggu sampai permintaan VITA sebelumnya selesai.';
                    return;
                }

                isPersonalizing = true;
                isProcessing = true;
                syncVitaCoreState('thinking');
                if (recognition && isListening) recognition.abort();
                const button = personalizeForm.querySelector('button[type="submit"]');
                const buttonLabel = button.innerHTML;
                button.disabled = true;
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>VITA sedang memproses...';
                const message = `Halo ${userName}, VITA mulai melakukan personalisasi sesuai data Anda. Saya akan menganalisis kesehatan, menyiapkan menu, dan menyusun draf jadwal untuk Anda tinjau.`;
                status.textContent = message;
                speakVitaResponse(message);

                try {
                    const response = await fetch(personalizeForm.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                        body: new FormData(personalizeForm),
                    });
                    const result = await response.json();
                    if (redirectToEmailVerification(response, result)) return;
                    if (!response.ok || !result.redirect) {
                        throw new Error(result.message || 'Personalisasi belum berhasil dijalankan.');
                    }

                    if (new URL(result.redirect, window.location.href).pathname !== window.location.pathname) {
                        window.location.assign(result.redirect);
                        return;
                    }
                    await refreshDynamicContainers();
                    isProcessing = false;
                    isPersonalizing = false;
                    syncVitaCoreState();
                    resumeVoiceListening();
                } catch (error) {
                    status.textContent = error instanceof TypeError || error instanceof SyntaxError
                        ? 'Personalisasi belum dapat dipastikan. Periksa koneksi dan muat ulang halaman sebelum mencoba lagi.'
                        : error.message;
                    button.disabled = false;
                    button.innerHTML = buttonLabel;
                    isProcessing = false;
                    isPersonalizing = false;
                    syncVitaCoreState();
                    resumeVoiceListening();
                }
            });

            function handleTranscript(transcript) {
                const wakePhrase = /\b(?:hey|halo)\s+vita\b[,!?.]*/i;

                if (waitingForCommand) {
                    waitingForCommand = false;
                    sendPrompt(transcript, 'voice');
                    return;
                }

                const match = transcript.match(wakePhrase);
                if (!match) {
                    sendPrompt(transcript, 'voice');
                    return;
                }

                const command = transcript.replace(wakePhrase, '').trim();
                if (command) {
                    sendPrompt(command, 'voice');
                    return;
                }

                if (!['hey vita', 'halo vita'].includes(transcript.trim().toLowerCase())) {
                    sendPrompt(transcript, 'voice');
                    return;
                }

                const firstName = userName.trim().split(/\s+/)[0] || userName;
                const nowWib = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Jakarta' }));
                const nowMinutes = nowWib.getHours() * 60 + nowWib.getMinutes();
                const sleepStartStr = @json($assistantSleepStart ?? '22:00');
                const wakeTimeStr = @json($assistantWakeTime ?? '05:00');
                const [sleepH, sleepM] = sleepStartStr.split(':').map(Number);
                const [wakeH, wakeM] = wakeTimeStr.split(':').map(Number);
                const sleepMins = (sleepH || 22) * 60 + (sleepM || 0);
                const wakeMins = (wakeH || 5) * 60 + (wakeM || 0);
                const isPastBedtime = sleepMins > wakeMins
                    ? (nowMinutes >= sleepMins || nowMinutes < wakeMins)
                    : (nowMinutes >= sleepMins && nowMinutes < wakeMins);
                const nowWibText = `${String(nowWib.getHours()).padStart(2, '0')}:${String(nowWib.getMinutes()).padStart(2, '0')}`;
                const greeting = widgetHistory.length === 0 && isPastBedtime
                    ? `Loh belum tidur, ${firstName}? Udah jam ${nowWibText} WIB nih, btw ada yang bisa aku bantu?`
                    : `Halo ${firstName}, ada yang bisa VITA bantu hari ini?`;
                answer.textContent = greeting;
                if (recognition && isListening) recognition.abort();
                speak(greeting, () => {
                    waitingForCommand = true;
                    setVoiceStatus('Silakan ucapkan perintah Anda.');
                });
            }

            function normalizeSpeechText(text) {
                return text.toLowerCase()
                    .replace(/[^\p{L}\p{N}\s]/gu, ' ')
                    .replace(/\s+/g, ' ')
                    .trim();
            }

            function looksLikeVitaEcho(transcript) {
                const spokenText = isSpeaking ? currentSpeechText : interruptedSpeechText;
                if (!spokenText) return false;
                const transcriptWords = normalizeSpeechText(transcript).split(' ').filter(Boolean);
                const spokenWords = normalizeSpeechText(spokenText).split(' ').filter(Boolean);
                if (transcriptWords.length < 2) return false;
                const spokenSet = new Set(spokenWords);
                const matchingWords = transcriptWords.filter((word) => spokenSet.has(word)).length;

                return matchingWords / transcriptWords.length >= 0.6;
            }

            soundButton.addEventListener('click', () => {
                soundEnabled = !soundEnabled;
                soundButton.setAttribute('aria-pressed', String(soundEnabled));
                soundButton.setAttribute('aria-label', soundEnabled ? 'Bisukan suara VITA' : 'Aktifkan suara VITA');
                soundButton.innerHTML = soundEnabled
                    ? '<i class="bi bi-volume-up-fill"></i>'
                    : '<i class="bi bi-volume-mute-fill"></i>';

                if (realtimeAudioElement) {
                    realtimeAudioElement.muted = !soundEnabled;
                }
                if (!soundEnabled) {
                    cancelVitaSpeech();
                    resumeVoiceListening();
                }
            });

            function handleBurnoutShieldVoiceCommand(transcript) {
                if (!shieldVoiceActive || !shieldVoiceReady) return false;
                const command = normalizeSpeechText(transcript);
                if (!command) return false;
                const suppressRealtimeDuplicate = () => {
                    burnoutShieldCooldownUntil = Date.now() + 5000;
                    if (realtimeDataChannel?.readyState === 'open') {
                        try {
                            realtimeDataChannel.send(JSON.stringify({ type: 'input_audio_buffer.clear' }));
                            realtimeDataChannel.send(JSON.stringify({ type: 'response.cancel' }));
                        } catch {}
                    }
                };
                if (['tetap buat', 'tetep buat', 'tetap', 'tetep', 'lanjut', 'paksa', 'iya buat', 'buat aja'].some((phrase) => command.includes(phrase))) {
                    suppressRealtimeDuplicate();
                    const skipBreak = /(gausah|ga usah|gak usah|nggak usah|tidak usah|tanpa|jangan pakai|jangan pake|skip)\b.*\b(pemulihan|jeda|istirahat)\b|\b(tanpa|gausah|ga usah|gak usah|nggak usah|tidak usah)\s+(pemulihan|jeda)\b/i.test(command);
                    const forceBtn = document.getElementById('burnoutShieldForce');
                    if (forceBtn) {
                        forceBtn.dataset.skipBreak = skipBreak ? '1' : '0';
                        forceBtn.click();
                    }
                    return true;
                }
                if (['pindah', 'besok', 'jam kerja', 'aman'].some((phrase) => command.includes(phrase))) {
                    suppressRealtimeDuplicate();
                    document.getElementById('burnoutShieldSuggested')?.click();
                    return true;
                }
                if (['batal', 'tutup', 'tidak', 'enggak', 'gak jadi'].some((phrase) => command.includes(phrase))) {
                    suppressRealtimeDuplicate();
                    bootstrap.Modal.getOrCreateInstance(shieldModal).hide();
                    return true;
                }
                shieldVoiceStatus.textContent = 'Ucapkan tetap buat, pindah, atau batalkan.';
                return false;
            }

            function createRecognition() {
                recognition = new SpeechRecognition();
                recognition.lang = 'id-ID';
                recognition.continuous = false;
                recognition.interimResults = true;
                let speechSilenceTimer = null;
                let latestInterimTranscript = '';
                let handledCurrentUtterance = false;

                const clearSilenceTimer = () => {
                    if (speechSilenceTimer !== null) {
                        window.clearTimeout(speechSilenceTimer);
                        speechSilenceTimer = null;
                    }
                };

                const submitVoiceTranscript = (transcript, confidence = 1) => {
                    if (!shieldVoiceActive && (isProcessing || isSpeaking)) return;
                    if (!transcript || handledCurrentUtterance) return;
                    handledCurrentUtterance = true;
                    clearSilenceTimer();
                    latestInterimTranscript = '';
                    if (shieldVoiceActive) {
                        if (!shieldVoiceReady) return;
                        const command = normalizeSpeechText(transcript);
                        if (['tetap buat', 'lanjut', 'paksa'].some((phrase) => command.includes(phrase))) {
                            document.getElementById('burnoutShieldForce').click();
                        } else if (['pindah', 'besok', 'jam kerja'].some((phrase) => command.includes(phrase))) {
                            document.getElementById('burnoutShieldSuggested').click();
                        } else if (['batal', 'tutup'].some((phrase) => command.includes(phrase))) {
                            bootstrap.Modal.getOrCreateInstance(shieldModal).hide();
                        } else {
                            shieldVoiceStatus.textContent = 'Ucapkan tetap buat, pindah, atau batalkan.';
                        }
                        return;
                    }
                    const isInterruption = isSpeaking || Boolean(interruptedSpeechText) || activeChatController !== null;
                    if (isInterruption && (!Number.isFinite(confidence) || confidence < 0.45)) {
                        setVoiceStatus('Suara kurang jelas. Ucapkan perintah kembali...');
                        return;
                    }
                    if (looksLikeVitaEcho(transcript)) return;
                    interruptedSpeechText = '';
                    interruptVitaForNewInput();
                    try { recognition.stop(); } catch {}
                    handleTranscript(transcript);
                };

                recognition.onstart = () => {
                    isStartingRecognition = false;
                    isListening = true;
                    handledCurrentUtterance = false;
                    latestInterimTranscript = '';
                    clearSilenceTimer();
                    if (shieldVoiceActive) {
                        shieldVoiceStatus.textContent = 'Mendengarkan pilihanmu...';
                    } else {
                        syncVitaCoreState('listening');
                    }
                };
                recognition.onresult = (event) => {
                    if (!shieldVoiceActive && (isProcessing || isSpeaking)) return;
                    const results = Array.from(event.results);
                    const finalResults = results
                        .filter((result) => result.isFinal && result[0]);
                    const finalTranscript = finalResults
                        .map((result) => result[0].transcript.trim())
                        .filter(Boolean)
                        .join(' ');
                    const confidence = finalResults.length > 0
                        ? Math.min(...finalResults.map((result) => Number(result[0].confidence)))
                        : 0.9;
                    const interimTranscript = results
                        .map((result) => result[0]?.transcript?.trim() || '')
                        .filter(Boolean)
                        .join(' ');
                    const candidateTranscript = finalTranscript || interimTranscript;

                    if (!candidateTranscript) return;
                    if (shieldVoiceActive) {
                        handleBurnoutShieldVoiceCommand(candidateTranscript);
                        return;
                    }
                    if (handledCurrentUtterance) return;
                    latestInterimTranscript = candidateTranscript;
                    if (!shieldVoiceActive) {
                        setVoiceStatus(`Mendengar: "${candidateTranscript}"`);
                    }
                    clearSilenceTimer();
                    speechSilenceTimer = window.setTimeout(() => {
                        if (latestInterimTranscript && !handledCurrentUtterance) {
                            submitVoiceTranscript(latestInterimTranscript, confidence);
                        }
                    }, 1100);
                };
                recognition.onspeechstart = () => {
                    if (!shieldVoiceActive && (isProcessing || isSpeaking)) {
                        try { recognition.abort(); } catch {}
                    }
                };
                recognition.onerror = (event) => {
                    isStartingRecognition = false;
                    if (shieldVoiceActive) {
                        if (!['no-speech', 'aborted'].includes(event.error)) {
                            shieldVoiceReady = false;
                            shieldVoiceStatus.textContent = 'Mikrofon tidak tersedia. Gunakan tombol pada jendela ini.';
                        }
                        return;
                    }
                    if (event.error !== 'no-speech' && event.error !== 'aborted') {
                        setVoiceEnabled(false);
                        waitingForCommand = false;
                        setVoiceStatus('Mikrofon tidak tersedia. Input teks tetap bisa digunakan.');
                        answer.textContent = 'VITA tidak menerima suara. Periksa izin mikrofon browser, lalu coba lagi.';
                    }
                };
                recognition.onend = () => {
                    isStartingRecognition = false;
                    isListening = false;
                    interruptedSpeechText = '';
                    syncVitaCoreState();
                    resumeVoiceListening();
                };
            }

            shieldModal.addEventListener('show.bs.modal', () => {
                shieldVoiceActive = true;
                shieldVoiceReady = false;
                shieldVoiceStatus.textContent = '';
                waitingForCommand = false;
                if (recognitionStartTimer !== null) {
                    window.clearTimeout(recognitionStartTimer);
                    recognitionStartTimer = null;
                }
                if (recognition && (isListening || isStartingRecognition)) recognition.abort();
                cancelVitaSpeech();
                if (realtimeAudioElement) {
                    realtimeAudioElement.muted = true;
                }
                realtimeMicStream?.getAudioTracks().forEach((track) => { track.enabled = false; });
                if (realtimeDataChannel?.readyState === 'open') {
                    try { realtimeDataChannel.send(JSON.stringify({ type: 'response.cancel' })); } catch {}
                }
            });

            shieldModal.addEventListener('shown.bs.modal', () => {
                if (!SpeechRecognition && !realtimePeerConnection) {
                    shieldVoiceStatus.textContent = 'Browser tidak mendukung perintah suara. Gunakan tombol pada jendela ini.';
                }
                speak('Di luar jam kerja. Mau tetap buat, pindah jam aman, atau batal?', () => {
                    if (!shieldVoiceActive) return;
                    if (realtimePeerConnection && realtimeDataChannel?.readyState === 'open') {
                        shieldVoiceReady = true;
                        realtimeMicStream?.getAudioTracks().forEach((track) => { track.enabled = true; });
                        shieldVoiceStatus.textContent = 'Mendengarkan pilihanmu...';
                        return;
                    }
                    if (!SpeechRecognition) return;
                    if (!recognition) createRecognition();
                    shieldVoiceReady = true;
                    resumeVoiceListening();
                });
            });

            shieldModal.addEventListener('hide.bs.modal', () => {
                shieldVoiceReady = false;
                if (recognitionStartTimer !== null) {
                    window.clearTimeout(recognitionStartTimer);
                    recognitionStartTimer = null;
                }
                if (recognition && (isListening || isStartingRecognition)) recognition.abort();
                cancelVitaSpeech();
                if (realtimeAudioElement) {
                    realtimeAudioElement.muted = true;
                }
                realtimeMicStream?.getAudioTracks().forEach((track) => { track.enabled = false; });
                if (realtimeDataChannel?.readyState === 'open') {
                    try { realtimeDataChannel.send(JSON.stringify({ type: 'response.cancel' })); } catch {}
                }
            });

            shieldModal.addEventListener('hidden.bs.modal', () => {
                shieldVoiceActive = false;
                burnoutShieldCooldownUntil = Date.now() + 8000;
                shieldVoiceStatus.textContent = '';
                if (realtimeAudioElement) {
                    realtimeAudioElement.muted = !soundEnabled;
                }
                if (realtimePeerConnection) {
                    if (realtimeDataChannel?.readyState === 'open') {
                        realtimeDataChannel.send(JSON.stringify({ type: 'input_audio_buffer.clear' }));
                    }
                    realtimeMicStream?.getAudioTracks().forEach((track) => { track.enabled = true; });
                    isListening = true;
                    syncVitaCoreState('listening');
                } else {
                    resumeVoiceListening();
                }
            });

            window.addEventListener('vita:external-speech-start', () => {
                externalSpeechActive = true;
                if (recognitionStartTimer !== null) {
                    window.clearTimeout(recognitionStartTimer);
                    recognitionStartTimer = null;
                }
                if (recognition && (isListening || isStartingRecognition)) recognition.abort();
                cancelVitaSpeech();
                if (realtimeAudioElement) {
                    realtimeAudioElement.muted = true;
                }
                realtimeMicStream?.getAudioTracks().forEach((track) => { track.enabled = false; });
                if (realtimeDataChannel?.readyState === 'open') {
                    try { realtimeDataChannel.send(JSON.stringify({ type: 'response.cancel' })); } catch {}
                }
            });
            window.addEventListener('vita:external-speech-end', () => {
                externalSpeechActive = false;
                if (realtimeAudioElement) {
                    realtimeAudioElement.muted = !soundEnabled;
                }
                resumeVoiceListening();
            });

            window.addEventListener('vita:voice-stop', () => {
                isSpeaking = false;
                currentSpeechText = '';
                syncVitaCoreState();
            });

            function stopRealtimeVoice(keepStatus = false) {
                try {
                    realtimeDataChannel?.close();
                } catch {}
                realtimeDataChannel = null;

                try {
                    realtimePeerConnection?.close();
                } catch {}
                realtimePeerConnection = null;

                if (realtimeMicStream) {
                    realtimeMicStream.getTracks().forEach((track) => track.stop());
                    realtimeMicStream = null;
                }

                if (realtimeAudioElement) {
                    realtimeAudioElement.pause();
                    realtimeAudioElement.srcObject = null;
                    realtimeAudioElement.remove();
                    realtimeAudioElement = null;
                }

                isListening = false;
                isSpeaking = false;
                isProcessing = false;
                setVoiceEnabled(false);
                if (!keepStatus) {
                    syncVitaCoreState('idle');
                }
            }

            async function handleRealtimeToolCall(msg) {
                if (!msg?.name || !msg?.call_id) return;
                try {
                    const response = await fetch(realtimeToolUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: JSON.stringify({
                            name: msg.name,
                            arguments: msg.arguments || '{}',
                            user_statements: realtimeUserStatements.slice(-10),
                        }),
                    });
                    const payload = await response.json();
                    const toolOutput = payload?.result ?? payload ?? { error: 'Tool gagal dijalankan.' };

                    if (realtimeDataChannel?.readyState === 'open') {
                        realtimeDataChannel.send(JSON.stringify({
                            type: 'conversation.item.create',
                            item: {
                                type: 'function_call_output',
                                call_id: msg.call_id,
                                output: JSON.stringify(toolOutput),
                            },
                        }));
                        if (!payload?.burnout_shield_prompt) {
                            realtimeDataChannel.send(JSON.stringify({ type: 'response.create' }));
                        }
                    }

                    if (payload?.profile_updated) {
                        const profileForm = document.getElementById('vita-profile-form');
                        if (profileForm) {
                            profileForm.querySelectorAll('input, select').forEach((field) => {
                                if (field.type === 'checkbox' || field.type === 'radio') {
                                    field.checked = field.defaultChecked;
                                } else {
                                    field.value = field.defaultValue;
                                }
                            });
                        }
                    }
                    if (payload?.burnout_shield_prompt && !shieldVoiceActive && Date.now() >= burnoutShieldCooldownUntil) {
                        burnoutShieldCooldownUntil = Date.now() + 8000;
                        if (realtimeDataChannel?.readyState === 'open') {
                            realtimeDataChannel.send(JSON.stringify({ type: 'input_audio_buffer.clear' }));
                        }
                        window.showVitaBurnoutShield?.(payload.burnout_shield_prompt);
                    }
                    if (payload?.file_upload_prompt?.open_file_dropzone) {
                        openVitaVoiceDropzone(payload.file_upload_prompt);
                    }
                    if (payload?.fresh_instructions && realtimeDataChannel?.readyState === 'open') {
                        realtimeDataChannel.send(JSON.stringify({
                            type: 'session.update',
                            session: { type: 'realtime', instructions: payload.fresh_instructions },
                        }));
                    }
                    if (payload?.profile_updated || payload?.schedule_updated || payload?.refresh) {
                        refreshDynamicContainers().catch((error) => {
                            console.error('Pembaruan tampilan VITA Live gagal.', error);
                        });
                    }
                } catch (error) {
                    if (realtimeDataChannel?.readyState === 'open') {
                        realtimeDataChannel.send(JSON.stringify({
                            type: 'conversation.item.create',
                            item: {
                                type: 'function_call_output',
                                call_id: msg.call_id,
                                output: JSON.stringify({ error: 'Gagal mengeksekusi aksi di server.' }),
                            },
                        }));
                        realtimeDataChannel.send(JSON.stringify({ type: 'response.create' }));
                    }
                }
            }

            async function startRealtimeVoice() {
                if (!navigator.mediaDevices?.getUserMedia || typeof window.RTCPeerConnection !== 'function') {
                    answer.textContent = 'Browser ini belum mendukung VITA Live (WebRTC). Silakan gunakan input teks.';
                    return;
                }

                cancelVitaSpeech();
                isProcessing = true;
                syncVitaCoreState('thinking');
                setVoiceStatus('Menghubungkan VITA Live...');
                if (vitaCoreCaption) vitaCoreCaption.textContent = 'Menghubungkan VITA Live...';

                try {
                    const sessionResponse = await fetch(realtimeSessionUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                    });
                    const sessionData = await sessionResponse.json();
                    if (redirectToEmailVerification(sessionResponse, sessionData)) {
                        stopRealtimeVoice();
                        return;
                    }
                    const ephemeralKey = sessionData?.value || sessionData?.client_secret?.value;
                    if (!sessionResponse.ok || !ephemeralKey) {
                        console.error('VITA Realtime Session Error:', sessionResponse.status, sessionData);
                        const apiError = sessionData?.detail
                            ? `Akses API/model OpenAI gagal (${sessionData.status || sessionResponse.status}): ${sessionData.detail}`
                            : (sessionData?.message || `Sesi VITA Live gagal (${sessionResponse.status}).`);
                        throw new Error(apiError);
                    }
                    const realtimeModel = sessionData?.model || 'gpt-4o-realtime-preview';

                    if (realtimePeerConnection) {
                        return;
                    }
                    const micStream = await navigator.mediaDevices.getUserMedia({
                        audio: {
                            echoCancellation: true,
                            noiseSuppression: true,
                            autoGainControl: true,
                        },
                    });
                    realtimeMicStream = micStream;

                    const pc = new RTCPeerConnection();
                    realtimePeerConnection = pc;

                    const audioEl = document.createElement('audio');
                    audioEl.autoplay = true;
                    audioEl.playsInline = true;
                    audioEl.muted = !soundEnabled;
                    document.body.append(audioEl);
                    realtimeAudioElement = audioEl;

                    pc.ontrack = (event) => {
                        const remoteStream = event.streams?.[0] || (event.track ? new MediaStream([event.track]) : null);
                        if (remoteStream) {
                            audioEl.srcObject = remoteStream;
                            audioEl.muted = !soundEnabled;
                            audioEl.volume = 1;
                            audioEl.play().catch(() => {});
                        }
                    };
                    pc.onconnectionstatechange = () => {
                        if (['failed', 'disconnected', 'closed'].includes(pc.connectionState) && voiceEnabled) {
                            stopRealtimeVoice();
                            answer.textContent = 'Koneksi VITA Live terputus. Anda tetap bisa mengetik perintah.';
                        }
                    };

                    micStream.getTracks().forEach((track) => pc.addTrack(track, micStream));

                    const dc = pc.createDataChannel('oai-events');
                    realtimeDataChannel = dc;
                    const processedCallIds = new Set();
                    let micResumeTimer = null;
                    let responseHadAudio = false;
                    let pendingToolCount = 0;

                    const scheduleMicResume = () => {
                        if (micResumeTimer !== null) {
                            window.clearTimeout(micResumeTimer);
                        }
                        micResumeTimer = window.setTimeout(() => {
                            micResumeTimer = null;
                            if (!realtimePeerConnection || isSpeaking || pendingToolCount > 0) return;
                            if (shieldVoiceActive && !shieldVoiceReady) return;
                            if (dc.readyState === 'open') {
                                try { dc.send(JSON.stringify({ type: 'input_audio_buffer.clear' })); } catch {}
                            }
                            realtimeMicStream?.getAudioTracks().forEach((track) => { track.enabled = true; });
                            isListening = true;
                            syncVitaCoreState('listening');
                        }, 350);
                    };

                    dc.onopen = () => {
                        isProcessing = false;
                        isListening = true;
                        setVoiceEnabled(true);
                        syncVitaCoreState('listening');
                    };
                    dc.onmessage = (event) => {
                        let msg = null;
                        try {
                            msg = JSON.parse(event.data);
                        } catch {
                            return;
                        }
                        if (!msg?.type) return;

                        if (msg.type === 'input_audio_buffer.speech_started') {
                            isSpeaking = false;
                            isListening = true;
                            syncVitaCoreState('listening');
                        } else if (msg.type === 'conversation.item.input_audio_transcription.completed' && msg.transcript) {
                            if (shieldVoiceActive && shieldVoiceReady) {
                                handleBurnoutShieldVoiceCommand(String(msg.transcript));
                                if (realtimeDataChannel?.readyState === 'open') {
                                    try { realtimeDataChannel.send(JSON.stringify({ type: 'response.cancel' })); } catch {}
                                }
                                return;
                            }
                            realtimeUserStatements.push(String(msg.transcript));
                            realtimeUserStatements = realtimeUserStatements.slice(-10);
                            if (voiceDropzone?.hidden && /(file|pdf|foto|photo|poto|gambar|screenshot|dokumen|berkas|lampiran|\b(upload|unggah)\b)/i.test(String(msg.transcript))) {
                                openVitaVoiceDropzone({ purpose: String(msg.transcript) });
                            }
                        } else if (msg.type === 'response.created') {
                            if (micResumeTimer !== null) {
                                window.clearTimeout(micResumeTimer);
                                micResumeTimer = null;
                            }
                            realtimeLiveTranscript = '';
                            responseHadAudio = false;
                            isSpeaking = false;
                            isListening = false;
                            realtimeMicStream?.getAudioTracks().forEach((track) => { track.enabled = false; });
                            syncVitaCoreState('thinking');
                        } else if ((msg.type === 'response.audio_transcript.delta' || msg.type === 'response.output_audio_transcript.delta') && msg.delta) {
                            realtimeLiveTranscript += msg.delta;
                            answer.textContent = realtimeLiveTranscript;
                            setCompactCore(realtimeLiveTranscript.length > 90);
                        } else if (msg.type === 'response.audio_transcript.done' || msg.type === 'response.output_audio_transcript.done') {
                            const finalText = (msg.transcript || realtimeLiveTranscript || '').trim();
                            if (finalText) {
                                answer.textContent = finalText;
                                setCompactCore(finalText.length > 90);
                                if (voiceDropzone?.hidden && /(kotak\s+unggah|dropzone|unggah\s+(file|foto|gambar|pdf|dokumen)|letakkan\s+(file|foto|gambar|pdf|dokumen)|masukkan\s+(file|foto|gambar|pdf|dokumen))/i.test(finalText)) {
                                    openVitaVoiceDropzone();
                                }
                            }
                        } else if (msg.type === 'output_audio_buffer.started' || msg.type === 'response.audio.started' || msg.type === 'response.output_audio.delta') {
                            responseHadAudio = true;
                            if (realtimeAudioElement && !shieldVoiceActive && !externalSpeechActive) {
                                realtimeAudioElement.muted = !soundEnabled;
                                if (realtimeAudioElement.paused) {
                                    realtimeAudioElement.play().catch(() => {});
                                }
                            }
                            if (micResumeTimer !== null) {
                                window.clearTimeout(micResumeTimer);
                                micResumeTimer = null;
                            }
                            if (!isSpeaking) {
                                isSpeaking = true;
                                isListening = false;
                                realtimeMicStream?.getAudioTracks().forEach((track) => { track.enabled = false; });
                                syncVitaCoreState('speaking');
                            }
                        } else if (msg.type === 'output_audio_buffer.stopped' || msg.type === 'output_audio_buffer.cleared') {
                            isSpeaking = false;
                            responseHadAudio = false;
                            scheduleMicResume();
                        } else if (msg.type === 'response.done') {
                            const voiceTokens = Number(msg.response?.usage?.total_tokens || 0);
                            if (voiceTokens > 0) {
                                fetch(@json(route('assistant.usage')), {
                                    method: 'POST',
                                    headers: {
                                        'Accept': 'application/json',
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': token,
                                    },
                                    body: JSON.stringify({ total_tokens: voiceTokens }),
                                }).then((res) => res.ok ? res.json() : null).then((payload) => {
                                    if (payload?.usage) {
                                        window.updateVitaQuotaCard?.(payload.usage);
                                    }
                                }).catch(() => {});
                            }
                            if (!responseHadAudio && !isSpeaking && pendingToolCount === 0) {
                                scheduleMicResume();
                            }
                        } else if (msg.type === 'response.function_call_arguments.done') {
                            if (!msg.call_id || processedCallIds.has(msg.call_id)) return;
                            processedCallIds.add(msg.call_id);
                            pendingToolCount++;
                            handleRealtimeToolCall(msg).finally(() => {
                                pendingToolCount = Math.max(0, pendingToolCount - 1);
                            });
                        }
                    };

                    const offer = await pc.createOffer();
                    await pc.setLocalDescription(offer);

                    const sdpResponse = await fetch('https://api.openai.com/v1/realtime/calls', {
                        method: 'POST',
                        headers: {
                            'Authorization': `Bearer ${ephemeralKey}`,
                            'Content-Type': 'application/sdp',
                        },
                        body: offer.sdp,
                    });
                    if (!sdpResponse.ok) {
                        const sdpErrorText = await sdpResponse.text().catch(() => '');
                        console.error('VITA WebRTC SDP Error:', sdpResponse.status, sdpErrorText);
                        throw new Error(`Koneksi WebRTC OpenAI gagal (${sdpResponse.status}).`);
                    }
                    const answerSdp = await sdpResponse.text();
                    await pc.setRemoteDescription({ type: 'answer', sdp: answerSdp });
                } catch (error) {
                    console.error('VITA Live gagal terhubung:', error);
                    stopRealtimeVoice(true);
                    if (SpeechRecognition && error?.name !== 'NotAllowedError' && error?.name !== 'NotFoundError') {
                        showVitaNotification('VITA Live tidak tersedia, beralih ke Mode Voice Standar.', true);
                        if (!recognition) createRecognition();
                        setVoiceEnabled(true);
                        startRecognition();
                        setVoiceStatus('Mode Voice Standar aktif (fallback otomatis).');
                        return;
                    }
                    syncVitaCoreState('idle');
                    const errorMessage = error?.name === 'NotAllowedError'
                        ? 'Izin mikrofon ditolak. Input teks tetap dapat digunakan.'
                        : (error?.name === 'NotFoundError'
                            ? 'Mikrofon tidak ditemukan. Input teks tetap dapat digunakan.'
                            : (error?.message || 'VITA Live belum dapat terhubung. Input teks tetap dapat digunakan.'));
                    setVoiceStatus('VITA Live tidak tersedia. Gunakan input teks.');
                    answer.textContent = errorMessage;
                }
            }

            const voiceDropzone = document.getElementById('vitaVoiceDropzone');
            const voiceDropzoneIdle = document.getElementById('vitaVoiceDropzoneIdle');
            const voiceDropzoneLoading = document.getElementById('vitaVoiceDropzoneLoading');
            const voiceDropzoneClose = document.getElementById('vitaVoiceDropzoneClose');
            const voiceFileInput = document.getElementById('vitaVoiceFileInput');
            const voiceBrowseBtn = document.getElementById('vitaVoiceBrowseBtn');
            const voiceDropzoneHint = document.getElementById('vitaVoiceDropzoneHint');
            let pendingUploadPurpose = '';
            let analyzingVoiceFile = false;

            function openVitaVoiceDropzone(promptData = {}) {
                if (!voiceDropzone) return;
                pendingUploadPurpose = promptData?.purpose || '';
                if (voiceDropzoneHint) {
                    voiceDropzoneHint.textContent = pendingUploadPurpose
                        ? `${pendingUploadPurpose} · Maks. 5 MB`
                        : 'JPG, PNG, WEBP, PDF, TXT, CSV, ICS · Maks. 5 MB';
                }
                voiceDropzoneIdle.hidden = false;
                voiceDropzoneLoading.hidden = true;
                voiceDropzone.hidden = false;
            }

            function closeVitaVoiceDropzone() {
                if (!voiceDropzone || analyzingVoiceFile) return;
                voiceDropzone.hidden = true;
                voiceDropzone.classList.remove('is-dragover');
                pendingUploadPurpose = '';
            }

            async function uploadAndAnalyzeVitaFile(file) {
                if (!file || analyzingVoiceFile) return;
                const ext = (file.name.split('.').pop() || '').toLowerCase();
                if (!['jpg', 'jpeg', 'png', 'webp', 'pdf', 'txt', 'csv', 'ics'].includes(ext)) {
                    showVitaNotification('Format file tidak didukung. Gunakan JPG, PNG, WEBP, PDF, TXT, CSV, atau ICS.', true);
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    showVitaNotification('Ukuran file maksimal 5 MB.', true);
                    return;
                }

                analyzingVoiceFile = true;
                voiceDropzoneIdle.hidden = true;
                voiceDropzoneLoading.hidden = false;
                syncVitaCoreState('thinking');
                setVoiceStatus('VITA sedang menganalisis file...');

                try {
                    const formData = new FormData();
                    formData.append('file', file);
                    if (pendingUploadPurpose) formData.append('purpose', pendingUploadPurpose);

                    const response = await fetch(@json(route('vita.analyze-file')), {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: formData,
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'File belum dapat dianalisis.');
                    }

                    analyzingVoiceFile = false;
                    closeVitaVoiceDropzone();
                    answer.textContent = result.summary || 'Analisis file selesai.';

                    if (result.burnout_shield_prompt) {
                        window.showVitaBurnoutShield?.(result.burnout_shield_prompt);
                    }
                    if (result.fresh_instructions && realtimeDataChannel?.readyState === 'open') {
                        realtimeDataChannel.send(JSON.stringify({
                            type: 'session.update',
                            session: { type: 'realtime', instructions: result.fresh_instructions },
                        }));
                    }
                    if (result.refresh || result.profile_updated) {
                        refreshDynamicContainers().catch((error) => {
                            console.error('Pembaruan tampilan gagal.', error);
                        });
                    }

                    if (realtimeDataChannel?.readyState === 'open') {
                        realtimeDataChannel.send(JSON.stringify({
                            type: 'conversation.item.create',
                            item: {
                                type: 'message',
                                role: 'user',
                                content: [{
                                    type: 'input_text',
                                    text: `[Hasil analisis file "${file.name}"]: ${result.summary}. Bacakan ringkasan hasil ini langsung kepada pengguna secara singkat dalam 1–2 kalimat natural tanpa memanggil request_file_upload lagi.`,
                                }],
                            },
                        }));
                        realtimeDataChannel.send(JSON.stringify({ type: 'response.create' }));
                    } else {
                        speakVitaResponse(result.summary || 'Analisis file selesai.');
                    }
                } catch (error) {
                    analyzingVoiceFile = false;
                    voiceDropzoneIdle.hidden = false;
                    voiceDropzoneLoading.hidden = true;
                    syncVitaCoreState(realtimePeerConnection ? 'listening' : 'idle');
                    showVitaNotification(error.message || 'Gagal menganalisis file.', true);
                }
            }

            window.addEventListener('vita:realtime-sync', (event) => {
                const instructions = event.detail?.instructions;
                if (instructions && realtimeDataChannel?.readyState === 'open') {
                    realtimeDataChannel.send(JSON.stringify({
                        type: 'session.update',
                        session: { type: 'realtime', instructions },
                    }));
                }
            });

            voiceDropzoneClose?.addEventListener('click', closeVitaVoiceDropzone);
            voiceBrowseBtn?.addEventListener('click', () => voiceFileInput?.click());
            voiceFileInput?.addEventListener('change', () => {
                if (voiceFileInput.files?.[0]) {
                    uploadAndAnalyzeVitaFile(voiceFileInput.files[0]);
                    voiceFileInput.value = '';
                }
            });
            if (voiceDropzone) {
                document.getElementById('vitaAssistantPanel')?.addEventListener('dragenter', (event) => {
                    if (event.dataTransfer?.types?.includes('Files') && voiceDropzone.hidden) {
                        openVitaVoiceDropzone();
                    }
                });
                ['dragenter', 'dragover'].forEach((evt) => {
                    voiceDropzone.addEventListener(evt, (event) => {
                        event.preventDefault();
                        voiceDropzone.classList.add('is-dragover');
                    });
                });
                ['dragleave', 'drop'].forEach((evt) => {
                    voiceDropzone.addEventListener(evt, (event) => {
                        event.preventDefault();
                        voiceDropzone.classList.remove('is-dragover');
                    });
                });
                voiceDropzone.addEventListener('drop', (event) => {
                    const droppedFile = event.dataTransfer?.files?.[0];
                    if (droppedFile) uploadAndAnalyzeVitaFile(droppedFile);
                });
            }

            voiceButton.addEventListener('click', () => {
                window.unlockVitaAudio?.();
                if (voiceEnabled || realtimePeerConnection) {
                    stopRealtimeVoice();
                    if (recognition) {
                        try { recognition.stop(); } catch {}
                    }
                    if (recognitionStartTimer !== null) {
                        window.clearTimeout(recognitionStartTimer);
                        recognitionStartTimer = null;
                    }
                    syncVitaCoreState('idle');
                    return;
                }
                if (!realtimeEnabled) {
                    cancelVitaSpeech();
                    if (!SpeechRecognition) {
                        answer.textContent = 'Browser ini tidak mendukung pengenalan suara. Gunakan input teks.';
                        return;
                    }
                    if (!recognition) createRecognition();
                    setVoiceEnabled(true);
                    startRecognition();
                    return;
                }
                startRealtimeVoice();
            });

            window.minimizeVitaAssistantOnVibot = () => {
                if (window.location.pathname !== @json(parse_url(route('vibot.index'), PHP_URL_PATH))) return;
                const panel = document.getElementById('vitaAssistantPanel');
                if (panel?.classList.contains('show')) {
                    bootstrap.Collapse.getOrCreateInstance(panel, { toggle: false }).hide();
                }
            };
            window.minimizeVitaAssistantOnVibot();
        })();
    </script>
@endpush
