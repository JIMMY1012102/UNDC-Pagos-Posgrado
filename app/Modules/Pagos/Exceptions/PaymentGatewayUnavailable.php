<?php

namespace App\Modules\Pagos\Exceptions;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Pasarela sin conexión
 * Archivo: PaymentGatewayUnavailable.php
 * ──────────────────────────────────────────────────────────────────────
 * Error que se lanza cuando no se puede hablar con la pasarela de pago:
 * no responde, falta configuración o devolvió algo inesperado.
 * El mensaje nunca incluye claves, tokens ni respuestas completas del proveedor.
 * Al comprador se le responde «servicio no disponible» (HTTP 503).
 */
final class PaymentGatewayUnavailable extends \RuntimeException {}
