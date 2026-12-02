<?php

namespace App\Modules\Pagos\Data;

final readonly class PaymentSession
{
    /** @param array<string, mixed> $checkoutData Datos no sensibles que el navegador necesita para abrir la pasarela. */
    public function __construct(public string $sessionReference, public array $checkoutData) {}
}
