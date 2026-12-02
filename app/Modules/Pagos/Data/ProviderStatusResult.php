<?php

namespace App\Modules\Pagos\Data;

final readonly class ProviderStatusResult
{
    public function __construct(
        public string $providerState,
        public ?string $transactionReference,
        public ?int $amountCents,
        public ?string $currency,
        public string $responseDigest,
    ) {}
}
