<?php

namespace App\Modules\Catalogo\Services;

use App\Modules\Catalogo\Contracts\DisponibilidadConcepto;

/** Dice si un concepto se puede pedir: debe estar publicado y tener precio válido. */
final class VerificarConceptoDisponible implements DisponibilidadConcepto
{
    public function __construct(private readonly CalcularPrecioOficialConcepto $prices) {}

    public function sePuedePedir(int $catalogItemId): bool
    {
        return $this->prices->calcularPrecioDeConcepto($catalogItemId, 1) !== null;
    }
}
