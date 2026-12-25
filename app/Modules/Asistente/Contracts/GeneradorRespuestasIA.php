<?php

namespace App\Modules\Asistente\Contracts;

interface GeneradorRespuestasIA
{
    public function generate(string $message): string;
}
