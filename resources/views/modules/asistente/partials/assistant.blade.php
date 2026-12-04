<aside class="undc-assistant" data-undc-assistant>
    <button class="undc-assistant-launcher" type="button" aria-label="Abrir asistente de ayuda" title="Abrir asistente de ayuda" aria-expanded="false" aria-controls="undcAssistantWindow">
        <span class="undc-assistant-launcher-art" aria-hidden="true">
            <img src="{{ asset('assets/asistente/mascota-undc.webp') }}" alt="" loading="lazy">
        </span>
    </button>

    <section class="undc-assistant-window" id="undcAssistantWindow" role="dialog" aria-labelledby="undcAssistantTitle" hidden>
        <header class="undc-assistant-header">
            <span class="undc-assistant-avatar" aria-hidden="true"><img src="{{ asset('assets/asistente/mascota-undc.webp') }}" alt=""><i></i></span>
            <span class="undc-assistant-title"><strong id="undcAssistantTitle">OTIA</strong></span>
            <button type="button" class="undc-assistant-close" data-assistant-close aria-label="Cerrar OTIA">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </header>

        <div class="undc-assistant-messages" data-assistant-messages role="log" aria-live="polite" aria-relevant="additions">
            <div class="undc-assistant-welcome">
                <span class="undc-assistant-welcome-art" aria-hidden="true"><img src="{{ asset('assets/asistente/mascota-undc.webp') }}" alt=""></span>
                <h3>¡Hola! Soy OTIA</h3>
                <p class="undc-assistant-welcome-sub">¿En qué te ayudo hoy?</p>
                <div class="undc-assistant-suggestions" role="group" aria-label="Preguntas sugeridas" data-assistant-suggestions>
                    @foreach ([
                        ['M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8ZM7.5 7.5h.01', '¿Cuánto cuesta el certificado de estudios?'],
                        ['M2 9l10-5 10 5-10 5zM6 11.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-4.5', '¿Qué trámites hay para admisión?'],
                        ['M4 6h16v14H4zM4 10h16M8 3v5M16 3v5', '¿Qué pagos tiene la matrícula?'],
                        ['M4 9h16M4 15h16M10 3 8 21M16 3l-2 18', '¿Cuál es el código del carné de biblioteca?'],
                    ] as [$icon, $suggestion])
                    <button type="button" class="undc-assistant-suggestion" data-assistant-suggestion><i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg></i><span>{{ $suggestion }}</span></button>
                    @endforeach
                </div>
            </div>
        </div>

        <form class="undc-assistant-form" data-assistant-form>
            <div class="undc-assistant-composer">
                <textarea id="undcAssistantInput" name="message" rows="1" maxlength="4000" placeholder="Escribe tu consulta…" aria-label="Escribe tu consulta" required></textarea>
                <button type="submit" aria-label="Enviar mensaje" data-assistant-send>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                </button>
            </div>
        </form>
    </section>
</aside>
