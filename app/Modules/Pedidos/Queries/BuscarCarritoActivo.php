<?php

namespace App\Modules\Pedidos\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Consulta base para encontrar carritos activos que no han vencido. */
final class BuscarCarritoActivo
{
    public static function consultarCarritosActivos(): Builder
    {
        return DB::table('tienda_carritos')->where('estado', 'active')
            ->where(fn (Builder $query) => $query->whereNull('vence_en')->orWhere('vence_en', '>', now()));
    }
}
