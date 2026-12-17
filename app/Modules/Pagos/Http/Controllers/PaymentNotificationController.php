<?php

namespace App\Modules\Pagos\Http\Controllers;

use App\Modules\Pagos\Contracts\EmbeddedCheckoutGateway;
use App\Modules\Pagos\Contracts\PaymentGateway;
use App\Modules\Pagos\Services\ProcessPaymentNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Buzón de avisos de Pay-me
 * Archivo: PaymentNotificationController.php
 * ──────────────────────────────────────────────────────────────────────
 * Recibe los avisos de pago que envía Pay-me, de servidor a servidor.
 * Funciona como un recepcionista: abre el sobre, comprueba que el sello (la firma
 * digital) sea auténtico y lo pasa a ProcessPaymentNotificationService.
 * Reglas de Pay-me que respeta:
 * - La firma se comprueba sobre el texto original del aviso.
 * - Responde HTTP 200 para confirmar recepción; con otro código, Pay-me reintenta.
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
        if (! \App\Support\PaymentProvider::enabled() || $provider !== $gateway->name()) {
            return response()->json(['message' => 'No encontrado.'], 404);
        }

        // Culqi no firma sus avisos: no hay webhook en esta fase. Se confirma recepción sin acreditar nada.
        if ($gateway->name() === 'culqi') {
            return response()->json(['status' => 'ignored'], 202);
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
