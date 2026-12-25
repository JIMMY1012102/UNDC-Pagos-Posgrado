<?php

namespace App\Modules\Asistente\Services;

use App\Modules\Asistente\Contracts\GeneradorRespuestasIA;

final class ResponderMensajeAsistente
{
    public function __construct(private readonly GeneradorRespuestasIA $provider)
    {
    }

    public function reply(string $message): string
    {
        return $this->provider->generate($message);
    }
}
