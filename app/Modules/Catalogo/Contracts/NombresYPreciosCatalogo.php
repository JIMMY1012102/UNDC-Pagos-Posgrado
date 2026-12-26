<?php

namespace App\Modules\Catalogo\Contracts;

use Illuminate\Support\Collection;

/** Contrato: entrega nombres y precios de conceptos, y si el cobro en línea está encendido. */
interface NombresYPreciosCatalogo
{
    public function buscarNombresYPrecios(array $idsConceptos): Collection;

    public function consultarSiCobroEnLineaEstaActivo(): array;
}
