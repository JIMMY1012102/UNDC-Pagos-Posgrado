<?php

namespace App\Modules\Pagos\Enums;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Estados de un cobro (según la pasarela)
 * Archivo: EstadoCobroPasarela.php
 * ──────────────────────────────────────────────────────────────────────
 * Cada pasarela tiene sus propias palabras (Culqi dice AUTORIZADO, DENEGADO...).
 * Aquí está nuestro «idioma común», para que el resto del sistema no dependa de ellas.
 * - authorized / settled → cobro aprobado: el pedido se puede dar por pagado.
 * - pending_verification → todavía en proceso.
 * - declined, expired, cancelled, reversed, invalid → no hubo pago (o se devolvió).
 * - uncertain → no reconocemos el estado: se trata con cuidado y no se acredita.
 */
enum EstadoCobroPasarela: string
{
    case PendingVerification = 'pending_verification';
    case Authorized = 'authorized';
    case Settled = 'settled';
    case Declined = 'declined';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Reversed = 'reversed';
    case Invalid = 'invalid';
    case Uncertain = 'uncertain';

    // ¿Este estado permite marcar el pedido como pagado?
    public function estaCobrado(): bool
    {
        return in_array($this, [self::Authorized, self::Settled], true);
    }

    // ¿El cobro ya terminó sin dinero a favor? (rechazado, vencido, anulado, devuelto o inválido)
    public function esEstadoFinal(): bool
    {
        return in_array($this, [
            self::Declined,
            self::Expired,
            self::Cancelled,
            self::Reversed,
            self::Invalid,
        ], true);
    }

    // Los mismos estados finales, como texto, para usarlos en consultas a la base de datos.
    /** @return list<string> */
    public static function listarEstadosFinales(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            [self::Declined, self::Expired, self::Cancelled, self::Reversed, self::Invalid],
        );
    }
}
