<?php

namespace App\Modules\Pagos\Http\Controllers;

use App\Modules\Pagos\Exceptions\PaymentGatewayUnavailable;
use App\Modules\Pagos\Exceptions\PaymentNotAllowed;
use App\Modules\Pagos\Exceptions\PaymentsDisabled;
use App\Modules\Pagos\Services\StartPaymentAttemptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Botón «Pagar»: inicio del cobro
 * Archivo: PaymentAttemptController.php
 * ──────────────────────────────────────────────────────────────────────
 * Atiende cuando el comprador pulsa «Pagar» en un pedido.
 * Le pide a StartPaymentAttemptService que prepare el cobro y responde:
 * - 201 → se creó un intento nuevo y el formulario está listo.
 * - 200 → ya había un intento abierto y se reutiliza.
 * - 503 → el cobro está apagado o Pay-me no responde.
 * - 404 / 422 / 409 → el pedido no existe, faltan datos o no se puede pagar ahora.
 */
final class PaymentAttemptController
{
    public function store(Request $request, string $code, StartPaymentAttemptService $service): JsonResponse
    {
        try {
            $result = $service->start((int) $request->user()->getAuthIdentifier(), $code);

            return response()->json([
                'data' => [
                    'attempt_id' => $result['attempt_id'],
                    'reused' => $result['reused'],
                    'checkout' => $result['checkout'],
                ],
            ], $result['reused'] ? 200 : 201)->header('Cache-Control', 'no-store');
        // Cobro apagado o Pay-me sin conexión: «servicio no disponible».
        } catch (PaymentsDisabled|PaymentGatewayUnavailable $e) {
            return response()->json(['message' => $e->getMessage()], 503)
                ->header('Cache-Control', 'no-store');
        // El pedido no se puede pagar: se traduce el motivo a un código HTTP.
        } catch (PaymentNotAllowed $e) {
            $status = match ($e->reason) {
                'order_not_found' => 404,
                'buyer_snapshot_incomplete' => 422,
                default => 409,
            };

            return response()->json([
                'message' => 'No se puede iniciar el pago de este pedido.',
                'reason' => $e->reason,
            ], $status)->header('Cache-Control', 'no-store');
        }
    }
}
