<aside class="undc-assistant" data-undc-assistant data-avatar="{{ asset('assets/asistente/mascota-chat-avatar.webp') }}">
    <div class="undc-assistant-launcher-stack">
        <img class="portada-otia-pinguino" src="{{ asset('assets/portada/otia-pinguino-160.webp') }}" srcset="{{ asset('assets/portada/otia-pinguino-160.webp') }} 160w, {{ asset('assets/portada/otia-pinguino-320.webp') }} 320w" sizes="140px" alt="" aria-hidden="true" width="160" height="171" loading="lazy">
        <button class="undc-assistant-launcher" type="button" aria-label="Abrir asistente de ayuda" title="Abrir asistente de ayuda" aria-expanded="false" aria-controls="undcAssistantWindow">
            <span class="undc-assistant-launcher-art" aria-hidden="true">
                <img src="{{ asset('assets/asistente/mascota-chat-avatar.webp') }}" alt="" loading="lazy">
            </span>
        </button>
    </div>

    <section class="undc-assistant-window" id="undcAssistantWindow" role="dialog" aria-labelledby="undcAssistantTitle" hidden>
        <header class="undc-assistant-header">
            <span class="undc-assistant-avatar" aria-hidden="true"><img src="{{ asset('assets/asistente/mascota-chat-avatar.webp') }}" alt=""><i></i></span>
            <span class="undc-assistant-title">
                <span class="undc-assistant-title-row"><strong id="undcAssistantTitle">OTIA</strong><em>IA</em></span>
                <small>En línea</small>
            </span>
            <button type="button" class="undc-assistant-icon-button" data-assistant-autoread aria-pressed="false" aria-label="Leer las respuestas en voz alta" title="Leer las respuestas en voz alta" hidden>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9z"/><path class="as-wave" d="M16.5 8.5a5 5 0 0 1 0 7M19 6a8.5 8.5 0 0 1 0 12"/><path class="as-mute" d="M16 9l5 6M21 9l-5 6"/></svg>
            </button>
            <button type="button" class="undc-assistant-icon-button" data-assistant-reset aria-label="Nueva conversación" title="Nueva conversación">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/></svg>
            </button>
            <button type="button" class="undc-assistant-icon-button undc-assistant-close" data-assistant-close aria-label="Cerrar OTIA" title="Cerrar">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </header>

        <div class="undc-assistant-messages" data-assistant-messages role="log" aria-live="polite" aria-relevant="additions">
            <div class="undc-assistant-welcome">
                <div class="undc-assistant-welcome-head">
                    <div class="undc-assistant-welcome-halo">
                        <img class="undc-assistant-welcome-art" src="{{ asset('assets/asistente/mascota-chat-bienvenida.webp') }}" alt="Mascota de la UNDC: pingüino con birrete y laptop">
                    </div>
                    <h3>¡Hola! Soy <span>OTIA</span></h3>
                    <p class="undc-assistant-welcome-sub">¿En qué trámite te ayudo hoy?</p>
                </div>
                <div class="undc-assistant-suggestions" role="group" aria-label="Preguntas sugeridas" data-assistant-suggestions>
                    @foreach ([
                        ['<circle cx="12" cy="9" r="6"/><path d="M9 14l-1 7 4-2 4 2-1-7"/>', 'Certificado de estudios', '¿Cuánto cuesta?', '¿Cuánto cuesta el certificado de estudios?'],
                        ['<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c3 3 9 3 12 0v-5"/>', 'Admisión', 'Trámites disponibles', '¿Qué trámites hay para admisión?'],
                        ['<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18"/>', 'Matrícula', 'Pagos y conceptos', '¿Qué pagos tiene la matrícula?'],
                    ] as [$icon, $title, $hint, $question])
                    <button type="button" class="undc-assistant-suggestion" data-assistant-suggestion data-question="{{ $question }}">
                        <i aria-hidden="true"><svg viewBox="0 0 24 24">{!! $icon !!}</svg></i>
                        <span class="undc-assistant-suggestion-text"><strong>{{ $title }}</strong><small>{{ $hint }}</small></span>
                        <svg class="undc-assistant-suggestion-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                    </button>
                    @endforeach
                </div>
                <div class="undc-assistant-faq" data-assistant-faq role="group" aria-label="Preguntas frecuentes" hidden></div>
            </div>
        </div>

        <form class="undc-assistant-form" data-assistant-form>
            <div class="undc-assistant-composer">
                <textarea id="undcAssistantInput" name="message" rows="1" maxlength="4000" placeholder="Escribe tu consulta…" aria-label="Escribe tu consulta" required></textarea>
                <button type="button" class="undc-assistant-mic" data-assistant-mic aria-pressed="false" aria-label="Dictar con la voz" title="Dictar con la voz" hidden>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>
                </button>
                <button type="submit" aria-label="Enviar" data-assistant-send>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M6 11l6-6 6 6"/></svg>
                </button>
            </div>
            <p class="undc-assistant-sr" data-assistant-voice-status role="status" aria-live="polite"></p>
            <p class="undc-assistant-disclaimer">OTIA puede equivocarse. Verifica los datos importantes.</p>
        </form>
    </section>
</aside>
