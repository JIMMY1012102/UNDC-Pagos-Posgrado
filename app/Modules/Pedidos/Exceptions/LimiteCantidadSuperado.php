<?php

namespace App\Modules\Pedidos\Exceptions;

use RuntimeException;

final class LimiteCantidadSuperado extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('QUANTITY_LIMIT');
    }
}
