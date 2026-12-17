<section class="assistant-widget" aria-label="Asisten VITA">
    <div class="collapse assistant-panel assistant-shell" id="vitaAssistantPanel">
        <div class="assistant-heading px-3 py-3 d-flex align-items-center gap-2">
            <span class="assistant-brand-icon"><i class="bi bi-stars"></i></span>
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
                .vita-core-stage {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    gap: .45rem;
                    padding: .75rem .5rem .45rem;
                    border-radius: 1rem;
                    background: radial-gradient(circle at 50% 45%, rgba(228, 35, 19, .08) 0%, rgba(228, 35, 19, 0) 70%);
                    transition: padding .25s ease;
                }
                .vita-core-stage.is-compact { padding: .25rem .5rem; }
                .vita-core-orb {
                    position: relative;
                    width: 84px;
                    height: 84px;
                    display: grid;
                    place-items: center;
                    transition: width .25s ease, height .25s ease;
                }
                .vita-core-stage.is-compact .vita-core-orb { width: 54px; height: 54px; }
                .vita-core-svg { position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; }
                .vita-ring-1 { transform-origin: 50px 50px; animation: vita-spin 14s linear infinite; }
                .vita-ring-2 { transform-origin: 50px 50px; animation: vita-spin-rev 10s linear infinite; }
                .vita-ring-3 { transform-origin: 50px 50px; animation: vita-spin 20s linear infinite; }
                .vita-core-glow {
                    width: 42px;
                    height: 42px;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    gap: 3px;
                    background: radial-gradient(circle at 35% 35%, #ff6b57 0%, #E42313 62%, #991b1b 100%);
                    box-shadow: 0 0 18px rgba(228, 35, 19, .35), inset 0 0 8px rgba(255, 255, 255, .35);
                    animation: vita-breathe 3.6s ease-in-out infinite;
                    transition: width .25s ease, height .25s ease, background .25s ease, box-shadow .25s ease;
                }
                .vita-core-stage.is-compact .vita-core-glow { width: 30px; height: 30px; gap: 2px; }
                .vita-wave-bar {
                    width: 2.5px;
                    height: 7px;
                    border-radius: 999px;
                    background: rgba(255, 255, 255, .92);
                    transition: height .18s ease;
                }
                .vita-core-stage.is-compact .vita-wave-bar { width: 2px; height: 5px; }
                .vita-core-radar {
                    position: absolute;
                    inset: 4px;
                    border-radius: 50%;
                    border: 1.5px solid rgba(228, 35, 19, .35);
                    opacity: 0;
                    pointer-events: none;
                }
                .vita-core-caption {
                    font-size: .68rem;
                    font-weight: 700;
                    letter-spacing: .04em;
                    text-transform: uppercase;
                    color: #64748b;
                }

                /* Listening */
                .vita-core-stage[data-vita-state="listening"] .vita-core-radar { animation: vita-radar 1.5s ease-out infinite; }
                .vita-core-stage[data-vita-state="listening"] .vita-core-glow {
                    box-shadow: 0 0 26px rgba(228, 35, 19, .55), inset 0 0 10px rgba(255, 255, 255, .45);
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
                    background: radial-gradient(circle at 35% 35%, #fb923c 0%, #E42313 65%, #b91c1c 100%);
                    box-shadow: 0 0 28px rgba(249, 115, 22, .52), inset 0 0 10px rgba(255, 255, 255, .45);
                    animation: vita-pulse-fast .95s ease-in-out infinite;
                }
                .vita-core-stage[data-vita-state="thinking"] .vita-core-caption { color: #D97706; }

                /* Speaking */
                .vita-core-stage[data-vita-state="speaking"] .vita-core-glow {
                    box-shadow: 0 0 28px rgba(228, 35, 19, .6), inset 0 0 10px rgba(255, 255, 255, .5);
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
                @keyframes vita-breathe { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.05); } }
                @keyframes vita-pulse-fast { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.09); } }
                @keyframes vita-speak-pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.11); } }
                @keyframes vita-radar {
                    0% { transform: scale(.85); opacity: .75; }
                    100% { transform: scale(1.42); opacity: 0; }
                }
                @keyframes vita-wave {
                    0%, 100% { height: 5px; }
                    50% { height: 18px; }
                }
                @media (prefers-reduced-motion: reduce) {
                    .vita-ring-1, .vita-ring-2, .vita-ring-3, .vita-core-glow, .vita-core-radar, .vita-wave-bar { animation: none !important; }
                }
            </style>
            <div class="vita-core-stage" id="vitaCore" data-vita-state="idle" aria-hidden="true">
                <div class="vita-core-orb">
                    <span class="vita-core-radar"></span>
                    <svg class="vita-core-svg" viewBox="0 0 100 100">
                        <circle class="vita-ring-3" cx="50" cy="50" r="46" fill="none" stroke="rgba(228,35,19,0.18)" stroke-width="1" stroke-dasharray="18 10 6 10" />
                        <circle class="vita-ring-1" cx="50" cy="50" r="39" fill="none" stroke="rgba(228,35,19,0.34)" stroke-width="1.4" stroke-dasharray="36 14 10 14" />
                        <circle class="vita-ring-2" cx="50" cy="50" r="32" fill="none" stroke="rgba(228,35,19,0.5)" stroke-width="1.2" stroke-dasharray="22 12" />
                    </svg>
                    <div class="vita-core-glow">
                        <span class="vita-wave-bar"></span>
                        <span class="vita-wave-bar"></span>
                        <span class="vita-wave-bar"></span>
                        <span class="vita-wave-bar"></span>
                        <span class="vita-wave-bar"></span>
                    </div>
                </div>
                <div class="vita-core-caption" id="vita-core-caption">VITA Core · Siap</div>
            </div>
            <div class="assistant-answer-card">
                <div class="assistant-answer-heading"><i class="bi bi-stars"></i>Jawaban VITA</div>
                <div id="vita-agent-response" class="assistant-message" role="status" aria-live="polite">
                    Hai, {{ auth()->user()->name }}! Silakan tanyakan sesuatu kepada VITA.
                </div>
            </div>
            
            <div class="d-grid">
                <button class="btn btn-primary assistant-voice-button" type="button" id="vita-voice-toggle" aria-pressed="false">
                    <i class="bi bi-mic-fill me-2"></i>Aktifkan VITA (Voice)
                </button>
            </div>
            <form id="vita-agent-form" action="{{ route('agent.interact') }}">
                @csrf
                <div class="input-group assistant-input-group">
                    <input class="form-control" id="vita-agent-prompt" name="prompt" type="text" maxlength="4000" placeholder="Tulis perintah untuk VITA..." aria-label="Perintah untuk VITA" required>
                    <button class="btn btn-primary assistant-submit" type="submit" aria-label="Kirim perintah"><i class="bi bi-arrow-up"></i></button>
                </div>
            </form>
            <a class="vita-nav-link small text-center text-decoration-none" href="{{ route('approvals.index') }}">
                <i class="bi bi-shield-check me-1" aria-hidden="true"></i>Pusat Persetujuan
            </a>
        </div>
    </div>
    <button class="assistant-launcher" type="button" data-bs-toggle="collapse" data-bs-target="#vitaAssistantPanel" aria-expanded="false" aria-controls="vitaAssistantPanel" aria-label="Buka atau tutup VITA Assistant">
        <i class="bi bi-stars" aria-hidden="true"></i>
    </button>
