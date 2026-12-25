<?php

namespace App\Modules\Catalogo\Services;

use App\Modules\Catalogo\Contracts\DisponibilidadConcepto;

final class VerificarConceptoDisponible implements DisponibilidadConcepto
{
    public function __construct(private readonly CalcularPrecioOficialConcepto $prices) {}

    public function isAvailable(int $catalogItemId): bool
    {
        return $this->prices->line($catalogItemId, 1) !== null;
    }
}
