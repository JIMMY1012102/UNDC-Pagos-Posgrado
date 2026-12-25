<?php

namespace App\Modules\Pagos\Enums;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Tipos de problema que revisa Tesorería
 * Archivo: TipoIncidenciaPago.php
 * ──────────────────────────────────────────────────────────────────────
 * Cuando un pago no encaja, no se acredita solo: se abre una incidencia.
 * - duplicate_charge → el pedido ya estaba pagado y llegó otro cobro.
 * - uncertain        → no se pudo saber si el cobro se hizo.
 * - mismatch         → el monto o la moneda no coinciden con el pedido.
 * - late_payment     → se pagó cuando el pedido ya había vencido o cambiado.
 */
enum TipoIncidenciaPago: string
{
    case DuplicateCharge = 'duplicate_charge';
    case Uncertain = 'uncertain';
    case Mismatch = 'mismatch';
    case LatePayment = 'late_payment';
}
