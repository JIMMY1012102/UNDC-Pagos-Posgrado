<?php

namespace App\Modules\Pagos\Services;

use App\Modules\Pagos\Contracts\PasarelaPago;
use App\Modules\Pagos\Enums\EstadoCobroPasarela;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Confirmación del pago con la pasarela
 * Archivo: ConsultarCobroEnPasarela.php
 * ──────────────────────────────────────────────────────────────────────
 * Es el «verificador»: le pregunta a la pasarela, de servidor a servidor, cómo quedó
 * un cobro, y actualiza nuestras tablas con esa respuesta oficial.
 * Pasos:
 * 1. Evitar que dos verificaciones del mismo intento corran a la vez.
 * 2. Consultar a la pasarela.
 * 3. Traducir su respuesta y actualizar el estado del intento.
 * 4. Guardar o actualizar la transacción con su evidencia.
 * 5. Si el cobro está aprobado, pasarlo a MarcarPedidoPagado.
 * $origenConsulta indica quién pidió verificar: 'notification' (aviso) o 'reconciliation' (revisión).
 */
final class ConsultarCobroEnPasarela
{
    public function __construct(
        private readonly PasarelaPago $pasarelaPago,
        private readonly MarcarPedidoPagado $marcarPedidoPagado,
    ) {}

    public function consultarCobroYActualizarPago(int $idIntentoPago, string $origenConsulta): array
    {
        // 1. Candado de 30 segundos: si otro proceso ya verifica este intento, se responde «ocupado».
        $candado = Cache::lock("pagos:verificar:{$idIntentoPago}", 30);

        if (! $candado->get()) {
            return ['result' => 'busy', 'transaction_id' => null];
        }

        try {
            return $this->consultarCobroConCandado($idIntentoPago, $origenConsulta);
        } finally {
            $candado->release();
        }
    }

