<?php

namespace App\Modules\Catalogo\Services;

final class PricingPolicy
{
    // Es un paso compartido al final de las respuestas de catálogo y Pedidos:
    // ambos consultan aquí el mismo estado de precios y checkout.
    public static function status(): array
    {
        // El estado vuelve al servicio que lo solicitó y luego se incluye en su respuesta.
        // checkout_enabled solo informa si está habilitado; esta clase no procesa ni confirma pagos.
        return ['pricing_status' => 'official', 'checkout_enabled' => (bool) config('payments.payme_enabled', false)];
    }
}
