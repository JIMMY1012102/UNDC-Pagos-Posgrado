<?php

namespace App\Support;

/**
 * Interruptor de pasarela de pago (PAYMENT_PROVIDER: payme o culqi).
 * Se calcula en el momento de la consulta a partir de la configuración, de modo que
 * `payments.payme_enabled` / `payments.culqi_enabled` siguen mandando como siempre.
 * Con el proveedor vacío o desconocido se comporta exactamente como antes (Pay-me).
 */
final class PaymentProvider
{
    /** Proveedor activo: «payme» (por defecto) o «culqi». */
    public static function active(): string
    {
        return config('payments.provider') === 'culqi' ? 'culqi' : 'payme';
    }

    /** ¿El cobro en línea está habilitado para el proveedor activo? */
    public static function enabled(): bool
    {
        return self::active() === 'culqi'
            ? (bool) config('payments.culqi_enabled', false)
            : (bool) config('payments.payme_enabled', false);
    }
}
