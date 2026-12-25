<?php

namespace App\Modules\Asistente\Services;

use App\Modules\Asistente\Contracts\GeneradorRespuestasIA;
use App\Modules\Asistente\Exceptions\AsistenteNoDisponible;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Pide la respuesta a Gemini, con el catálogo y la guía como contexto. */
final class PedirRespuestaGemini implements GeneradorRespuestasIA
{
    public function __construct(
        private readonly ResumirCatalogoParaIA $context,
        private readonly LeerGuiaDeUsoParaIA $guide,
    ) {
    }

    public function generarRespuesta(string $message): string
    {
        $apiKey = config('services.gemini.api_key');
        $primaryModel = config('services.gemini.model');

        if (! is_string($apiKey) || trim($apiKey) === '' || ! is_string($primaryModel) || trim($primaryModel) === '') {
            throw new AsistenteNoDisponible('El asistente no está configurado todavía. Inténtalo más tarde.');
        }

        $configuredFallbacks = config('services.gemini.fallback_models', []);
        $models = array_merge(
            [$primaryModel],
            is_array($configuredFallbacks) ? $configuredFallbacks : [],
            [config('services.gemini.fallback_model')],
        );

        $models = array_values(array_unique(array_filter(
            array_map(static fn ($model): string => is_string($model) ? trim($model) : '', $models),
            static fn (string $model): bool => $model !== '',
        )));

        $catalog = $this->context->resumirCatalogo();
        $system = InstruccionesParaIA::SYSTEM.($catalog === ''
            ? ' No tienes datos del catálogo en este momento: no des importes ni códigos.'
            : "\n\nCatálogo vigente (código · nombre · importe de referencia · categoría · oficina):\n".$catalog);

        $guide = $this->guide->leerGuia();
        $system .= $guide === ''
            ? ' No tienes la guía de uso de la página en este momento: si preguntan cómo usarla, di que no tienes esa información.'
            : "\n\nGUÍA DE USO DE LA PÁGINA:\n".$guide;

        foreach ($models as $model) {
            $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/'
                .rawurlencode($model).':generateContent';

            try {
                $response = Http::acceptJson()
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->timeout(20)
                    ->post($endpoint, [
                        'systemInstruction' => ['parts' => [['text' => $system]]],
                        'generationConfig' => ['temperature' => 0.2],
                        'contents' => [[
                            'role' => 'user',
                            'parts' => [['text' => $message]],
                        ]],
                    ]);
            } catch (ConnectionException) {
                // Todos los modelos usan el mismo servicio remoto: si el servidor
                // no puede conectarse, cambiar de modelo solo repetiría el timeout.
                throw new AsistenteNoDisponible(
                    'No se pudo conectar con el servicio del asistente. Comprueba la conexión e inténtalo nuevamente.',
                );
            }

            // Un modelo alternativo puede atender la solicitud si el principal
            // no existe en este proyecto, está limitado o su servicio está caído.
            // Los errores de autenticación y de solicitud no se corrigen cambiando
            // de modelo, por lo que se devuelven sin consumir los respaldos.
            if (in_array($response->status(), [404, 408, 429], true) || $response->serverError()) {
                continue;
            }

            if (! $response->successful()) {
                throw new AsistenteNoDisponible(
                    'El asistente no está disponible en este momento. Inténtalo nuevamente más tarde.',
                );
            }

            $answer = data_get($response->json(), 'candidates.0.content.parts.0.text');

            if (is_string($answer) && trim($answer) !== '') {
                return trim($answer);
            }
        }

        throw new AsistenteNoDisponible(
            'El asistente no está disponible en este momento. Inténtalo nuevamente más tarde.',
        );
    }
}
