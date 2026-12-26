<?php

namespace App\Modules\Catalogo\Contracts;

use Illuminate\Support\Collection;

/** Contrato: calcula precios de conceptos con importes oficiales del servidor. */
interface PreciosOficiales
{
    public function calcularPrecioDeConcepto(int $idConcepto, int $cantidad): ?array;

    public function calcularPreciosPorIds(array $idsConceptos, int $cantidad = 1): array;

    public function calcularPreciosDePublicaciones(Collection $conceptos, int $cantidad = 1): array;
}
