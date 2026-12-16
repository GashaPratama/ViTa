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
            function setVoiceStatus(message) {
                voiceStatus.textContent = message;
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
                window.stopVitaVoice();
                isSpeaking = false;
                currentSpeechText = '';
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
                    if (onComplete) onComplete();
                    return;
                }

                isSpeaking = true;
                currentSpeechText = message;
                window.playVitaAudioBase64(base64Audio, message, () => {
                    if (sequence !== speechSequence) return;
                    isSpeaking = false;
                    currentSpeechText = '';
                    if (onComplete) onComplete();
                    resumeVoiceListening();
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
                            synthesize_audio: soundEnabled,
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
                    if (result.conversation_id && result.user_message && result.assistant_message) {
                        window.dispatchEvent(new CustomEvent('vita:message-sent', { detail: result }));
                    }
                    if (result.burnout_shield_prompt) {
                        window.showVitaBurnoutShield?.(result.burnout_shield_prompt);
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
                        resumeVoiceListening();
                    }
                }
            }

            form.addEventListener('submit', (event) => {
                event.preventDefault();
                const prompt = promptInput.value;
                if (!prompt.trim()) return;

                promptInput.value = '';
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
                    resumeVoiceListening();
                } catch (error) {
                    status.textContent = error instanceof TypeError || error instanceof SyntaxError
                        ? 'Personalisasi belum dapat dipastikan. Periksa koneksi dan muat ulang halaman sebelum mencoba lagi.'
                        : error.message;
                    button.disabled = false;
                    button.innerHTML = buttonLabel;
                    isProcessing = false;
                    isPersonalizing = false;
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
                        setVoiceStatus('Mendengarkan perintah Anda...');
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
