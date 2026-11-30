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

    // Evita errores cuando una vista incluye el contenedor parcial del asistente.
    if (!launcher || !panel || !closeButton || !messages || !form || !input || !sendButton) return;

    // En la portada, desplaza la mascota hacia arriba cuando coincida con el texto del catálogo.
    // El lanzador permanece visible y disponible para teclado y tecnologías de asistencia.
    if (document.body.classList.contains('market-reference-home')) {
        const protectedCopy = document.querySelector('.catalog-intro');
        if (protectedCopy) {
            const baseBottom = Number.parseFloat(window.getComputedStyle(root).bottom) || 0;
            const syncLauncherWithCopy = () => {
                const launcherBox = launcher.getBoundingClientRect();
                const copyBox = protectedCopy.getBoundingClientRect();
                const overlaps = launcherBox.right > copyBox.left
                    && launcherBox.left < copyBox.right
                    && launcherBox.bottom > copyBox.top
                    && launcherBox.top < copyBox.bottom;
                const lift = overlaps ? Math.max(0, launcherBox.bottom - copyBox.top + 16) : 0;
                // Ajusta la coordenada fija del contenedor; evita depender de transforms heredados.
                root.style.bottom = (baseBottom + lift) + 'px';
            };
            window.addEventListener('scroll', syncLauncherWithCopy, { passive: true });
            window.addEventListener('resize', syncLauncherWithCopy);
            if ('ResizeObserver' in window) new ResizeObserver(syncLauncherWithCopy).observe(protectedCopy);
            syncLauncherWithCopy();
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
        const paragraph = document.createElement('p');
        paragraph.textContent = text;
        item.appendChild(paragraph);
        messages.appendChild(item);
        messages.scrollTop = messages.scrollHeight;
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
        input.value = '';
        input.style.height = '';
        sendButton.disabled = true;
        const pending = addMessage('Estoy revisando tu consulta…', 'bot', 'is-pending');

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
            addMessage(error.message || 'No se pudo conectar con el asistente. Inténtalo nuevamente.', 'bot');
        } finally {
            sendButton.disabled = false;
            input.focus();
        }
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
