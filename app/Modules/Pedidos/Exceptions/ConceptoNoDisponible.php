<?php

namespace App\Modules\Pedidos\Exceptions;

use RuntimeException;

/** Error: el concepto no se puede agregar al carrito. */
final class ConceptoNoDisponible extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('CATALOG_ITEM_UNAVAILABLE');
    }
}
