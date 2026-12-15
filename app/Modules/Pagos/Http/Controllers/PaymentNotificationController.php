<?php

namespace App\Modules\Pagos\Http\Controllers;

use App\Modules\Pagos\Contracts\EmbeddedCheckoutGateway;
use App\Modules\Pagos\Contracts\PaymentGateway;
use App\Modules\Pagos\Services\ProcessPaymentNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Recibe los avisos de pago que envía el proveedor (Pay-me) de servidor a servidor.
 * Este controlador solo atiende la puerta: lee el aviso, comprueba la firma y responde.
 * El trabajo con la base de datos lo hace ProcessPaymentNotificationService.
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
        if (! config('payments.payme_enabled') || $provider !== $gateway->name()) {
            return response()->json(['message' => 'No encontrado.'], 404);
        }

        // 2. Leer el aviso. Pay-me firma el contenido tal como llega, por eso se lee sin transformar.
        $embedded = $gateway instanceof EmbeddedCheckoutGateway;
        $rawBody = $request->getContent();
        $ref = $embedded
            ? $gateway->parseRawNotification($rawBody, $request->headers->all())
            : $gateway->parseNotification($request->all(), $request->headers->all());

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
        $status = $notifications->process($provider, $ref, $rawBody, retriesUnfinished: $embedded);

        // 5. Responder. Pay-me solo da por recibido un 200; con otro código reintenta.
        return response()->json(['status' => $status], $this->httpStatus($status, $embedded));
    }

    private function httpStatus(string $status, bool $embedded): int
    {
        return match (true) {
            $status === 'duplicate' => 200,
            $status === 'rejected' => 202,
            ! $embedded => 202,
            $status === 'processed' => 200,
            default => 503, // 'failed': no se pudo confirmar todavía; Pay-me volverá a enviarlo.
        };
    }
}
