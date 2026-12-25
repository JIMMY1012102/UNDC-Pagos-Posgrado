<?php

namespace App\Modules\Asistente\Exceptions;

use RuntimeException;

/** Error: la IA del asistente no está configurada o no responde. */
final class AsistenteNoDisponible extends RuntimeException
{
}
