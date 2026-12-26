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
        private readonly ResumirCatalogoParaIA $resumirCatalogoParaIA,
        private readonly LeerGuiaDeUsoParaIA $leerGuiaDeUsoParaIA,
    ) {
    }

    public function generarRespuesta(string $mensaje): string
    {
        $apiKey = config('services.gemini.api_key');
        $modeloPrincipal = config('services.gemini.model');

        if (! is_string($apiKey) || trim($apiKey) === '' || ! is_string($modeloPrincipal) || trim($modeloPrincipal) === '') {
            throw new AsistenteNoDisponible('El asistente no está configurado todavía. Inténtalo más tarde.');
        }

        $modelosDeRespaldo = config('services.gemini.fallback_models', []);
        $modelos = array_merge(
            [$modeloPrincipal],
            is_array($modelosDeRespaldo) ? $modelosDeRespaldo : [],
            [config('services.gemini.fallback_model')],
        );

        $modelos = array_values(array_unique(array_filter(
            array_map(static fn ($modelo): string => is_string($modelo) ? trim($modelo) : '', $modelos),
            static fn (string $modelo): bool => $modelo !== '',
        )));

        $resumenCatalogo = $this->resumirCatalogoParaIA->resumirCatalogo();
        $instrucciones = InstruccionesParaIA::SYSTEM.($resumenCatalogo === ''
            ? ' No tienes datos del catálogo en este momento: no des importes ni códigos.'
            : "\n\nCatálogo vigente (código · nombre · importe de referencia · categoría · oficina):\n".$resumenCatalogo);

        $textoGuia = $this->leerGuiaDeUsoParaIA->leerGuia();
        $instrucciones .= $textoGuia === ''
            ? ' No tienes la guía de uso de la página en este momento: si preguntan cómo usarla, di que no tienes esa información.'
            : "\n\nGUÍA DE USO DE LA PÁGINA:\n".$textoGuia;

        foreach ($modelos as $modelo) {
            $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/'
                .rawurlencode($modelo).':generateContent';

            try {
                $response = Http::acceptJson()
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->timeout(20)
                    ->post($endpoint, [
                        'systemInstruction' => ['parts' => [['text' => $instrucciones]]],
                        'generationConfig' => ['temperature' => 0.2],
                        'contents' => [[
                            'role' => 'user',
                            'parts' => [['text' => $mensaje]],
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

            $respuestaIA = data_get($response->json(), 'candidates.0.content.parts.0.text');

            if (is_string($respuestaIA) && trim($respuestaIA) !== '') {
                return trim($respuestaIA);
            }
        }

        throw new AsistenteNoDisponible(
            'El asistente no está disponible en este momento. Inténtalo nuevamente más tarde.',
        );
    }
}
