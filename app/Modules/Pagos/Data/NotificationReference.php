<?php

namespace App\Modules\Pagos\Data;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Resumen del aviso de pago
 * Archivo: NotificationReference.php
 * ──────────────────────────────────────────────────────────────────────
 * Cuando Pay-me envía un aviso, el conector lo lee y lo reduce a estos datos:
 * - eventKey             → huella única del aviso, para no procesarlo dos veces.
 * - sessionReference     → número de operación con el que abrimos el pago.
 * - signatureValid       → si la firma digital demuestra que el aviso es de Pay-me.
 * - transactionReference → número de transacción de Pay-me (sirve para consultarla).
 * Ojo: este resumen NO dice si el pago se aprobó; eso solo lo confirma la consulta.
 */
final readonly class NotificationReference
{
    public function __construct(
        public string $eventKey,
        public ?string $sessionReference,
        public bool $signatureValid,
        public ?string $transactionReference = null,
    ) {}
}
