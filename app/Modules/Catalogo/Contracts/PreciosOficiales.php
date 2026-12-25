<?php

namespace App\Modules\Catalogo\Contracts;

use Illuminate\Support\Collection;

/** Contrato: calcula precios de conceptos con importes oficiales del servidor. */
interface PreciosOficiales
{
    public function line(int $id, int $quantity): ?array;

    public function lines(array $ids, int $quantity = 1): array;

    public function linesForItems(Collection $items, int $quantity = 1): array;
}
