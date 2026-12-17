<?php

namespace App\Modules\Catalogo\Services;

final class PricingPolicy
{
    public static function status(): array
    {
        return ['pricing_status' => 'official', 'checkout_enabled' => \App\Support\PaymentProvider::enabled()];
    }
}
