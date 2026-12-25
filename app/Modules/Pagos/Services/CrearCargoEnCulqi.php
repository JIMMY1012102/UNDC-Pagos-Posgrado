<?php

namespace App\Modules\Pagos\Services;

use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Cobro con Culqi: del token al cargo
 * Archivo: CrearCargoEnCulqi.php
 * ──────────────────────────────────────────────────────────────────────
 * El navegador entrega un token de Culqi y este servicio crea el cargo desde el servidor:
 * 1. Revisa (con el intento bloqueado) que el intento sea del comprador, de Culqi y siga abierto.
 * 2. Si el intento ya tiene un cargo, NO cobra otra vez: solo verifica.
 * 3. Toma monto y moneda de la base de datos, nunca del navegador.
 * 4. Crea el cargo. Con timeout, 5xx o respuesta ilegible NO reintenta: el intento queda
 *    «en revisión» (incierto) y no se vuelve a llamar a Culqi para ese intento.
 * 5. Con cargo creado, guarda su id y deja que ConsultarCobroEnPasarela confirme con GET.
 * Nunca se registran el token, los datos 3DS ni la respuesta cruda.
 */
final class CrearCargoEnCulqi
{
    private const GENERIC_DECLINE = 'Tu tarjeta fue rechazada. Intenta con otra tarjeta.';
    private const UNKNOWN = ['reason' => 'unknown_result', 'message' => 'Estamos verificando tu pago. No lo intentes de nuevo.'];

    public function __construct(
        private readonly ConexionApiCulqi $gateway,
        private readonly ConsultarCobroEnPasarela $verifier,
    ) {}

