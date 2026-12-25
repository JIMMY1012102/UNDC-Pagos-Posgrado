<?php

namespace App\Modules\Pagos\Exceptions;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Cobro en línea apagado
 * Archivo: CobroEnLineaApagado.php
 * ──────────────────────────────────────────────────────────────────────
 * Error que se lanza si alguien intenta pagar mientras el cobro en línea
 * está desactivado (CULQI_ENABLED=false o faltan credenciales).
 */
final class CobroEnLineaApagado extends \RuntimeException {}
