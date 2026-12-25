<?php

namespace App\Modules\Catalogo\Contracts;

use Illuminate\Support\Collection;

/** Contrato: calcula precios de conceptos con importes oficiales del servidor. */
interface PreciosOficiales
{
    public function calcularPrecioDeConcepto(int $id, int $quantity): ?array;

    public function calcularPreciosPorIds(array $ids, int $quantity = 1): array;

    public function calcularPreciosDePublicaciones(Collection $items, int $quantity = 1): array;
}
