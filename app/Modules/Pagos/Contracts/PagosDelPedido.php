<?php

namespace App\Modules\Pagos\Contracts;

use Illuminate\Database\Query\Builder;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Semáforo de pagos de un pedido (contrato)
 * Archivo: PagosDelPedido.php
 * ──────────────────────────────────────────────────────────────────────
 * Otros módulos (como Pedidos) preguntan aquí si un pedido tiene pagos en juego,
 * sin conocer las tablas de Pagos. Sirve para decidir si un pedido se puede
 * modificar o dejar vencer. La respuesta la da BuscarPagosDelPedido.
 */
interface PagosDelPedido
{
    // De una lista de pedidos, ¿cuáles tienen cualquier rastro de pago?
    public function listarPedidosConAlgunPago(array $idsPedidos): array;

    // De una lista de pedidos, ¿cuáles tienen un pago sin resolver o ya aplicado?
    public function listarPedidosConPagoSinResolver(array $idsPedidos): array;

    // ¿Se puede cambiar este pedido? Solo si nunca se intentó pagar.
    public function sePuedeModificar(int $idPedido): bool;

    // ¿Este pedido tiene un pago pendiente de resolver?
    public function tienePagoSinResolver(int $idPedido): bool;

    // Quita de una consulta los pedidos con pagos en juego (para no dejarlos vencer).
    public function excluirPedidosConPagoSinResolver(Builder $pedidos): Builder;
}
