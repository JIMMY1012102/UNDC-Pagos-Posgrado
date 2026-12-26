<?php

namespace App\Modules\Tesoreria\Queries;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Lectura para Tesorería: sin escrituras y sin datos personales del comprador. */
final class ListarPedidosYPagosTesoreria
{
    private const LIMIT = 50;

    public function listarPedidosPorEstado(string $estado): Collection
    {
        return DB::table('tienda_pedidos')
            ->where('estado', $estado)
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get(['id', 'codigo', 'estado', 'moneda', 'monto_total', 'vence_en', 'pagado_en', 'created_at']);
    }

    public function listarPagosAcreditados(): Collection
    {
        return DB::table('tienda_transacciones_pago as t')
            ->join('tienda_pagos_aplicados_pedidos as a', 'a.transaccion_pago_id', '=', 't.id')
            ->join('tienda_pedidos as p', 'p.id', '=', 'a.pedido_id')
            ->orderByDesc('a.aplicado_en')
            ->limit(self::LIMIT)
            ->get(['p.codigo', 't.proveedor', 't.referencia_transaccion_proveedor', 't.estado', 't.monto', 't.moneda', 't.verificado_en', 'a.aplicado_en']);
    }
}
