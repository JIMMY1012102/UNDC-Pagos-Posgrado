<?php

namespace App\Modules\Catalogo\Services;

/** Dice si el cobro en línea está encendido. No calcula precios. */
final class EstadoCobroEnLinea
{
    public static function consultarSiCobroEnLineaEstaActivo(): array
    {
        return ['pricing_status' => 'official', 'checkout_enabled' => (bool) config('payments.culqi_enabled', false)];
    }
}
