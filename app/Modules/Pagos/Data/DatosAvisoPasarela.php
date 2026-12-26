<?php

namespace App\Modules\Pagos\Data;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Resumen del aviso de pago
 * Archivo: DatosAvisoPasarela.php
 * ──────────────────────────────────────────────────────────────────────
 * Cuando la pasarela envía un aviso, el conector lo lee y lo reduce a estos datos:
 * - claveAviso             → huella única del aviso, para no procesarlo dos veces.
 * - referenciaPago     → número de operación con el que abrimos el pago.
 * - firmaValida       → si la firma digital demuestra que el aviso es de la pasarela.
 * - referenciaTransaccion → número de transacción de la pasarela (sirve para consultarla).
 * Ojo: este resumen NO dice si el pago se aprobó; eso solo lo confirma la consulta.
 */
final readonly class DatosAvisoPasarela
{
    public function __construct(
        public string $claveAviso,
        public ?string $referenciaPago,
        public bool $firmaValida,
        public ?string $referenciaTransaccion = null,
    ) {}
}
