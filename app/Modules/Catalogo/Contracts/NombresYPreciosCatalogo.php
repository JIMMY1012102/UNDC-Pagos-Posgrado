<?php

namespace App\Modules\Catalogo\Contracts;

use Illuminate\Support\Collection;

interface NombresYPreciosCatalogo
{
    public function referencesFor(array $ids): Collection;

    public function pricingStatus(): array;
}