    private function consultarCobroConCandado(int $idIntentoPago, string $origenConsulta): array
    {
        $intentoPago = DB::table('tienda_intentos_pago')->where('id', $idIntentoPago)->first();

        if (! $intentoPago) {
            throw new InvalidArgumentException('El intento de pago no existe.');
        }

        // Sin número de operación no hay nada que consultar.
        if ($intentoPago->referencia_sesion_proveedor === null) {
            return ['result' => 'no_session', 'transaction_id' => null];
        }

        // Culqi sin cargo (referencia provisional): el comprador aún no pagó; el intento no cambia de estado.
        if ($intentoPago->proveedor === 'culqi' && str_starts_with((string) $intentoPago->referencia_sesion_proveedor, ConexionApiCulqi::PENDING_PREFIX)) {
            return ['result' => 'no_charge', 'transaction_id' => null];
        }

        // 2. Consultar a la pasarela. Si falla, se informa «query_failed» para reintentar después.
        try {
            $respuestaPasarela = $this->pasarelaPago->consultarCobro($intentoPago->referencia_sesion_proveedor);
        } catch (\Throwable) {
            return ['result' => 'query_failed', 'transaction_id' => null];
        }

        $estadoCobro = $respuestaPasarela->estadoCobro;

        // Si la pasarela dice «aprobado» pero no informa monto o moneda, no se puede comprobar: queda incierto.
        if ($estadoCobro->estaCobrado() && ($respuestaPasarela->montoCentimos === null || $respuestaPasarela->moneda === null)) {
            $estadoCobro = EstadoCobroPasarela::Uncertain;
        }

        // 3. Traducir el estado del cobro al estado del intento.
        $estadoIntento = match ($estadoCobro) {
            EstadoCobroPasarela::Authorized, EstadoCobroPasarela::Settled => 'authorized',
            EstadoCobroPasarela::Declined => 'declined',
            EstadoCobroPasarela::Expired => 'expired',
            EstadoCobroPasarela::Cancelled => 'cancelled',
            EstadoCobroPasarela::PendingVerification => 'pending_verification',
            EstadoCobroPasarela::Reversed, EstadoCobroPasarela::Invalid, EstadoCobroPasarela::Uncertain => 'uncertain',
        };
        $cambiosDelIntento = [
            'estado' => $estadoIntento,
            'updated_at' => now(),
        ];

        if (in_array($estadoIntento, ['authorized', 'declined', 'expired', 'cancelled'], true)
            && $intentoPago->finalizado_en === null) {
            $cambiosDelIntento['finalizado_en'] = now();
        }

        // Un intento que ya terminó (pagado, rechazado, vencido o anulado) no se vuelve a cambiar.
        DB::transaction(function () use ($idIntentoPago, $cambiosDelIntento): void {
            $intentoActual = DB::table('tienda_intentos_pago')
                ->where('id', $idIntentoPago)
                ->lockForUpdate()
                ->first();

            if (! $intentoActual) {
                throw new InvalidArgumentException('El intento de pago no existe.');
            }

            if (! in_array($intentoActual->estado, ['authorized', 'declined', 'expired', 'cancelled'], true)) {
                DB::table('tienda_intentos_pago')->where('id', $idIntentoPago)->update($cambiosDelIntento);
            }
        });

        // Sin número de transacción no se puede registrar el cobro.
        if ($respuestaPasarela->referenciaTransaccion === null) {
            return ['result' => 'no_transaction', 'transaction_id' => null];
        }

        // 4. Guardar la transacción (o actualizarla si ya existía), con una huella de la respuesta como evidencia.
        $idTransaccion = DB::transaction(function () use ($intentoPago, $idIntentoPago, $respuestaPasarela, $estadoCobro, $origenConsulta): int {
            $transaccion = DB::table('tienda_transacciones_pago')
                ->where('proveedor', $intentoPago->proveedor)
                ->where('referencia_transaccion_proveedor', $respuestaPasarela->referenciaTransaccion)
                ->lockForUpdate()
                ->first();

            $centimos = $respuestaPasarela->montoCentimos ?? 0;
            $datosTransaccion = [
                'pedido_id' => $intentoPago->pedido_id,
                'intento_pago_id' => $idIntentoPago,
                'proveedor' => $intentoPago->proveedor,
                'referencia_transaccion_proveedor' => $respuestaPasarela->referenciaTransaccion,
                'estado' => $estadoCobro->value,
                'monto' => sprintf('%d.%02d', intdiv($centimos, 100), $centimos % 100),
                'moneda' => $respuestaPasarela->moneda ?? $intentoPago->moneda,
                'evidence_digest' => $respuestaPasarela->huellaRespuesta,
                'updated_at' => now(),
            ];

            // Solo una respuesta clara cuenta como verificación: se anota cuándo y quién la pidió.
            if ($estadoCobro !== EstadoCobroPasarela::Uncertain) {
                $datosTransaccion = array_merge($datosTransaccion, [
                    'verificado_en' => now(),
                    'fuente_verificacion' => 'server_query:'.$origenConsulta,
                ]);
            }

            if (! $transaccion) {
                $datosTransaccion['observado_en'] = now();
                $datosTransaccion['created_at'] = now();

                return (int) DB::table('tienda_transacciones_pago')->insertGetId($datosTransaccion);
            }

            DB::table('tienda_transacciones_pago')->where('id', $transaccion->id)->update($datosTransaccion);

            return (int) $transaccion->id;
        });

        // 5. Cobro aprobado: se intenta acreditar en el pedido.
        if ($estadoCobro->estaCobrado()) {
            $resultadoAcreditacion = $this->marcarPedidoPagado->marcarPedidoPagado($idTransaccion);

            return ['result' => $resultadoAcreditacion['result'], 'transaction_id' => $idTransaccion];
        }

        return ['result' => $estadoCobro->value, 'transaction_id' => $idTransaccion];
    }
}
