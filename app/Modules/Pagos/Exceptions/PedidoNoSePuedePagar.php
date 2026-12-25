<?php

namespace App\Modules\Pagos\Exceptions;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Pago no permitido para este pedido
 * Archivo: PedidoNoSePuedePagar.php
 * ──────────────────────────────────────────────────────────────────────
 * Error que explica por qué un pedido no se puede pagar ahora.
 * $reason guarda el motivo en palabras clave, por ejemplo:
 * - order_not_found           → el pedido no existe o no es del comprador.
 * - order_not_payable         → ya está pagado, vencido o no está pendiente.
 * - buyer_snapshot_incomplete → faltan datos del comprador.
 * - payment_in_progress       → ya hay un pago en curso para ese pedido.
 */
final class PedidoNoSePuedePagar extends \RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
