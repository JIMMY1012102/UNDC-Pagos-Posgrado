<?php

namespace App\Modules\Pagos\Data;

final readonly class NotificationReference
{
    public function __construct(
        public string $eventKey,
        public ?string $sessionReference,
        public bool $signatureValid,
        public ?string $transactionReference = null,
    ) {}
}
