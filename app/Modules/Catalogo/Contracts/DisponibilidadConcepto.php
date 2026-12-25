<?php

namespace App\Modules\Catalogo\Contracts;

/** Public read-only capability: Pedidos should not join legacy tables itself. */
interface DisponibilidadConcepto
{
    public function isAvailable(int $catalogItemId): bool;
}
