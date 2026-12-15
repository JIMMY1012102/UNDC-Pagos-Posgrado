<?php

namespace App\Modules\Pagos\Data;

final readonly class PaymentSessionRequest
{
    /** @param array{names:string, surnames:string, email:string, phone_country_code:string, phone:string, address_line_1:string, address_line_2:?string, city:string, region:string, country:string} $buyer */
    public function __construct(
        public string $orderCode,
        public string $attemptKey,
        public int $amountCents,
        public string $currency,
        public array $buyer,
    ) {}
}
