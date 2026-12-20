<?php

namespace App\Modules\Pagos\Http\Controllers;

use App\Modules\Pagos\Contracts\PaymentGateway;
use App\Modules\Pagos\Services\ProcessPaymentNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Buzón de avisos de la pasarela
 * Archivo: PaymentNotificationController.php
 * ──────────────────────────────────────────────────────────────────────
 * Recibe los avisos de pago de la pasarela, de servidor a servidor.
 * Funciona como un recepcionista: abre el sobre, comprueba que el sello (la firma
 * digital) sea auténtico y lo pasa a ProcessPaymentNotificationService.
 * Reglas que respeta:
 * - Responde HTTP 200 solo a un aviso repetido; 202 en los demás casos.
 * - El aviso no basta para dar por pagado un pedido: siempre se confirma consultando.
 */
final class PaymentNotificationController
{
    public function store(
        Request $request,
        string $provider,
        PaymentGateway $gateway,
        ProcessPaymentNotificationService $notifications,
    ): JsonResponse {
        // 1. Solo se atiende si el cobro está activo y el aviso es del proveedor configurado.
        if (! config('payments.culqi_enabled') || $provider !== $gateway->name()) {
            return response()->json(['message' => 'No encontrado.'], 404);
        }

        // Culqi no firma sus avisos: no hay webhook en esta fase. Se confirma recepción sin acreditar nada.
        if ($gateway->name() === 'culqi') {
            return response()->json(['status' => 'ignored'], 202);
        }

        // 2. Leer el aviso.
        $rawBody = $request->getContent();
        $ref = $gateway->parseNotification($request->all(), $request->headers->all());

        if ($ref === null) {
            return response()->json(['status' => 'invalid'], 400);
        }

        // 3. Firma inválida: no se registra ni se acredita nada; solo queda en el log.
        //    Así, si después llega el aviso legítimo con la misma clave, sí se procesa.
        if (! $ref->signatureValid) {
            Log::warning('Notificación de pago con firma inválida.', [
                'proveedor' => $provider,
                'payload_digest' => hash('sha256', $rawBody),
            ]);

            return response()->json(['status' => 'rejected'], 202);
        }

        // 4. Procesar el aviso válido.
        $status = $notifications->process($provider, $ref, $rawBody, retriesUnfinished: false);

        // 5. Responder.
        return response()->json(['status' => $status], $this->httpStatus($status));
    }

    private function httpStatus(string $status): int
    {
        return $status === 'duplicate' ? 200 : 202;
    }
}
