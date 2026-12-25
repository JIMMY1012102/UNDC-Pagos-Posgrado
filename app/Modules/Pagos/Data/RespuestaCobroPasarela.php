<?php

namespace App\Modules\Pagos\Data;

use App\Modules\Pagos\Enums\EstadoCobroPasarela;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Respuesta oficial de la pasarela sobre un cobro
 * Archivo: RespuestaCobroPasarela.php
 * ──────────────────────────────────────────────────────────────────────
 * Resultado de consultar a la pasarela, servidor a servidor, cómo quedó un cobro.
 * Es la ÚNICA fuente de verdad para dar un pedido por pagado.
 * - status               → estado traducido a nuestro idioma (EstadoCobroPasarela).
 * - rawProviderState     → estado tal como lo escribió la pasarela (AUTORIZADO, DENEGADO...).
 * - transactionReference → número de transacción de la pasarela.
 * - amountCents/currency → monto y moneda que la pasarela dice haber cobrado.
 * - responseDigest       → huella de la respuesta, como evidencia sin guardarla entera.
 */
final readonly class RespuestaCobroPasarela
{
    public function __construct(
        public EstadoCobroPasarela $status,
        public string $rawProviderState,
        public ?string $transactionReference,
        public ?int $amountCents,
        public ?string $currency,
        public string $responseDigest,
    ) {}
}
