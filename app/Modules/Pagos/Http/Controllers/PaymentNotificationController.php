<?php

namespace App\Modules\Pagos\Http\Controllers;

use App\Modules\Pagos\Contracts\PaymentGateway;
use App\Modules\Pagos\Services\VerifyPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class PaymentNotificationController
{
    public function store(
        Request $request,
        string $provider,
        PaymentGateway $gateway,
        VerifyPaymentService $verifier,
    ): JsonResponse {
        if (! config('payments.payme_enabled') || $provider !== $gateway->name()) {
            return response()->json(['message' => 'No encontrado.'], 404);
        }

        $ref = $gateway->parseNotification($request->all(), $request->headers->all());

        if ($ref === null) {
            return response()->json(['status' => 'invalid'], 400);
        }

        // Firma inválida: no se reserva la clave del evento (así la notificación
        // legítima posterior con la misma clave sí se procesa); solo se registra en el log.
        if (! $ref->signatureValid) {
            Log::warning('Notificación de pago con firma inválida.', [
                'proveedor' => $provider,
                'payload_digest' => hash('sha256', $request->getContent()),
            ]);

            return response()->json(['status' => 'rejected'], 202);
        }

        $attemptId = $ref->sessionReference === null
            ? null
            : DB::table('tienda_intentos_pago')
                ->where('proveedor', $provider)
                ->where('referencia_sesion_proveedor', $ref->sessionReference)
                ->value('id');
        $attemptId = $attemptId === null ? null : (int) $attemptId;
        $now = now();
        $inserted = DB::table('tienda_eventos_notificacion_pago')->insertOrIgnore([
            'proveedor' => $provider,
            'clave_evento' => $ref->eventKey,
            'intento_pago_id' => $attemptId,
            'estado_procesamiento' => 'received',
            'firma_valida' => $ref->signatureValid,
            'payload_digest' => hash('sha256', $request->getContent()),
            'recibido_en' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($inserted === 0) {
            return response()->json(['status' => 'duplicate'], 200);
        }

        if ($attemptId === null) {
            $reason = 'unknown_session';
            DB::table('tienda_eventos_notificacion_pago')
                ->where('proveedor', $provider)
                ->where('clave_evento', $ref->eventKey)
                ->update([
                    'estado_procesamiento' => 'rejected',
                    'motivo_fallo' => $reason,
                    'procesado_en' => now(),
                    'updated_at' => now(),
                ]);

            return response()->json(['status' => 'rejected'], 202);
        }

        $res = $verifier->verify($attemptId, 'notification');
        $processingState = $res['result'] === 'query_failed' ? 'failed' : 'processed';
        DB::table('tienda_eventos_notificacion_pago')
            ->where('proveedor', $provider)
            ->where('clave_evento', $ref->eventKey)
            ->update([
                'estado_procesamiento' => $processingState,
                'motivo_fallo' => $processingState === 'failed' ? 'query_failed' : null,
                'procesado_en' => now(),
                'updated_at' => now(),
            ]);

        return response()->json(['status' => $processingState], 202);
    }
}
