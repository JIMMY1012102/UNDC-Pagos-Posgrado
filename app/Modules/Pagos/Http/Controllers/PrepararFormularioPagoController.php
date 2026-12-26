<?php

namespace App\Modules\Pagos\Http\Controllers;

use App\Modules\Pagos\Exceptions\PasarelaNoDisponible;
use App\Modules\Pagos\Exceptions\PedidoNoSePuedePagar;
use App\Modules\Pagos\Exceptions\CobroEnLineaApagado;
use App\Modules\Pagos\Services\PrepararFormularioPago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Botón «Pagar»: inicio del cobro
 * Archivo: PrepararFormularioPagoController.php
 * ──────────────────────────────────────────────────────────────────────
 * Es la «cajera»: atiende cuando el comprador pulsa «Pagar» en un pedido.
 * No decide nada; le pasa el encargo al supervisor (PrepararFormularioPago)
 * y traduce su respuesta para el navegador:
 * - 201 → primera vez: se creó un intento y se entrega el formulario de Culqi.
 * - 200 → volvió sin haber pagado: se reutiliza el mismo intento y el mismo formulario.
 * - 409 → hay un pago en revisión (quizá ya se cobró): no se abre otro cobro.
 * - 503 → el cobro con Culqi está apagado o no se pudo preparar el formulario.
 * - 404 / 422 → el pedido no es de este comprador o le faltan datos.
 * El cobro real (pasar la tarjeta y entregar el token) es la ruta 1b: CrearCargoEnCulqiController.
 */
final class PrepararFormularioPagoController
{
    public function prepararFormulario(Request $request, string $codigoPedido, PrepararFormularioPago $prepararFormularioPago): JsonResponse
    {
        try {
            $intentoPreparado = $prepararFormularioPago->prepararFormulario((int) $request->user()->getAuthIdentifier(), $codigoPedido);

            return response()->json([
                'data' => [
                    'attempt_id' => $intentoPreparado['attempt_id'],
                    'reused' => $intentoPreparado['reused'],
                    'checkout' => $intentoPreparado['checkout'],
                ],
            ], $intentoPreparado['reused'] ? 200 : 201)->header('Cache-Control', 'no-store');
        // Cobro apagado o formulario imposible de preparar: «servicio no disponible».
        } catch (CobroEnLineaApagado|PasarelaNoDisponible $e) {
            return response()->json(['message' => $e->getMessage()], 503)
                ->header('Cache-Control', 'no-store');
        // El pedido no se puede pagar: se traduce el motivo a un código HTTP (payment_in_progress → 409).
        } catch (PedidoNoSePuedePagar $e) {
            $codigoHttp = match ($e->motivo) {
                'order_not_found' => 404,
                'buyer_snapshot_incomplete' => 422,
                default => 409,
            };

            return response()->json([
                'message' => 'No se puede iniciar el pago de este pedido.',
                'reason' => $e->motivo,
            ], $codigoHttp)->header('Cache-Control', 'no-store');
        }
    }
}
