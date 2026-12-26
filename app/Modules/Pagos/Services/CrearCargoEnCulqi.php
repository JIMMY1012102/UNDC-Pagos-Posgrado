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
        private readonly ConexionApiCulqi $conexionApiCulqi,
        private readonly ConsultarCobroEnPasarela $consultarCobroEnPasarela,
    ) {}

    /**
     * @param array{attempt_id:int, token_id:string, device_fingerprint_id?:?string, authentication_3ds?:?array} $datosDelNavegador
     * @return array{status:int, body:array}
     */
    public function crearCargo(int $idUsuario, string $codigoPedido, array $datosDelNavegador): array
    {
        if (! config('payments.culqi_enabled')) {
            return $this->armarRespuestaError(503, 'El cobro en línea no está habilitado.', 'payments_disabled');
        }

        $idIntentoPago = (int) $datosDelNavegador['attempt_id'];

        // Todo bajo el candado del intento: dos clics seguidos no pueden crear dos cargos.
        $resultadoCargo = DB::transaction(function () use ($idUsuario, $codigoPedido, $idIntentoPago, $datosDelNavegador): array {
            $intentoPago = DB::table('tienda_intentos_pago')->where('id', $idIntentoPago)->lockForUpdate()->first();
            $pedido = DB::table('tienda_pedidos')->where('codigo', $codigoPedido)->where('usuario_id', $idUsuario)->first();

            if (! $intentoPago || ! $pedido || (int) $intentoPago->pedido_id !== (int) $pedido->id) {
                return ['done' => $this->armarRespuestaError(404, 'No se encontró el intento de pago.', 'attempt_not_found')];
            }

            if ($intentoPago->proveedor !== 'culqi') {
                return ['done' => $this->armarRespuestaError(409, 'Este intento no es de Culqi.', 'attempt_not_open')];
            }

            $referenciaPago = (string) $intentoPago->referencia_sesion_proveedor;
            $metadatos = json_decode((string) $intentoPago->metadatos_no_sensibles, true);
            $metadatos = is_array($metadatos) ? $metadatos : [];

            // Ya hay cargo: jamás se cobra otra vez, solo se verifica.
            if (str_starts_with($referenciaPago, 'chr_')) {
                return ['verify' => $idIntentoPago, 'order_id' => (int) $pedido->id];
            }

            // Un resultado desconocido previo bloquea cualquier cobro nuevo de este intento.
            if (($metadatos['culqi_charge_unknown'] ?? false) === true || $intentoPago->estado === 'uncertain') {
                return ['done' => $this->armarRespuestaError(503, self::UNKNOWN['message'], self::UNKNOWN['reason'])];
            }

            if (in_array($intentoPago->estado, ['authorized', 'declined', 'expired', 'cancelled', 'failed'], true)) {
                return ['done' => $this->armarRespuestaError(409, 'Este intento de pago ya no está abierto.', 'attempt_not_open')];
            }

            if ($pedido->estado !== 'pending' || $pedido->pagado_en !== null || $pedido->confirmado_en !== null) {
                return ['done' => $this->armarRespuestaError(409, 'Este pedido ya no se puede pagar.', 'order_not_payable')];
            }

            // Monto y moneda salen de la base de datos, nunca del navegador.
            $datosDelCargo = $this->armarDatosDelCargo($pedido, $intentoPago, $datosDelNavegador);

            try {
                $respuestaCulqi = $this->conexionApiCulqi->crearCargo($datosDelCargo);
            } catch (ConnectionException) {
                return ['done' => $this->marcarResultadoDesconocido($idIntentoPago, $metadatos, $codigoPedido, 'connection')];
            }

            $codigoHttp = $respuestaCulqi->status();
            $cuerpoRespuesta = $respuestaCulqi->json();
            $cuerpoRespuesta = is_array($cuerpoRespuesta) ? $cuerpoRespuesta : null;
            $idCargo = is_string($cuerpoRespuesta['id'] ?? null) && preg_match('/^chr_(test|live)_[A-Za-z0-9]+$/D', $cuerpoRespuesta['id']) === 1
                ? $cuerpoRespuesta['id'] : null;

            if ($codigoHttp >= 500 || ($codigoHttp >= 200 && $codigoHttp < 300 && $cuerpoRespuesta === null)) {
                return ['done' => $this->marcarResultadoDesconocido($idIntentoPago, $metadatos, $codigoPedido, 'http_'.$codigoHttp)];
            }

            if ($codigoHttp >= 200 && $codigoHttp < 300) {
                // Con id de cargo: se guarda y se verifica con GET (único que decide si se pagó).
                if ($idCargo !== null) {
                    return $this->guardarIdDelCargo($idIntentoPago, $idCargo, $metadatos, (int) $pedido->id, $codigoPedido);
                }

                // Sin cargo: Culqi pide autenticar con 3DS (la guía lo marca con 201; el yaml, con action_code REVIEW).
                if ($codigoHttp === 201 || ($cuerpoRespuesta['action_code'] ?? null) === 'REVIEW') {
                    return ['done' => ['status' => 202, 'body' => ['data' => ['action' => '3ds']]]];
                }

                return ['done' => $this->marcarResultadoDesconocido($idIntentoPago, $metadatos, $codigoPedido, 'unrecognized_'.$codigoHttp)];
            }

            // 4xx: Culqi no cobró. Tarjeta rechazada → el intento sigue abierto para otra tarjeta.
            // `operacion_denegada` (HTTP 400, no documentada por Culqi) también es un rechazo: solo con 4xx y
            // con el mensaje genérico (su user_message no está documentado). Cualquier otro type sigue bloqueando.
            if ($codigoHttp >= 400 && $codigoHttp < 500 && ($cuerpoRespuesta['type'] ?? null) === 'operacion_denegada') {
                Log::info('Culqi rechazó la tarjeta (operacion_denegada); el intento sigue abierto.', [
                    'order_code' => $codigoPedido, 'attempt_id' => $idIntentoPago, 'http' => $codigoHttp,
                    'type' => 'operacion_denegada',
                    'code' => is_string($cuerpoRespuesta['code'] ?? null) ? mb_substr($cuerpoRespuesta['code'], 0, 40) : null,
                    'decline_code' => is_string($cuerpoRespuesta['decline_code'] ?? null) ? mb_substr($cuerpoRespuesta['decline_code'], 0, 40) : null,
                ]);

                return ['done' => ['status' => 402, 'body' => ['message' => self::GENERIC_DECLINE, 'reason' => 'card_declined']]];
            }

            if (($cuerpoRespuesta['type'] ?? null) === 'card_error') {
                $mensaje = is_string($cuerpoRespuesta['user_message'] ?? null) && trim($cuerpoRespuesta['user_message']) !== ''
                    ? mb_substr(trim($cuerpoRespuesta['user_message']), 0, 300) : self::GENERIC_DECLINE;

                return ['done' => ['status' => 402, 'body' => ['message' => $mensaje, 'reason' => 'card_declined']]];
            }

            Log::warning('Culqi rechazó la petición de cargo.', [
                'order_code' => $codigoPedido, 'attempt_id' => $idIntentoPago, 'http' => $codigoHttp,
                'type' => is_string($cuerpoRespuesta['type'] ?? null) ? mb_substr($cuerpoRespuesta['type'], 0, 40) : null,
            ]);

            return ['done' => $this->armarRespuestaError(503, 'No se pudo procesar el pago ahora. Intenta más tarde.', 'provider_error')];
        });

        if (isset($resultadoCargo['done'])) {
            return $resultadoCargo['done'];
        }

        // Cargo existente o recién creado: se verifica y se informa cómo quedó.
        $this->consultarCobroEnPasarela->consultarCobroYActualizarPago((int) $resultadoCargo['verify'], 'charge');
        $intentoPago = DB::table('tienda_intentos_pago')->where('id', $resultadoCargo['verify'])->first();
        $pedido = DB::table('tienda_pedidos')->where('id', $resultadoCargo['order_id'])->first();

        return ['status' => 200, 'body' => ['data' => [
            'status' => $intentoPago->estado ?? null,
            'order_status' => $pedido->estado ?? null,
        ]]];
    }

    /** @return array<string, mixed> */
    private function armarDatosDelCargo(object $pedido, object $intentoPago, array $datosDelNavegador): array
    {
        $datosAntifraude = array_filter([
            'first_name' => (string) $pedido->comprador_nombres,
            'last_name' => (string) $pedido->comprador_apellidos,
            'email' => (string) $pedido->comprador_correo,
            'device_finger_print_id' => $datosDelNavegador['device_fingerprint_id'] ?? null,
            'phone_number' => preg_match('/^\d{5,15}$/D', (string) $pedido->comprador_telefono) === 1 ? (string) $pedido->comprador_telefono : null,
        ], static fn ($valor): bool => $valor !== null && $valor !== '');

        $datosDelCargo = [
            'amount' => MarcarPedidoPagado::convertirACentimos((string) $pedido->monto_total),
            'currency_code' => (string) $pedido->moneda,
            'email' => (string) $pedido->comprador_correo,
            'source_id' => (string) $datosDelNavegador['token_id'],
            'description' => 'Pedido '.$pedido->codigo,
            'metadata' => ['order_code' => (string) $pedido->codigo, 'attempt_key' => (string) $intentoPago->idempotency_key],
            'antifraud_details' => $datosAntifraude,
        ];

        $datos3ds = $datosDelNavegador['authentication_3ds'] ?? null;
        if (is_array($datos3ds) && $datos3ds !== []) {
            $datosDelCargo['authentication_3DS'] = array_intersect_key($datos3ds, array_flip(
                ['eci', 'xid', 'cavv', 'protocolVersion', 'directoryServerTransactionId'],
            ));
        }

        return $datosDelCargo;
    }

    /** Guarda el id del cargo como referencia del intento (respeta el índice único del proveedor). */
    private function guardarIdDelCargo(int $idIntentoPago, string $idCargo, array $metadatos, int $idPedido, string $codigoPedido): array
    {
        try {
            DB::table('tienda_intentos_pago')->where('id', $idIntentoPago)->update([
                'referencia_sesion_proveedor' => $idCargo,
                'estado' => 'pending_verification',
                'metadatos_no_sensibles' => json_encode(array_merge($metadatos, ['charge_id' => $idCargo])),
                'updated_at' => now(),
            ]);
        } catch (QueryException) {
            // Referencia repetida: no se puede ligar el cargo con seguridad; queda en revisión.
            return ['done' => $this->marcarResultadoDesconocido($idIntentoPago, $metadatos, $codigoPedido, 'duplicate_reference')];
        }

        return ['verify' => $idIntentoPago, 'order_id' => $idPedido];
    }

    /** Resultado desconocido: no se reintenta, el intento queda en revisión y se avisa al comprador. */
    private function marcarResultadoDesconocido(int $idIntentoPago, array $metadatos, string $codigoPedido, string $motivo): array
    {
        DB::table('tienda_intentos_pago')->where('id', $idIntentoPago)->update([
            'estado' => 'uncertain',
            'metadatos_no_sensibles' => json_encode(array_merge($metadatos, ['culqi_charge_unknown' => true])),
            'updated_at' => now(),
        ]);

        Log::warning('Culqi: resultado del cargo desconocido; el intento queda en revisión.', [
            'order_code' => $codigoPedido, 'attempt_id' => $idIntentoPago, 'reason' => $motivo,
        ]);

        return $this->armarRespuestaError(503, self::UNKNOWN['message'], self::UNKNOWN['reason']);
    }

    /** @return array{status:int, body:array} */
    private function armarRespuestaError(int $codigoHttp, string $mensaje, string $motivo): array
    {
        return ['status' => $codigoHttp, 'body' => ['message' => $mensaje, 'reason' => $motivo]];
    }
}
