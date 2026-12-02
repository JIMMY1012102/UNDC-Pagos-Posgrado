<?php

namespace App\Modules\Pagos\Exceptions;

final class PaymentNotAllowed extends \RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
