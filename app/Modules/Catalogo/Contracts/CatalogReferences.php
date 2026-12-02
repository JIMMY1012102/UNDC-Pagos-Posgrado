<?php

namespace App\Modules\Catalogo\Contracts;

use Illuminate\Support\Collection;

interface CatalogReferences
{
    public function referencesFor(array $ids): Collection;

    public function pricingStatus(): array;
}