    /**
     * @param array{attempt_id:int, token_id:string, device_fingerprint_id?:?string, authentication_3ds?:?array} $input
     * @return array{status:int, body:array}
     */
    public function crearCargo(int $userId, string $orderCode, array $input): array
    {
        if (! config('payments.culqi_enabled')) {
            return $this->armarRespuestaError(503, 'El cobro en línea no está habilitado.', 'payments_disabled');
        }

        $attemptId = (int) $input['attempt_id'];

        // Todo bajo el candado del intento: dos clics seguidos no pueden crear dos cargos.
        $outcome = DB::transaction(function () use ($userId, $orderCode, $attemptId, $input): array {
            $attempt = DB::table('tienda_intentos_pago')->where('id', $attemptId)->lockForUpdate()->first();
            $order = DB::table('tienda_pedidos')->where('codigo', $orderCode)->where('usuario_id', $userId)->first();

            if (! $attempt || ! $order || (int) $attempt->pedido_id !== (int) $order->id) {
                return ['done' => $this->armarRespuestaError(404, 'No se encontró el intento de pago.', 'attempt_not_found')];
            }

            if ($attempt->proveedor !== 'culqi') {
                return ['done' => $this->armarRespuestaError(409, 'Este intento no es de Culqi.', 'attempt_not_open')];
            }

            $reference = (string) $attempt->referencia_sesion_proveedor;
            $metadata = json_decode((string) $attempt->metadatos_no_sensibles, true);
            $metadata = is_array($metadata) ? $metadata : [];

            // Ya hay cargo: jamás se cobra otra vez, solo se verifica.
            if (str_starts_with($reference, 'chr_')) {
                return ['verify' => $attemptId, 'order_id' => (int) $order->id];
            }

            // Un resultado desconocido previo bloquea cualquier cobro nuevo de este intento.
            if (($metadata['culqi_charge_unknown'] ?? false) === true || $attempt->estado === 'uncertain') {
                return ['done' => $this->armarRespuestaError(503, self::UNKNOWN['message'], self::UNKNOWN['reason'])];
            }

            if (in_array($attempt->estado, ['authorized', 'declined', 'expired', 'cancelled', 'failed'], true)) {
                return ['done' => $this->armarRespuestaError(409, 'Este intento de pago ya no está abierto.', 'attempt_not_open')];
            }

            if ($order->estado !== 'pending' || $order->pagado_en !== null || $order->confirmado_en !== null) {
                return ['done' => $this->armarRespuestaError(409, 'Este pedido ya no se puede pagar.', 'order_not_payable')];
            }

            // Monto y moneda salen de la base de datos, nunca del navegador.
            $payload = $this->armarDatosDelCargo($order, $attempt, $input);

            try {
                $response = $this->gateway->crearCargo($payload);
            } catch (ConnectionException) {
                return ['done' => $this->marcarResultadoDesconocido($attemptId, $metadata, $orderCode, 'connection')];
            }

            $status = $response->status();
            $body = $response->json();
            $body = is_array($body) ? $body : null;
            $chargeId = is_string($body['id'] ?? null) && preg_match('/^chr_(test|live)_[A-Za-z0-9]+$/D', $body['id']) === 1
                ? $body['id'] : null;

            if ($status >= 500 || ($status >= 200 && $status < 300 && $body === null)) {
                return ['done' => $this->marcarResultadoDesconocido($attemptId, $metadata, $orderCode, 'http_'.$status)];
            }

            if ($status >= 200 && $status < 300) {
                // Con id de cargo: se guarda y se verifica con GET (único que decide si se pagó).
                if ($chargeId !== null) {
                    return $this->guardarIdDelCargo($attemptId, $chargeId, $metadata, (int) $order->id, $orderCode);
                }

                // Sin cargo: Culqi pide autenticar con 3DS (la guía lo marca con 201; el yaml, con action_code REVIEW).
                if ($status === 201 || ($body['action_code'] ?? null) === 'REVIEW') {
                    return ['done' => ['status' => 202, 'body' => ['data' => ['action' => '3ds']]]];
                }

                return ['done' => $this->marcarResultadoDesconocido($attemptId, $metadata, $orderCode, 'unrecognized_'.$status)];
            }

            // 4xx: Culqi no cobró. Tarjeta rechazada → el intento sigue abierto para otra tarjeta.
            // `operacion_denegada` (HTTP 400, no documentada por Culqi) también es un rechazo: solo con 4xx y
            // con el mensaje genérico (su user_message no está documentado). Cualquier otro type sigue bloqueando.
            if ($status >= 400 && $status < 500 && ($body['type'] ?? null) === 'operacion_denegada') {
                Log::info('Culqi rechazó la tarjeta (operacion_denegada); el intento sigue abierto.', [
                    'order_code' => $orderCode, 'attempt_id' => $attemptId, 'http' => $status,
                    'type' => 'operacion_denegada',
                    'code' => is_string($body['code'] ?? null) ? mb_substr($body['code'], 0, 40) : null,
                    'decline_code' => is_string($body['decline_code'] ?? null) ? mb_substr($body['decline_code'], 0, 40) : null,
                ]);

                return ['done' => ['status' => 402, 'body' => ['message' => self::GENERIC_DECLINE, 'reason' => 'card_declined']]];
            }

            if (($body['type'] ?? null) === 'card_error') {
                $message = is_string($body['user_message'] ?? null) && trim($body['user_message']) !== ''
                    ? mb_substr(trim($body['user_message']), 0, 300) : self::GENERIC_DECLINE;

                return ['done' => ['status' => 402, 'body' => ['message' => $message, 'reason' => 'card_declined']]];
            }

            Log::warning('Culqi rechazó la petición de cargo.', [
                'order_code' => $orderCode, 'attempt_id' => $attemptId, 'http' => $status,
                'type' => is_string($body['type'] ?? null) ? mb_substr($body['type'], 0, 40) : null,
            ]);

            return ['done' => $this->armarRespuestaError(503, 'No se pudo procesar el pago ahora. Intenta más tarde.', 'provider_error')];
        });

        if (isset($outcome['done'])) {
            return $outcome['done'];
        }

        // Cargo existente o recién creado: se verifica y se informa cómo quedó.
        $this->verifier->consultarCobroYActualizarPago((int) $outcome['verify'], 'charge');
        $attempt = DB::table('tienda_intentos_pago')->where('id', $outcome['verify'])->first();
        $order = DB::table('tienda_pedidos')->where('id', $outcome['order_id'])->first();

        return ['status' => 200, 'body' => ['data' => [
            'status' => $attempt->estado ?? null,
            'order_status' => $order->estado ?? null,
        ]]];
    }

