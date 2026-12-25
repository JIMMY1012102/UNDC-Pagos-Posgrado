<?php

namespace App\Modules\Pedidos\Exceptions;

use RuntimeException;

/** Error: se superó la cantidad permitida de un mismo concepto. */
final class LimiteCantidadSuperado extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('QUANTITY_LIMIT');
    }
}
