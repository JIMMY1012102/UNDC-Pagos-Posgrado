<?php

namespace App\Modules\Catalogo\Services;

use App\Modules\Catalogo\Contracts\DisponibilidadConcepto;

/** Dice si un concepto se puede pedir: debe estar publicado y tener precio válido. */
final class VerificarConceptoDisponible implements DisponibilidadConcepto
{
    public function __construct(private readonly CalcularPrecioOficialConcepto $calcularPrecioOficialConcepto) {}

    public function sePuedePedir(int $idConcepto): bool
    {
        return $this->calcularPrecioOficialConcepto->calcularPrecioDeConcepto($idConcepto, 1) !== null;
    }
}
