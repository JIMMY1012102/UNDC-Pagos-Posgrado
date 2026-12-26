(() => {
    const root = document.querySelector('[data-undc-assistant]');
    if (!root) return;

    const launcher = root.querySelector('.undc-assistant-launcher');
    const panel = root.querySelector('#undcAssistantWindow');
    const closeButton = root.querySelector('[data-assistant-close]');
    const messages = root.querySelector('[data-assistant-messages]');
    const form = root.querySelector('[data-assistant-form]');
    const input = root.querySelector('#undcAssistantInput');
    const sendButton = root.querySelector('[data-assistant-send]');
    const resetButton = root.querySelector('[data-assistant-reset]');
    const avatarUrl = root.dataset.avatar || '';

    const themeButton = root.querySelector('[data-theme-toggle]');
    if (themeButton) { themeButton.setAttribute('aria-label', 'Cambiar tema claro u oscuro'); themeButton.title = 'Cambiar tema claro u oscuro'; }
    const soundControl = root.querySelector('[data-assistant-autoread]');
    if (soundControl) { soundControl.setAttribute('aria-label', 'Activar o silenciar sonido'); soundControl.title = 'Activar o silenciar sonido'; }

    // Evita errores cuando una vista incluye el contenedor parcial del asistente.
    if (!launcher || !panel || !closeButton || !messages || !form || !input || !sendButton) return;

    // Sin preferencia guardada, el panel sigue el tema activo del sitio.
    const tieneTemaClaroLaPagina = () => document.body.dataset.uxTheme === 'light' || document.documentElement.dataset.uxTheme === 'light';
    let savedTheme = null;
    try { savedTheme = localStorage.getItem('undc-assistant-theme'); } catch (e) { /* sin almacenamiento */ }
    const aplicarTemaDeOtia = (light) => {
        root.classList.toggle('light', light);
        themeButton?.setAttribute('aria-pressed', String(light));
        if (themeButton) themeButton.title = light ? 'Cambiar a tema oscuro' : 'Cambiar a tema claro';
        if (themeButton) themeButton.setAttribute('aria-label', themeButton.title);
    };
    aplicarTemaDeOtia(savedTheme ? savedTheme === 'light' : tieneTemaClaroLaPagina());
    themeButton?.addEventListener('click', () => {
        const light = !root.classList.contains('light');
        aplicarTemaDeOtia(light);
        savedTheme = light ? 'light' : 'dark';
        try { localStorage.setItem('undc-assistant-theme', savedTheme); } catch (e) { /* sin almacenamiento */ }
    });
    if ('MutationObserver' in window) {
        new MutationObserver(() => {
            if (!savedTheme) aplicarTemaDeOtia(tieneTemaClaroLaPagina());
        }).observe(document.body, { attributes: true, attributeFilter: ['data-ux-theme'] });
    }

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
            const evitarQueOtiaTapeTexto = () => {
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
            const programarRevisionDePosicion = () => {
                if (!frame) frame = window.requestAnimationFrame(evitarQueOtiaTapeTexto);
            };
            window.addEventListener('scroll', programarRevisionDePosicion, { passive: true });
            window.addEventListener('resize', programarRevisionDePosicion, { passive: true });
            if ('ResizeObserver' in window) {
                const observer = new ResizeObserver(programarRevisionDePosicion);
                protectedCopy.forEach(element => observer.observe(element));
                observer.observe(launcher);
            }
            launcher.querySelector('img')?.addEventListener('load', programarRevisionDePosicion, { once: true });
            programarRevisionDePosicion();
        }
    }

    // ---- Voz: leer respuestas (síntesis) y dictar la consulta (reconocimiento) ----
    const speech = 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window ? window.speechSynthesis : null;
    const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition || null;
    const voiceStatus = root.querySelector('[data-assistant-voice-status]');
    const autoReadButton = root.querySelector('[data-assistant-autoread]');
    const micButton = root.querySelector('[data-assistant-mic]');
    const anunciarEstadoDeVoz = (text) => { if (voiceStatus) voiceStatus.textContent = text; };
    let autoRead = false;
    try { autoRead = localStorage.getItem('undc-assistant-autoread') === '1'; } catch (e) { /* sin almacenamiento */ }
    let speakingButton = null;

    const limpiarTextoParaLeer = (text) => String(text)
        .replace(/[•*_#`>]+/g, ' ')
        .replace(/S\/\s?/g, 'soles ')
        .replace(/\s+/g, ' ')
        .trim();

    const detenerVoz = () => {
        if (!speech) return;
        speech.cancel();
        if (speakingButton) { speakingButton.classList.remove('is-speaking'); speakingButton = null; }
    };

    const leerRespuestaEnVozAlta = (text, button = null) => {
        if (!speech) return;
        detenerVoz();
        const utterance = new SpeechSynthesisUtterance(limpiarTextoParaLeer(text));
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

    const leerOCallarRespuesta = (text, button) => {
        if (speakingButton === button) { detenerVoz(); return; }
        leerRespuestaEnVozAlta(text, button);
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
            if (!autoRead) detenerVoz();
            paint();
            anunciarEstadoDeVoz(autoRead ? 'Lectura de respuestas activada' : 'Lectura de respuestas desactivada');
        });
    }

    let recognizer = null;
    let listening = false;
    if (Recognition && micButton) {
        micButton.hidden = false;
        const mostrarSiEstaEscuchando = (on) => {
            listening = on;
            micButton.setAttribute('aria-pressed', String(on));
            micButton.classList.toggle('is-listening', on);
            micButton.setAttribute('aria-label', on ? 'Detener el dictado' : 'Dictar con la voz');
            micButton.title = on ? 'Detener el dictado' : 'Dictar con la voz';
            anunciarEstadoDeVoz(on ? 'Escuchando…' : '');
        };
        micButton.addEventListener('click', () => {
            if (listening) { recognizer?.stop(); return; }
            detenerVoz();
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
                if (denied) anunciarEstadoDeVoz('No hay permiso para usar el micrófono.');
                else if (event.error === 'no-speech') anunciarEstadoDeVoz('No te escuché. Inténtalo otra vez.');
                mostrarSiEstaEscuchando(false);
            };
            recognizer.onend = () => mostrarSiEstaEscuchando(false);
            try { recognizer.start(); mostrarSiEstaEscuchando(true); } catch (e) { mostrarSiEstaEscuchando(false); }
        });
    }

    const abrirOCerrarOtia = (open) => {
        panel.hidden = !open;
        launcher.setAttribute('aria-expanded', String(open));
        if (open) { mostrarPreguntasDeBienvenida(); window.setTimeout(() => closeButton.focus(), 0); }
        else { detenerVoz(); if (listening) recognizer?.stop(); }
    };

    const agregarMensajeAlChat = (text, role, extraClass = '') => {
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
        if (role === 'bot' && !extraClass) {
            const meta = document.createElement('span');
            meta.className = 'undc-assistant-message-meta';
            const time = document.createElement('time');
            time.dateTime = new Date().toISOString();
            time.textContent = new Intl.DateTimeFormat('es-PE', { hour: '2-digit', minute: '2-digit' }).format(new Date());
            meta.appendChild(time);
            if (speech) {
                const speak = document.createElement('button');
                speak.type = 'button';
                speak.className = 'undc-assistant-speak';
                speak.setAttribute('aria-label', 'Escuchar esta respuesta');
                speak.title = 'Escuchar esta respuesta';
                speak.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9z"/><path d="M16.5 8.5a5 5 0 0 1 0 7"/></svg>';
                speak.addEventListener('click', () => leerOCallarRespuesta(text, speak));
                meta.appendChild(speak);
            }
            item.appendChild(meta);
        }
        messages.appendChild(item);
        messages.scrollTop = messages.scrollHeight;
        return item;
    };

    // Indicador «OTIA está escribiendo» con tres puntos.
    const mostrarQueEstaEscribiendo = () => {
        const item = agregarMensajeAlChat('', 'bot', 'is-pending');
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

    launcher.addEventListener('click', () => abrirOCerrarOtia(panel.hidden));
    root.querySelector('.portada-otia-pinguino')?.addEventListener('click', () => launcher.click());
    const cerrarOtia = () => {
        abrirOCerrarOtia(false);
        launcher.focus();
    };

    closeButton.addEventListener('click', () => {
        cerrarOtia();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            event.preventDefault();
            cerrarOtia();
        }
    });

    // ---- Preguntas frecuentes: respuestas de la guía, sin IA ----
    // Menú guiado en árbol (docs/OTIA_MENU.json): tema → preguntas → respuesta corta.
    const ROOT = 'inicio';
    const nodeCache = new Map();

    const cargarTemaDelMenu = (id = ROOT) => {
        if (nodeCache.has(id)) return Promise.resolve(nodeCache.get(id));
        const url = '/api/v1/asistente/preguntas' + (id === ROOT ? '' : '?nodo=' + encodeURIComponent(id));
        return fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then((response) => (response.ok ? response.json() : null))
            .then((payload) => {
                const node = payload?.data && Array.isArray(payload.data.hijos) ? payload.data : null;
                if (node) nodeCache.set(id, node);
                return node;
            })
            .catch(() => null);
    };

    const crearInicioDelMenu = (options) => ({ id: ROOT, nivel: 0, padre: null, respuesta: null, hijos: options, relacionados: [] });
    const obtenerOpcionesDelTema = (node) => (node.hijos.length ? node.hijos : (node.relacionados || []));

    const crearBotonDelMenu = (label, className, onClick) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = className;
        button.textContent = label;
        button.addEventListener('click', onClick);
        return button;
    };

    const obtenerIconoDelTema = (label) => {
        const value = String(label || '').toLocaleLowerCase('es');
        if (/pago|pagar/.test(value)) return '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h3"/></svg>';
        if (/pedido|orden/.test(value)) return '<svg viewBox="0 0 24 24"><path d="M4 7h16l-1 13H5L4 7Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg>';
        if (/constancia|comprobante/.test(value)) return '<svg viewBox="0 0 24 24"><path d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7"/></svg>';
        if (/cuenta|perfil|acceso/.test(value)) return '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>';
        if (/catálogo|catalogo|trámite|tramite/.test(value)) return '<svg viewBox="0 0 24 24"><path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/></svg>';
        return '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.6 2.6 0 1 1 4.5 1.8c-1.2 1.1-2 1.5-2 3M12 17.5h.01"/></svg>';
    };

    // Dibuja las opciones del nodo y los botones «← Volver» e «Inicio» dentro de `container`.
    // `inChat` indica si se navega dentro de la conversación (agrega mensajes) o en la bienvenida (se redibuja).
    const mostrarMenuDePreguntas = (container, node, inChat) => {
        container.textContent = '';
        const options = obtenerOpcionesDelTema(node);
        if (!options.length && node.id === ROOT) { container.hidden = true; return; }
        container.hidden = false;
        container.dataset.nivel = String(node.nivel);
        if (container === welcomeFaq) welcomeFaq.closest('.undc-assistant-welcome')?.classList.toggle('has-guided-menu', node.nivel > 0);
        const breadcrumb = document.createElement('nav');
        breadcrumb.className = 'undc-assistant-faq-breadcrumb';
        breadcrumb.setAttribute('aria-label', 'Ruta del menú');
        const path = [];
        let current = node;
        while (current && current.id !== ROOT) {
            path.unshift(current.etiqueta);
            current = current.padre ? nodeCache.get(current.padre) : null;
        }
        ['Inicio', ...path].forEach((label, index, labels) => {
            if (index) {
                const separator = document.createElement('span');
                separator.className = 'undc-assistant-faq-separator';
                separator.setAttribute('aria-hidden', 'true');
                separator.textContent = '›';
                breadcrumb.appendChild(separator);
            }
            const part = document.createElement('span');
            part.textContent = label;
            if (index === labels.length - 1) part.setAttribute('aria-current', 'location');
            breadcrumb.appendChild(part);
        });
        container.appendChild(breadcrumb);
        const optionList = document.createElement('div');
        optionList.className = 'undc-assistant-faq-options';
        container.appendChild(optionList);
        const optionLevel = String(node.hijos.length ? node.nivel + 1 : node.nivel);
        options.forEach((option) => {
            const button = crearBotonDelMenu(option.etiqueta, 'undc-assistant-faq-button', () => elegirOpcionDelMenu(option, container, inChat));
            button.dataset.nivel = optionLevel;
            if (node.nivel === 0) {
                button.classList.add('is-topic');
                const icon = document.createElement('span');
                icon.className = 'undc-assistant-faq-icon';
                icon.setAttribute('aria-hidden', 'true');
                icon.innerHTML = obtenerIconoDelTema(option.etiqueta);
                button.prepend(icon);
            }
            optionList.appendChild(button);
        });
        if (node.id !== ROOT) {
            const irATema = (id) => () => cargarTemaDelMenu(id).then((target) => { if (target) mostrarTema(target, container, inChat); });
            const back = crearBotonDelMenu('← Volver', 'undc-assistant-faq-button', irATema(node.padre || ROOT));
            back.dataset.accion = 'volver';
            back.classList.add('is-navigation');
            const home = crearBotonDelMenu('Inicio', 'undc-assistant-faq-button', irATema(ROOT));
            home.dataset.accion = 'inicio';
            home.classList.add('is-navigation');
            container.append(back, home);
        }
    };

    // Muestra un nodo: en la bienvenida redibuja el mismo contenedor; en el chat agrega un grupo nuevo.
    const mostrarTema = (node, container, inChat) => {
        if (!inChat) { mostrarMenuDePreguntas(container, node, false); return; }
        agregarMenuAlChat(node);
    };

    // Un tema abre sus hijos; una pregunta con respuesta se envía por faq_id (sin IA).
    const elegirOpcionDelMenu = (option, container, inChat) => {
        if (sendButton.disabled) return;
        cargarTemaDelMenu(option.id).then((node) => {
            if (!node || node.respuesta) { enviarPreguntaAOtia({ text: option.etiqueta, faqId: option.id }); return; }
            if (inChat) agregarMensajeAlChat(option.etiqueta, 'user');
            mostrarTema(node, container, inChat);
        });
    };

    const welcomeFaq = root.querySelector('[data-assistant-faq]');
    const mostrarPreguntasDeBienvenida = () => {
        if (welcomeFaq) cargarTemaDelMenu(ROOT).then((node) => { if (node) mostrarMenuDePreguntas(welcomeFaq, node, false); });
    };

    // Botones del menú al final de la conversación (reemplaza el grupo anterior).
    const agregarMenuAlChat = (node) => {
        messages.querySelectorAll('.undc-assistant-message.undc-assistant-faq').forEach((old) => old.remove());
        const container = document.createElement('div');
        // «undc-assistant-message» hace que «Nueva conversación» también lo borre.
        // La raíz (nivel 0) se ve como la bienvenida: tarjetas de tema, sin tarjeta de recomendaciones.
        const isRoot = node.nivel === 0;
        container.className = 'undc-assistant-message undc-assistant-faq ' + (isRoot ? 'is-topics' : 'is-recommendations');
        container.setAttribute('role', 'group');
        container.setAttribute('aria-label', 'Preguntas frecuentes');
        messages.appendChild(container);
        mostrarMenuDePreguntas(container, node, true);
        container.querySelector('.undc-assistant-faq-breadcrumb')?.remove();
        if (!isRoot) {
            const card = document.createElement('div');
            card.className = 'undc-assistant-recommendations-card';
            const heading = document.createElement('div');
            heading.className = 'undc-assistant-recommendations-heading';
            heading.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18h6m-5 3h4m-5-6.5a7 7 0 1 1 6 0c-.8.5-1 1-1 1.5h-4c0-.5-.2-1-1-1.5Z"/></svg><span>Recomendaciones para ti</span>';
            const optionList = container.querySelector('.undc-assistant-faq-options');
            optionList.querySelectorAll('.undc-assistant-faq-button').forEach((button) => {
                const chevron = document.createElement('span');
                chevron.className = 'undc-assistant-recommendation-chevron';
                chevron.setAttribute('aria-hidden', 'true');
                chevron.textContent = '›';
                button.appendChild(chevron);
            });
            // «← Volver» e «Inicio» quedan fuera de la tarjeta, debajo.
            container.prepend(card);
            card.append(heading, optionList);
        }
        messages.scrollTop = messages.scrollHeight;
    };

    let pendingRequest = null;

    const enviarPreguntaAOtia = async ({ text, faqId = null }) => {
        const message = String(text || '').trim();
        if (!message || sendButton.disabled) return;
        if (listening) recognizer?.stop();
        detenerVoz();

        agregarMensajeAlChat(message, 'user');
        root.classList.add('has-conversation');
        input.value = '';
        input.style.height = '';
        sendButton.disabled = true;
        const pending = mostrarQueEstaEscribiendo();
        const controller = new AbortController();
        pendingRequest = controller;

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const response = await fetch('/api/v1/asistente/mensajes', {
                method: 'POST',
                signal: controller.signal,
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
            const bubble = agregarMensajeAlChat(payload.data.answer, 'bot');
            if (payload.data.nodo) agregarMenuAlChat(payload.data.nodo);
            else if (Array.isArray(payload.data.menu) && payload.data.menu.length) agregarMenuAlChat(crearInicioDelMenu(payload.data.menu));
            if (autoRead) leerRespuestaEnVozAlta(payload.data.answer);
        } catch (error) {
            pending.remove();
            if (error.name === 'AbortError' || controller.signal.aborted) return;
            const bubble = agregarMensajeAlChat(error.message || 'No se pudo conectar con el asistente. Inténtalo nuevamente.', 'bot', 'is-error');
            // Sin respuesta del servidor: igual se ofrece la raíz del menú si ya está cargada.
            if (nodeCache.has(ROOT)) agregarMenuAlChat(nodeCache.get(ROOT));
        } finally {
            if (pendingRequest === controller) {
                pendingRequest = null;
                sendButton.disabled = false;
                input.focus();
            }
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        enviarPreguntaAOtia({ text: input.value });
    });

    // Nueva conversación: funciona siempre; cancela la petición en curso,
    // borra el chat y vuelve a la bienvenida con el menú raíz.
    resetButton?.addEventListener('click', () => {
        if (pendingRequest) { pendingRequest.abort(); pendingRequest = null; }
        sendButton.disabled = false;
        detenerVoz();
        messages.querySelectorAll('.undc-assistant-message').forEach((item) => item.remove());
        root.classList.remove('has-conversation');
        input.value = '';
        input.style.height = '';
        messages.scrollTop = 0;
        mostrarPreguntasDeBienvenida();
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