</section>

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('vita-agent-form');
            const promptInput = document.getElementById('vita-agent-prompt');
            const voiceButton = document.getElementById('vita-voice-toggle');
            const soundButton = document.getElementById('vita-sound-toggle');
            const voiceStatus = document.getElementById('vita-voice-status');
            const answer = document.getElementById('vita-agent-response');
            const vitaCore = document.getElementById('vitaCore');
            const vitaCoreCaption = document.getElementById('vita-core-caption');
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
            let externalSpeechActive = false;
            let isPersonalizing = false;
            let revealFallbackTimer = null;
            let widgetHistory = [];
            function setVoiceStatus(message) {
                voiceStatus.textContent = message;
            }

            function syncVitaCoreState(overrideState = null) {
                const state = overrideState
                    || ((isSpeaking && revealFallbackTimer === null)
                        ? 'speaking'
                        : ((isProcessing || isPersonalizing || revealFallbackTimer !== null)
                            ? 'thinking'
                            : (isListening ? 'listening' : 'idle')));
                if (vitaCore) {
                    vitaCore.dataset.vitaState = state;
                }
                const captions = {
                    idle: 'VITA Core · Siap',
                    listening: 'Mendengarkan...',
                    thinking: 'VITA sedang berpikir...',
                    speaking: 'VITA berbicara...',
                };
                if (vitaCoreCaption) {
                    vitaCoreCaption.textContent = captions[state] || captions.idle;
                }
                const statusLabels = {
                    idle: `Siap membantu, ${userName}`,
                    listening: 'Mendengarkan...',
                    thinking: 'VITA sedang berpikir...',
                    speaking: 'VITA berbicara...',
                };
                setVoiceStatus(statusLabels[state] || statusLabels.idle);
            }

            function setCompactCore(compact) {
                vitaCore?.classList.toggle('is-compact', compact);
            }

            function setVoiceEnabled(enabled) {
                voiceEnabled = enabled;
                voiceButton.innerHTML = enabled
                    ? '<i class="bi bi-mic-mute-fill me-2"></i>Matikan VITA Voice'
                    : '<i class="bi bi-mic-fill me-2"></i>Aktifkan VITA (Voice)';
                voiceButton.setAttribute('aria-pressed', String(enabled));
            }

            function cancelVitaSpeech() {
                speechSequence++;
                if (revealFallbackTimer !== null) {
                    window.clearTimeout(revealFallbackTimer);
                    revealFallbackTimer = null;
                }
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

            function speak(message, onComplete = null, base64Audio = null, onStart = null) {
                cancelVitaSpeech();
                const sequence = speechSequence;

                if (!soundEnabled) {
                    isSpeaking = false;
                    onStart?.();
                    syncVitaCoreState();
                    if (onComplete) onComplete();
                    return;
                }

                isSpeaking = true;
                currentSpeechText = message;
                window.playVitaAudioBase64(base64Audio, message, () => {
                    if (sequence !== speechSequence) return;
                    isSpeaking = false;
                    currentSpeechText = '';
                    syncVitaCoreState();
                    if (onComplete) onComplete();
                    resumeVoiceListening();
                }, () => {
                    if (sequence !== speechSequence) return;
                    onStart?.();
                    syncVitaCoreState('speaking');
                });
                resumeVoiceListening();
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

            function speakVitaResponse(text, base64Audio = null, onStart = null) {
                if (shieldVoiceActive) {
                    onStart?.();
                    return;
                }
                const cleanText = cleanVitaResponse(text)
                    .replace(/[*#_`~]/g, ' ')
                    .replace(/[\p{Extended_Pictographic}\p{Emoji_Modifier}\p{Regional_Indicator}\uFE0E\uFE0F\u200D]/gu, '')
                    .replace(/\s+/g, ' ')
                    .trim();

                if (cleanText) {
                    speak(cleanText, null, base64Audio, onStart);
                } else {
                    onStart?.();
                }
            }

            function resumeVoiceListening() {
                if ((!shieldVoiceActive && externalSpeechActive) || !(shieldVoiceActive ? shieldVoiceReady : voiceEnabled) || isListening || isStartingRecognition || !recognition || recognitionStartTimer !== null) return;
                recognitionStartTimer = window.setTimeout(startRecognition, 250);
            }

            function startRecognition() {
                if (recognitionStartTimer !== null) {
                    window.clearTimeout(recognitionStartTimer);
                    recognitionStartTimer = null;
                }
                if ((!shieldVoiceActive && externalSpeechActive) || !(shieldVoiceActive ? shieldVoiceReady : voiceEnabled) || isListening || isStartingRecognition || !recognition) return;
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
                if (!trimmedPrompt || isPersonalizing) {
                    if (isPersonalizing) answer.textContent = 'Tunggu personalisasi VITA selesai.';
                    return;
                }

                interruptVitaForNewInput();
                const controller = new AbortController();
                const requestSequence = ++chatRequestSequence;
                activeChatController = controller;
                isProcessing = true;
                syncVitaCoreState('thinking');
                let redirectingToVerification = false;

                try {
                    const response = await fetch(form.action, {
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
                            synthesize_audio: false,
                            history: widgetHistory.slice(-4),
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
                    let revealed = false;
                    const revealReply = () => {
                        if (revealed || requestSequence !== chatRequestSequence) return;
                        revealed = true;
                        if (revealFallbackTimer !== null) {
                            window.clearTimeout(revealFallbackTimer);
                            revealFallbackTimer = null;
                        }
                        answer.textContent = cleanReply;
                        setCompactCore(cleanReply.length > 90);
                    };

                    widgetHistory.push(
                        { role: 'user', content: trimmedPrompt },
                        { role: 'assistant', content: cleanReply },
                    );
                    widgetHistory = widgetHistory.slice(-4);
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
                        revealReply();
                        window.showVitaBurnoutShield?.(result.burnout_shield_prompt);
                    } else if (!soundEnabled) {
                        revealReply();
                    } else {
                        revealFallbackTimer = window.setTimeout(revealReply, 700);
                        speakVitaResponse(cleanReply, result.audio_base64 ?? null, revealReply);
                    }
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

            form.addEventListener('submit', (event) => {
                event.preventDefault();
                const prompt = promptInput.value;
                if (!prompt.trim()) return;

                promptInput.value = '';
                syncVitaCoreState('thinking');
                sendPrompt(prompt, 'chat');
            });

            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-vita-prompt]');
                if (button) {
                    const panel = document.getElementById('vitaAssistantPanel');
                    if (!panel.classList.contains('show')) {
                        bootstrap.Collapse.getOrCreateInstance(panel, { toggle: false }).show();
                    }
                    promptInput.value = button.dataset.vitaPrompt;
                    form.requestSubmit();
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

                const greeting = `Halo ${userName}, ada yang bisa VITA bantu hari ini?`;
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

                if (!soundEnabled) {
                    cancelVitaSpeech();
                    resumeVoiceListening();
                }
            });

            function createRecognition() {
                recognition = new SpeechRecognition();
                recognition.lang = 'id-ID';
                recognition.continuous = false;
                recognition.interimResults = false;
                recognition.onstart = () => {
                    isStartingRecognition = false;
                    isListening = true;
                    if (shieldVoiceActive) {
                        shieldVoiceStatus.textContent = 'Mendengarkan pilihanmu...';
                    } else {
                        syncVitaCoreState('listening');
                    }
                };
                recognition.onresult = (event) => {
                    const results = Array.from(event.results);
                    const finalResults = results
                        .filter((result) => result.isFinal && result[0]);
                    const finalTranscript = finalResults
                        .map((result) => result[0].transcript.trim())
                        .filter(Boolean)
                        .join(' ');
                    const confidence = finalResults.length > 0
                        ? Math.min(...finalResults.map((result) => Number(result[0].confidence)))
                        : 0;
                    if (!finalTranscript) return;
                    if (shieldVoiceActive) {
                        if (!shieldVoiceReady) return;
                        const command = normalizeSpeechText(finalTranscript);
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
                    if (looksLikeVitaEcho(finalTranscript)) return;
                    interruptedSpeechText = '';
                    interruptVitaForNewInput();
                    handleTranscript(finalTranscript);
                };
                recognition.onspeechstart = () => {
                    if (!shieldVoiceActive && isSpeaking) {
                        interruptedSpeechText = currentSpeechText;
                        cancelVitaSpeech();
                        setVoiceStatus('Mendeteksi perintah baru...');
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
            });

            shieldModal.addEventListener('shown.bs.modal', () => {
                if (!SpeechRecognition) {
                    shieldVoiceStatus.textContent = 'Browser tidak mendukung perintah suara. Gunakan tombol pada jendela ini.';
                }
                speak('Peringatan Burnout Shield. Jadwal ini di luar jam kerjamu. Katakan tetap buat, pindah ke jam kerja aman, atau batalkan.', () => {
                    if (!shieldVoiceActive || !SpeechRecognition) return;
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
            });

            shieldModal.addEventListener('hidden.bs.modal', () => {
                shieldVoiceActive = false;
                shieldVoiceStatus.textContent = '';
                resumeVoiceListening();
            });

            window.addEventListener('vita:external-speech-start', () => {
                externalSpeechActive = true;
                if (recognitionStartTimer !== null) {
                    window.clearTimeout(recognitionStartTimer);
                    recognitionStartTimer = null;
                }
                if (recognition && (isListening || isStartingRecognition)) recognition.abort();
                cancelVitaSpeech();
            });
            window.addEventListener('vita:external-speech-end', () => {
                externalSpeechActive = false;
                resumeVoiceListening();
            });

            window.addEventListener('vita:voice-stop', () => {
                isSpeaking = false;
                currentSpeechText = '';
                syncVitaCoreState();
            });

            voiceButton.addEventListener('click', () => {
                cancelVitaSpeech();
                if (!SpeechRecognition) {
                    answer.textContent = 'Browser ini tidak mendukung pengenalan suara. Gunakan input teks.';
                    return;
                }

                if (voiceEnabled) {
                    setVoiceEnabled(false);
                    waitingForCommand = false;
                    if (recognitionStartTimer !== null) {
                        window.clearTimeout(recognitionStartTimer);
                        recognitionStartTimer = null;
                    }
                    if (recognition) recognition.stop();
                    cancelVitaSpeech();
                    setVoiceStatus(`Siap membantu, ${userName}`);
                    return;
                }

                if (!recognition) createRecognition();
                setVoiceEnabled(true);
                startRecognition();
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
