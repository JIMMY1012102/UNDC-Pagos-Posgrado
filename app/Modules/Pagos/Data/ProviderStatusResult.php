<?php

namespace App\Modules\Pagos\Data;

use App\Modules\Pagos\Enums\TransactionStatus;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Respuesta oficial de Pay-me sobre un cobro
 * Archivo: ProviderStatusResult.php
 * ──────────────────────────────────────────────────────────────────────
 * Resultado de consultar a Pay-me, servidor a servidor, cómo quedó un cobro.
 * Es la ÚNICA fuente de verdad para dar un pedido por pagado.
 * - status               → estado traducido a nuestro idioma (TransactionStatus).
 * - rawProviderState     → estado tal como lo escribió Pay-me (AUTORIZADO, DENEGADO...).
 * - transactionReference → número de transacción de Pay-me.
 * - amountCents/currency → monto y moneda que Pay-me dice haber cobrado.
 * - responseDigest       → huella de la respuesta, como evidencia sin guardarla entera.
 */
final readonly class ProviderStatusResult
{
    public function __construct(
        public TransactionStatus $status,
        public string $rawProviderState,
        public ?string $transactionReference,
        public ?int $amountCents,
        public ?string $currency,
        public string $responseDigest,
    ) {}
}
