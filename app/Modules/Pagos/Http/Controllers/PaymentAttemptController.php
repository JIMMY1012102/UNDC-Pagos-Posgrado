<?php

namespace App\Modules\Pagos\Http\Controllers;

use App\Modules\Pagos\Exceptions\PaymentGatewayUnavailable;
use App\Modules\Pagos\Exceptions\PaymentNotAllowed;
use App\Modules\Pagos\Exceptions\PaymentsDisabled;
use App\Modules\Pagos\Services\StartPaymentAttemptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        } catch (PaymentsDisabled|PaymentGatewayUnavailable $e) {
            return response()->json(['message' => $e->getMessage()], 503)
                ->header('Cache-Control', 'no-store');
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
