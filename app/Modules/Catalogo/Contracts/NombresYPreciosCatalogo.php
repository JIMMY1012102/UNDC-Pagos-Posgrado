<?php

namespace App\Modules\Catalogo\Contracts;

use Illuminate\Support\Collection;

/** Contrato: entrega nombres y precios de conceptos, y si el cobro en línea está encendido. */
interface NombresYPreciosCatalogo
{
    public function referencesFor(array $ids): Collection;

    public function pricingStatus(): array;
}
