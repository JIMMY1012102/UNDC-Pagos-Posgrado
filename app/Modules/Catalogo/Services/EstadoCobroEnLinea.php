<?php

namespace App\Modules\Catalogo\Services;

final class EstadoCobroEnLinea
{
    public static function status(): array
    {
        return ['pricing_status' => 'official', 'checkout_enabled' => (bool) config('payments.culqi_enabled', false)];
    }
}
