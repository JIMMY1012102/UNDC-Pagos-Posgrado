<?php

namespace App\Modules\Pagos\Data;

use App\Modules\Pagos\Enums\TransactionStatus;

final readonly class ProviderStatusResult
{
    public function __construct(
        public TransactionStatus $status,
        public string $rawProviderState,
        public ?string $transactionReference,
        public ?int $amountCents,
        public ?string $currency,
        public string $responseDigest,
    ) {}
}
