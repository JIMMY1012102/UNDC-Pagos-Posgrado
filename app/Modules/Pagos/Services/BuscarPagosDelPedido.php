<?php

namespace App\Modules\Pagos\Services;

use App\Modules\Pagos\Contracts\PagosDelPedido;
use App\Modules\Pagos\Enums\EstadoIntentoPago;
use App\Modules\Pagos\Enums\EstadoCobroPasarela;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Semáforo de pagos de un pedido
 * Archivo: BuscarPagosDelPedido.php
 * ──────────────────────────────────────────────────────────────────────
 * Responde a otros módulos si un pedido tiene pagos en juego, mirando tres tablas:
 * intentos de pago, transacciones y pagos aplicados.
 * Regla de oro: si hay un estado que no conocemos, se trata como «sin resolver».
 * Así nunca se deja vencer ni se modifica un pedido que quizá ya se cobró.
 */
final class BuscarPagosDelPedido implements PagosDelPedido
{
    // Pedidos con cualquier rastro de pago, aunque ya haya terminado.
    public function listarPedidosConAlgunPago(array $idsPedidos): array
    {
        $idsConAlgunPago = [];
        foreach (['tienda_intentos_pago', 'tienda_transacciones_pago', 'tienda_pagos_aplicados_pedidos'] as $tabla) {
            $idsConAlgunPago = array_merge($idsConAlgunPago, DB::table($tabla)->whereIn('pedido_id', $idsPedidos)->distinct()->pluck('pedido_id')->all());
        }
        return array_unique($idsConAlgunPago);
    }

    /** Pedidos de la lista con un intento o cobro sin terminar, o con un pago ya aplicado. */
    public function listarPedidosConPagoSinResolver(array $idsPedidos): array
    {
        if ($idsPedidos === []) return [];
        $idsConPagoSinResolver = DB::table('tienda_intentos_pago')->whereIn('pedido_id', $idsPedidos)
            ->whereNotIn('estado', EstadoIntentoPago::listarEstadosFinales())->distinct()->pluck('pedido_id')->all();
        $idsConPagoSinResolver = array_merge($idsConPagoSinResolver, DB::table('tienda_transacciones_pago')->whereIn('pedido_id', $idsPedidos)
            ->whereNotIn('estado', EstadoCobroPasarela::listarEstadosFinales())->distinct()->pluck('pedido_id')->all());
        $idsConPagoSinResolver = array_merge($idsConPagoSinResolver, DB::table('tienda_pagos_aplicados_pedidos')
            ->whereIn('pedido_id', $idsPedidos)->distinct()->pluck('pedido_id')->all());
        return array_values(array_unique($idsConPagoSinResolver));
    }

    /** Un pedido solo se puede modificar si nunca se intentó pagar: cualquier rastro de pago lo bloquea. */
    public function sePuedeModificar(int $idPedido): bool
    {
        foreach (['tienda_intentos_pago', 'tienda_transacciones_pago', 'tienda_pagos_aplicados_pedidos'] as $tabla) {
            if (DB::table($tabla)->where('pedido_id', $idPedido)->exists()) {
                return false;
            }
        }

        return true;
    }


    /** Un pedido pendiente con un pago sin resolver se muestra «en revisión», no como vencido. */
    public function tienePagoSinResolver(int $idPedido): bool
    {
        if (DB::table('tienda_intentos_pago')->where('pedido_id', $idPedido)
            ->whereNotIn('estado', EstadoIntentoPago::listarEstadosFinales())->exists()) {
            return true;
        }

        if (DB::table('tienda_transacciones_pago')->where('pedido_id', $idPedido)
            ->whereNotIn('estado', EstadoCobroPasarela::listarEstadosFinales())->exists()) {
            return true;
        }

        return DB::table('tienda_pagos_aplicados_pedidos')->where('pedido_id', $idPedido)->exists();
    }

    /**
     * Quita de la consulta los pedidos con pagos en juego, para que no venzan.
     * Los estados desconocidos se tratan a propósito como «sin resolver»:
     * solo un estado final conocido permite que un pedido sin pagar venza.
     */
    public function excluirPedidosConPagoSinResolver(Builder $pedidos): Builder
    {
        return $pedidos
            ->whereNotExists(function (Builder $query): void {
                $query->selectRaw('1')->from('tienda_intentos_pago')
                    ->whereColumn('tienda_intentos_pago.pedido_id', 'tienda_pedidos.id')
                    ->whereNotIn('tienda_intentos_pago.estado', EstadoIntentoPago::listarEstadosFinales());
            })
            ->whereNotExists(function (Builder $query): void {
                $query->selectRaw('1')->from('tienda_transacciones_pago')
                    ->whereColumn('tienda_transacciones_pago.pedido_id', 'tienda_pedidos.id')
                    ->whereNotIn('tienda_transacciones_pago.estado', EstadoCobroPasarela::listarEstadosFinales());
            })
            ->whereNotExists(function (Builder $query): void {
                $query->selectRaw('1')->from('tienda_pagos_aplicados_pedidos')
                    ->whereColumn('tienda_pagos_aplicados_pedidos.pedido_id', 'tienda_pedidos.id');
            });
    }
}
