<?php

namespace App\Modules\Asistente\Services;

use App\Modules\Asistente\Contracts\GeneradorRespuestasIA;

/** Devuelve la respuesta a un mensaje del chat. */
final class ResponderMensajeAsistente
{
    public function __construct(private readonly GeneradorRespuestasIA $provider)
    {
    }

    public function responderMensaje(string $message): string
    {
        return $this->provider->generarRespuesta($message);
    }
}
