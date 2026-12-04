<aside class="undc-assistant" data-undc-assistant>
    <button class="undc-assistant-launcher" type="button" aria-label="Abrir asistente de ayuda" title="Abrir asistente de ayuda" aria-expanded="false" aria-controls="undcAssistantWindow">
        <span class="undc-assistant-launcher-art" aria-hidden="true">
            <img src="{{ asset('assets/asistente/mascota-undc.webp') }}" alt="" loading="lazy">
        </span>
    </button>

    <section class="undc-assistant-window" id="undcAssistantWindow" role="dialog" aria-labelledby="undcAssistantTitle" aria-describedby="undcAssistantDescription" hidden>
        <header class="undc-assistant-header">
            <span class="undc-assistant-avatar" aria-hidden="true"><img src="{{ asset('assets/asistente/mascota-undc.webp') }}" alt=""><i></i></span>
            <span class="undc-assistant-title"><strong id="undcAssistantTitle">OTIA</strong><small>Asistente de la Escuela de Posgrado · En línea</small></span>
            <button type="button" class="undc-assistant-close" data-assistant-close aria-label="Cerrar OTIA">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </header>

        <div class="undc-assistant-messages" data-assistant-messages role="log" aria-live="polite" aria-relevant="additions">
            <div class="undc-assistant-welcome">
                <span class="undc-assistant-welcome-art" aria-hidden="true"><img src="{{ asset('assets/asistente/mascota-undc.webp') }}" alt=""></span>
                <h3>¡Hola! Soy OTIA</h3>
                <p>Te ayudo a encontrar trámites, códigos e importes del catálogo de la Escuela de Posgrado.</p>
                <div class="undc-assistant-suggestions" role="group" aria-label="Preguntas sugeridas" data-assistant-suggestions>
                    @foreach ([
                        '¿Cuánto cuesta la inscripción al proyecto de tesis?',
                        '¿Qué pagos necesito para matricularme en la maestría?',
                        '¿Cómo obtengo mi constancia de pago?',
                        '¿Qué trámites de posgrado puedo pagar aquí?',
                    ] as $suggestion)
                    <button type="button" class="undc-assistant-suggestion" data-assistant-suggestion><span>{{ $suggestion }}</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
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
            <p class="undc-assistant-disclaimer" id="undcAssistantDescription">OTIA orienta con el catálogo UNDC; verifica los importes antes de pagar.</p>
        </form>
    </section>
</aside>
