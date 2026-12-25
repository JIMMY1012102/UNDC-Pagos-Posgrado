<?php

namespace App\Modules\Asistente\Contracts;

/** Contrato: lo que debe saber hacer cualquier conexión con la IA del asistente. */
interface GeneradorRespuestasIA
{
    public function generarRespuesta(string $message): string;
}
