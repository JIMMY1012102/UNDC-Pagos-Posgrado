<?php

namespace App\Modules\Pagos\Contracts;

use Illuminate\Database\Query\Builder;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Semáforo de pagos de un pedido (contrato)
 * Archivo: OrderPaymentStatus.php
 * ──────────────────────────────────────────────────────────────────────
 * Otros módulos (como Pedidos) preguntan aquí si un pedido tiene pagos en juego,
 * sin conocer las tablas de Pagos. Sirve para decidir si un pedido se puede
 * modificar o dejar vencer. La respuesta la da OrderPaymentGuard.
 */
interface OrderPaymentStatus
{
    // De una lista de pedidos, ¿cuáles tienen cualquier rastro de pago?
    public function blockedOrderIds(array $ids): array;

    // De una lista de pedidos, ¿cuáles tienen un pago sin resolver o ya aplicado?
    public function unresolvedOrderIds(array $ids): array;

    // ¿Se puede cambiar este pedido? Solo si nunca se intentó pagar.
    public function canModify(int $orderId): bool;

    // ¿Este pedido tiene un pago pendiente de resolver?
    public function hasUnresolvedPayment(int $orderId): bool;

    // Quita de una consulta los pedidos con pagos en juego (para no dejarlos vencer).
    public function excludeOrdersWithUnresolvedPayments(Builder $orders): Builder;
}