    /** @return array<string, mixed> */
    private function armarDatosDelCargo(object $order, object $attempt, array $input): array
    {
        $antifraud = array_filter([
            'first_name' => (string) $order->comprador_nombres,
            'last_name' => (string) $order->comprador_apellidos,
            'email' => (string) $order->comprador_correo,
            'device_finger_print_id' => $input['device_fingerprint_id'] ?? null,
            'phone_number' => preg_match('/^\d{5,15}$/D', (string) $order->comprador_telefono) === 1 ? (string) $order->comprador_telefono : null,
        ], static fn ($v): bool => $v !== null && $v !== '');

        $payload = [
            'amount' => MarcarPedidoPagado::convertirACentimos((string) $order->monto_total),
            'currency_code' => (string) $order->moneda,
            'email' => (string) $order->comprador_correo,
            'source_id' => (string) $input['token_id'],
            'description' => 'Pedido '.$order->codigo,
            'metadata' => ['order_code' => (string) $order->codigo, 'attempt_key' => (string) $attempt->idempotency_key],
            'antifraud_details' => $antifraud,
        ];

        $threeDs = $input['authentication_3ds'] ?? null;
        if (is_array($threeDs) && $threeDs !== []) {
            $payload['authentication_3DS'] = array_intersect_key($threeDs, array_flip(
                ['eci', 'xid', 'cavv', 'protocolVersion', 'directoryServerTransactionId'],
            ));
        }

        return $payload;
    }

    /** Guarda el id del cargo como referencia del intento (respeta el índice único del proveedor). */
    private function guardarIdDelCargo(int $attemptId, string $chargeId, array $metadata, int $orderId, string $orderCode): array
    {
        try {
            DB::table('tienda_intentos_pago')->where('id', $attemptId)->update([
                'referencia_sesion_proveedor' => $chargeId,
                'estado' => 'pending_verification',
                'metadatos_no_sensibles' => json_encode(array_merge($metadata, ['charge_id' => $chargeId])),
                'updated_at' => now(),
            ]);
        } catch (QueryException) {
            // Referencia repetida: no se puede ligar el cargo con seguridad; queda en revisión.
            return ['done' => $this->marcarResultadoDesconocido($attemptId, $metadata, $orderCode, 'duplicate_reference')];
        }

        return ['verify' => $attemptId, 'order_id' => $orderId];
    }

    /** Resultado desconocido: no se reintenta, el intento queda en revisión y se avisa al comprador. */
    private function marcarResultadoDesconocido(int $attemptId, array $metadata, string $orderCode, string $reason): array
    {
        DB::table('tienda_intentos_pago')->where('id', $attemptId)->update([
            'estado' => 'uncertain',
            'metadatos_no_sensibles' => json_encode(array_merge($metadata, ['culqi_charge_unknown' => true])),
            'updated_at' => now(),
        ]);

        Log::warning('Culqi: resultado del cargo desconocido; el intento queda en revisión.', [
            'order_code' => $orderCode, 'attempt_id' => $attemptId, 'reason' => $reason,
        ]);

        return $this->armarRespuestaError(503, self::UNKNOWN['message'], self::UNKNOWN['reason']);
    }

    /** @return array{status:int, body:array} */
    private function armarRespuestaError(int $status, string $message, string $reason): array
    {
        return ['status' => $status, 'body' => ['message' => $message, 'reason' => $reason]];
    }
}
