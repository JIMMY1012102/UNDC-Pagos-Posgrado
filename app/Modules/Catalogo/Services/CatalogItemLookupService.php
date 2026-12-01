<?php

namespace App\Modules\Catalogo\Services;

use App\Modules\Catalogo\Contracts\CatalogItemLookup;

final class CatalogItemLookupService implements CatalogItemLookup
{
    // Este recorrido no empieza en CatalogController: CartService pregunta por disponibilidad.
    // Se inyecta OrderQuoteService para que Pedidos use exactamente la misma regla de precio.
    public function __construct(private readonly OrderQuoteService $prices) {}

    // Cuando CartService revisa un concepto, se intenta cotizar una unidad.
    // Una cotización válida significa disponible; null significa que no se debe agregar al carrito.
    public function isAvailable(int $catalogItemId): bool
    {
        return $this->prices->line($catalogItemId, 1) !== null;
    }
}
