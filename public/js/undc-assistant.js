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

    const setOpen = (open) => {
        panel.hidden = !open;
        launcher.setAttribute('aria-expanded', String(open));
        if (open) window.setTimeout(() => closeButton.focus(), 0);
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

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const message = input.value.trim();
        if (!message || sendButton.disabled) return;

        addMessage(message, 'user');
        root.classList.add('has-conversation');
        input.value = '';
        input.style.height = '';
        sendButton.disabled = true;
        const pending = addTyping();

        try {
            const response = await fetch('/api/v1/asistente/mensajes', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ message }),
            });
            const payload = await response.json().catch(() => null);
            if (!response.ok || !payload || payload.success !== true || !payload.data?.answer) {
                throw new Error(payload?.message || 'No pude procesar tu consulta. Inténtalo nuevamente.');
            }
            pending.remove();
            addMessage(payload.data.answer, 'bot');
        } catch (error) {
            pending.remove();
            addMessage(error.message || 'No se pudo conectar con el asistente. Inténtalo nuevamente.', 'bot', 'is-error');
        } finally {
            sendButton.disabled = false;
            input.focus();
        }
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
