<?php

namespace App\Modules\Asistente\Services;

use App\Modules\Asistente\Contracts\GeneradorRespuestasIA;
use App\Modules\Asistente\Exceptions\AsistenteNoDisponible;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;

/** Pide la respuesta al agente OTIA; si el agente no está configurado, la pide a Gemini. */
final class PedirRespuestaAgenteOtia implements GeneradorRespuestasIA
{
    public function __construct(private readonly PedirRespuestaGemini $pedirRespuestaGemini)
    {
    }

    public function generarRespuesta(string $mensaje): string
    {
        $url = rtrim((string) config('services.assistant_agent.url'), '/');
        $token = (string) config('services.assistant_agent.token');

        // Keep the current Gemini HTTP adapter working until the Python service
        // and its private shared token have been configured in this environment.
        if ($url === '' || trim($token) === '') {
            return $this->pedirRespuestaGemini->generarRespuesta($mensaje);
        }

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->timeout(75)
                ->post($url.'/messages', ['message' => $mensaje]);
        } catch (ConnectionException) {
            throw new AsistenteNoDisponible(
                'No se pudo conectar con el agente del asistente. Inténtalo nuevamente más tarde.',
            );
        }

        if (! $response->successful()) {
            throw new AsistenteNoDisponible(
                'El asistente no está disponible en este momento. Inténtalo nuevamente más tarde.',
            );
        }

        $respuestaIA = $response->json('answer');

        if (! is_string($respuestaIA) || trim($respuestaIA) === '') {
            throw new AsistenteNoDisponible('El asistente no pudo generar una respuesta válida.');
        }

        return trim($respuestaIA);
    }
}
