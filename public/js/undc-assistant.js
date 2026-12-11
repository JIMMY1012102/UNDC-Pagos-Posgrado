(() => {
    const root = document.querySelector('[data-undc-assistant]');
    if (!root) return;

    const launcher = root.querySelector('.undc-assistant-launcher');
    const penguin = root.querySelector('.portada-otia-pinguino');
    const panel = root.querySelector('#undcAssistantWindow');
    const closeButton = root.querySelector('[data-assistant-close]');
    const messages = root.querySelector('[data-assistant-messages]');
    const form = root.querySelector('[data-assistant-form]');
    const input = root.querySelector('#undcAssistantInput');
    const sendButton = root.querySelector('[data-assistant-send]');
    const resetButton = root.querySelector('[data-assistant-reset]');
    const avatarUrl = root.dataset.avatar || '';

    // Evita errores cuando una vista incluye el contenedor parcial del asistente.
    if (!launcher || !panel || !closeButton || !messages || !form || !input || !sendButton) return;

    // En la portada, calcula la elevación desde la posición natural del lanzador.
    // Se restaura la elevación aplicada antes de medir para evitar realimentación entre scrolls.
    if (document.body.classList.contains('market-reference-home')) {
        const protectedCopy = [...document.querySelectorAll('.catalog-intro')];
        if (protectedCopy.length) {
            const GAP = 16;
            let appliedLift = 0;
            let frame = 0;
            const intersects = (a, b) => a.right > b.left && a.left < b.right
                && a.bottom > b.top && a.top < b.bottom;
            const syncLauncherWithCopy = () => {
                frame = 0;
                const current = launcher.getBoundingClientRect();
                const natural = {
                    left: current.left,
                    right: current.right,
                    top: current.top + appliedLift,
                    bottom: current.bottom + appliedLift,
                };
                let requiredLift = 0;
                for (const element of protectedCopy) {
                    const copy = element.getBoundingClientRect();
                    if (intersects(natural, copy)) {
                        requiredLift = Math.max(requiredLift, natural.bottom - copy.top + GAP);
                    }
                }
                // No elevar el control fuera del viewport ni modificar bottom en cada evento.
                const maxLift = Math.max(0, natural.top - 8);
                requiredLift = Math.min(requiredLift, maxLift);
                if (Math.abs(requiredLift - appliedLift) > 0.5) {
                    appliedLift = requiredLift;
                    root.style.setProperty('--undc-assistant-lift', appliedLift + 'px');
                }
            };
            const scheduleSync = () => {
                if (!frame) frame = window.requestAnimationFrame(syncLauncherWithCopy);
            };
            window.addEventListener('scroll', scheduleSync, { passive: true });
            window.addEventListener('resize', scheduleSync, { passive: true });
            if ('ResizeObserver' in window) {
                const observer = new ResizeObserver(scheduleSync);
                protectedCopy.forEach(element => observer.observe(element));
                observer.observe(launcher);
            }
            launcher.querySelector('img')?.addEventListener('load', scheduleSync, { once: true });
            scheduleSync();
        }
    }

    // ---- Voz: leer respuestas (síntesis) y dictar la consulta (reconocimiento) ----
    const speech = 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window ? window.speechSynthesis : null;
    const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition || null;
    const voiceStatus = root.querySelector('[data-assistant-voice-status]');
    const autoReadButton = root.querySelector('[data-assistant-autoread]');
    const micButton = root.querySelector('[data-assistant-mic]');
    const announce = (text) => { if (voiceStatus) voiceStatus.textContent = text; };
    let autoRead = false;
    try { autoRead = localStorage.getItem('undc-assistant-autoread') === '1'; } catch (e) { /* sin almacenamiento */ }
    let speakingButton = null;

    const cleanForSpeech = (text) => String(text)
        .replace(/[•*_#`>]+/g, ' ')
        .replace(/S\/\s?/g, 'soles ')
        .replace(/\s+/g, ' ')
        .trim();

    const stopSpeaking = () => {
        if (!speech) return;
        speech.cancel();
        if (speakingButton) { speakingButton.classList.remove('is-speaking'); speakingButton = null; }
    };

    const speakText = (text, button = null) => {
        if (!speech) return;
        stopSpeaking();
        const utterance = new SpeechSynthesisUtterance(cleanForSpeech(text));
        utterance.lang = 'es-PE';
        const voices = speech.getVoices();
        const voice = voices.find((v) => v.lang.toLowerCase() === 'es-pe')
            || voices.find((v) => v.lang.toLowerCase().startsWith('es'));
        if (voice) { utterance.voice = voice; utterance.lang = voice.lang; }
        utterance.rate = 1;
        if (button) { speakingButton = button; button.classList.add('is-speaking'); }
        const done = () => { if (speakingButton === button && button) { button.classList.remove('is-speaking'); speakingButton = null; } };
        utterance.onend = done;
        utterance.onerror = done;
        speech.speak(utterance);
    };

    const toggleSpeak = (text, button) => {
        if (speakingButton === button) { stopSpeaking(); return; }
        speakText(text, button);
    };

    if (speech && autoReadButton) {
        autoReadButton.hidden = false;
        const paint = () => {
            autoReadButton.setAttribute('aria-pressed', String(autoRead));
            autoReadButton.classList.toggle('is-on', autoRead);
            autoReadButton.title = autoRead ? 'Dejar de leer las respuestas en voz alta' : 'Leer las respuestas en voz alta';
        };
        paint();
        autoReadButton.addEventListener('click', () => {
            autoRead = !autoRead;
            try { localStorage.setItem('undc-assistant-autoread', autoRead ? '1' : '0'); } catch (e) { /* sin almacenamiento */ }
            if (!autoRead) stopSpeaking();
            paint();
            announce(autoRead ? 'Lectura de respuestas activada' : 'Lectura de respuestas desactivada');
        });
    }

    let recognizer = null;
    let listening = false;
    if (Recognition && micButton) {
        micButton.hidden = false;
        const setListening = (on) => {
            listening = on;
            micButton.setAttribute('aria-pressed', String(on));
            micButton.classList.toggle('is-listening', on);
            micButton.setAttribute('aria-label', on ? 'Detener el dictado' : 'Dictar con la voz');
            micButton.title = on ? 'Detener el dictado' : 'Dictar con la voz';
            announce(on ? 'Escuchando…' : '');
        };
        micButton.addEventListener('click', () => {
            if (listening) { recognizer?.stop(); return; }
            stopSpeaking();
            recognizer = new Recognition();
            recognizer.lang = 'es-PE';
            recognizer.interimResults = true;
            recognizer.continuous = false;
            const base = input.value ? input.value.trim() + ' ' : '';
            recognizer.onresult = (event) => {
                let text = '';
                for (let i = 0; i < event.results.length; i += 1) text += event.results[i][0].transcript;
                input.value = base + text;
                input.dispatchEvent(new Event('input'));
            };
            recognizer.onerror = (event) => {
                const denied = event.error === 'not-allowed' || event.error === 'service-not-allowed';
                if (denied) announce('No hay permiso para usar el micrófono.');
                else if (event.error === 'no-speech') announce('No te escuché. Inténtalo otra vez.');
                setListening(false);
            };
            recognizer.onend = () => setListening(false);
            try { recognizer.start(); setListening(true); } catch (e) { setListening(false); }
        });
    }

    const setOpen = (open) => {
        panel.hidden = !open;
        launcher.setAttribute('aria-expanded', String(open));
        if (open) { showWelcomeFaq(); window.setTimeout(() => closeButton.focus(), 0); }
        else { stopSpeaking(); if (listening) recognizer?.stop(); }
    };

    const addMessage = (text, role, extraClass = '') => {
        const item = document.createElement('div');
        item.className = 'undc-assistant-message is-' + role + (extraClass ? ' ' + extraClass : '');
        if (role === 'bot' && avatarUrl) {
            const avatar = document.createElement('img');
            avatar.className = 'undc-assistant-bot-avatar';
            avatar.src = avatarUrl;
            avatar.alt = '';
            item.appendChild(avatar);
        }
        const paragraph = document.createElement('p');
        paragraph.textContent = text;
        item.appendChild(paragraph);
        if (role === 'bot' && !extraClass && speech) {
            const speak = document.createElement('button');
            speak.type = 'button';
            speak.className = 'undc-assistant-speak';
            speak.setAttribute('aria-label', 'Escuchar esta respuesta');
            speak.title = 'Escuchar esta respuesta';
            speak.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9z"/><path d="M16.5 8.5a5 5 0 0 1 0 7"/></svg>';
            speak.addEventListener('click', () => toggleSpeak(text, speak));
            item.appendChild(speak);
        }
        messages.appendChild(item);
        messages.scrollTop = messages.scrollHeight;
        return item;
    };

    // Indicador «OTIA está escribiendo» con tres puntos.
    const addTyping = () => {
        const item = addMessage('', 'bot', 'is-pending');
        item.setAttribute('role', 'status');
        item.setAttribute('aria-label', 'OTIA está escribiendo');
        const paragraph = item.querySelector('p');
        paragraph.setAttribute('aria-hidden', 'true');
        for (let index = 0; index < 3; index += 1) {
            const dot = document.createElement('span');
            dot.className = 'undc-assistant-dot';
            paragraph.appendChild(dot);
        }
        return item;
    };

    launcher.addEventListener('click', () => setOpen(panel.hidden));
    penguin?.addEventListener('click', () => launcher.click());
    const closeAssistant = () => {
        setOpen(false);
        launcher.focus();
    };

    closeButton.addEventListener('click', () => {
        closeAssistant();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            event.preventDefault();
            closeAssistant();
        }
    });

    // ---- Preguntas frecuentes: respuestas de la guía, sin IA ----
    const FAQ_VISIBLE = 6;
    let faqList = null;
    let faqLoading = null;

    const loadFaq = () => {
        if (faqList) return Promise.resolve(faqList);
        if (!faqLoading) {
            faqLoading = fetch('/api/v1/asistente/preguntas', {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
            })
                .then((response) => (response.ok ? response.json() : null))
                .then((payload) => {
                    faqList = Array.isArray(payload?.data) ? payload.data : [];
                    return faqList;
                })
                .catch(() => [])
                .finally(() => { faqLoading = null; });
        }
        return faqLoading;
    };

    // Dibuja los botones (máx. 6 visibles y «Ver más») dentro de `container`.
    const renderFaq = (container, items) => {
        container.textContent = '';
        if (!items.length) { container.hidden = true; return; }
        container.hidden = false;
        const buttons = items.map((item, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'undc-assistant-faq-button';
            button.textContent = item.pregunta;
            button.hidden = index >= FAQ_VISIBLE;
            button.addEventListener('click', () => sendMessage({ text: item.pregunta, faqId: item.id }));
            container.appendChild(button);
            return button;
        });
        if (items.length > FAQ_VISIBLE) {
            const more = document.createElement('button');
            more.type = 'button';
            more.className = 'undc-assistant-faq-more';
            more.setAttribute('aria-expanded', 'false');
            more.textContent = 'Ver más';
            more.addEventListener('click', () => {
                const expanded = more.getAttribute('aria-expanded') !== 'true';
                buttons.forEach((button, index) => { if (index >= FAQ_VISIBLE) button.hidden = !expanded; });
                more.setAttribute('aria-expanded', String(expanded));
                more.textContent = expanded ? 'Ver menos' : 'Ver más';
            });
            container.appendChild(more);
        }
    };

    const welcomeFaq = root.querySelector('[data-assistant-faq]');
    const showWelcomeFaq = () => {
        if (welcomeFaq) loadFaq().then((items) => renderFaq(welcomeFaq, items));
    };

    // Botones de preguntas frecuentes bajo un mensaje del asistente.
    const addFaqUnder = (item, items) => {
        const container = document.createElement('div');
        // «undc-assistant-message» hace que «Nueva conversación» también lo borre.
        container.className = 'undc-assistant-message undc-assistant-faq';
        container.setAttribute('role', 'group');
        container.setAttribute('aria-label', 'Preguntas frecuentes');
        item.after(container);
        renderFaq(container, items);
        messages.scrollTop = messages.scrollHeight;
    };

    const sendMessage = async ({ text, faqId = null }) => {
        const message = String(text || '').trim();
        if (!message || sendButton.disabled) return;
        if (listening) recognizer?.stop();
        stopSpeaking();

        addMessage(message, 'user');
        root.classList.add('has-conversation');
        input.value = '';
        input.style.height = '';
        sendButton.disabled = true;
        const pending = addTyping();

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const response = await fetch('/api/v1/asistente/mensajes', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify(faqId ? { faq_id: faqId } : { message }),
            });
            const payload = await response.json().catch(() => null);
            if (!response.ok || !payload || payload.success !== true || !payload.data?.answer) {
                throw new Error(payload?.message || 'No pude procesar tu consulta. Inténtalo nuevamente.');
            }
            pending.remove();
            const bubble = addMessage(payload.data.answer, 'bot');
            if (Array.isArray(payload.data.faq) && payload.data.faq.length) addFaqUnder(bubble, payload.data.faq);
            if (autoRead) speakText(payload.data.answer);
        } catch (error) {
            pending.remove();
            const bubble = addMessage(error.message || 'No se pudo conectar con el asistente. Inténtalo nuevamente.', 'bot', 'is-error');
            // Sin respuesta del servidor: igual se ofrecen las preguntas frecuentes si ya están cargadas.
            if (faqList && faqList.length) addFaqUnder(bubble, faqList);
        } finally {
            sendButton.disabled = false;
            input.focus();
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        sendMessage({ text: input.value });
    });

    // Preguntas sugeridas: usan el mismo envío que el campo de texto.
    root.querySelectorAll('[data-assistant-suggestion]').forEach((button) => {
        button.addEventListener('click', () => {
            if (sendButton.disabled) return;
            input.value = (button.dataset.question || button.textContent).trim();
            form.requestSubmit();
        });
    });

    // Nueva conversación: borra el chat y vuelve a la bienvenida.
    resetButton?.addEventListener('click', () => {
        if (sendButton.disabled) return;
        stopSpeaking();
        messages.querySelectorAll('.undc-assistant-message').forEach((item) => item.remove());
        root.classList.remove('has-conversation');
        input.value = '';
        input.style.height = '';
        messages.scrollTop = 0;
        input.focus();
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    input.addEventListener('input', () => {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 100) + 'px';
    });
})();
