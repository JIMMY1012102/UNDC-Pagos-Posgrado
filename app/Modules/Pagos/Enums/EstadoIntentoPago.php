<?php

namespace App\Modules\Pagos\Enums;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Estados de un intento de pago
 * Archivo: EstadoIntentoPago.php
 * ──────────────────────────────────────────────────────────────────────
 * Un «intento» es cada vez que el comprador abre el formulario para pagar un pedido.
 * Recorrido normal:
 *   initiated (formulario abierto) → pending_verification (esperando confirmación)
 *   → authorized (pagado) o declined / expired / cancelled / failed (no pagado).
 * «uncertain» significa que no sabemos qué pasó: nunca se da por terminado,
 * porque podría haber dinero cobrado de por medio.
 */
enum EstadoIntentoPago: string
{
    case Initiated = 'initiated';
    case PendingVerification = 'pending_verification';
    case Authorized = 'authorized';
    case Uncertain = 'uncertain';
    case Declined = 'declined';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Failed = 'failed';

    // ¿El intento ya terminó sin pago? Solo estos estados lo confirman.
    // «authorized» no está aquí porque un intento pagado se cierra por otro camino.
    public function esEstadoFinal(): bool
    {
        return in_array($this, [
            self::Declined,
            self::Expired,
            self::Cancelled,
            self::Failed,
        ], true);
    }

    // Los mismos estados finales, como texto, para usarlos en consultas a la base de datos.
    /** @return list<string> */
    public static function listarEstadosFinales(): array
    {
        return array_map(
            static fn (self $estado): string => $estado->value,
            [self::Declined, self::Expired, self::Cancelled, self::Failed],
        );
    }
}
