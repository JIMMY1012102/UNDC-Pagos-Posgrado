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
 * $source indica quién pidió verificar: 'notification' (aviso) o 'reconciliation' (revisión).
 */
final class ConsultarCobroEnPasarela
{
    public function __construct(
        private readonly PasarelaPago $gateway,
        private readonly MarcarPedidoPagado $apply,
    ) {}

    public function consultarCobroYActualizarPago(int $attemptId, string $source): array
    {
        // 1. Candado de 30 segundos: si otro proceso ya verifica este intento, se responde «ocupado».
        $lock = Cache::lock("pagos:verificar:{$attemptId}", 30);

        if (! $lock->get()) {
            return ['result' => 'busy', 'transaction_id' => null];
        }

        try {
            return $this->consultarCobroConCandado($attemptId, $source);
        } finally {
            $lock->release();
        }
    }

    private function consultarCobroConCandado(int $attemptId, string $source): array
    {
        $attempt = DB::table('tienda_intentos_pago')->where('id', $attemptId)->first();

        if (! $attempt) {
            throw new InvalidArgumentException('El intento de pago no existe.');
        }

        // Sin número de operación no hay nada que consultar.
        if ($attempt->referencia_sesion_proveedor === null) {
            return ['result' => 'no_session', 'transaction_id' => null];
        }

        // Culqi sin cargo (referencia provisional): el comprador aún no pagó; el intento no cambia de estado.
        if ($attempt->proveedor === 'culqi' && str_starts_with((string) $attempt->referencia_sesion_proveedor, ConexionApiCulqi::PENDING_PREFIX)) {
            return ['result' => 'no_charge', 'transaction_id' => null];
        }

        // 2. Consultar a la pasarela. Si falla, se informa «query_failed» para reintentar después.
        try {
            $r = $this->gateway->consultarCobro($attempt->referencia_sesion_proveedor);
        } catch (\Throwable) {
            return ['result' => 'query_failed', 'transaction_id' => null];
        }

        $status = $r->status;

        // Si la pasarela dice «aprobado» pero no informa monto o moneda, no se puede comprobar: queda incierto.
        if ($status->estaCobrado() && ($r->amountCents === null || $r->currency === null)) {
            $status = EstadoCobroPasarela::Uncertain;
        }

        // 3. Traducir el estado del cobro al estado del intento.
        $attemptStatus = match ($status) {
            EstadoCobroPasarela::Authorized, EstadoCobroPasarela::Settled => 'authorized',
            EstadoCobroPasarela::Declined => 'declined',
            EstadoCobroPasarela::Expired => 'expired',
            EstadoCobroPasarela::Cancelled => 'cancelled',
            EstadoCobroPasarela::PendingVerification => 'pending_verification',
            EstadoCobroPasarela::Reversed, EstadoCobroPasarela::Invalid, EstadoCobroPasarela::Uncertain => 'uncertain',
        };
        $attemptUpdate = [
            'estado' => $attemptStatus,
            'updated_at' => now(),
        ];

        if (in_array($attemptStatus, ['authorized', 'declined', 'expired', 'cancelled'], true)
            && $attempt->finalizado_en === null) {
            $attemptUpdate['finalizado_en'] = now();
        }

        // Un intento que ya terminó (pagado, rechazado, vencido o anulado) no se vuelve a cambiar.
        DB::transaction(function () use ($attemptId, $attemptUpdate): void {
            $currentAttempt = DB::table('tienda_intentos_pago')
                ->where('id', $attemptId)
                ->lockForUpdate()
                ->first();

            if (! $currentAttempt) {
                throw new InvalidArgumentException('El intento de pago no existe.');
            }

            if (! in_array($currentAttempt->estado, ['authorized', 'declined', 'expired', 'cancelled'], true)) {
                DB::table('tienda_intentos_pago')->where('id', $attemptId)->update($attemptUpdate);
            }
        });

        // Sin número de transacción no se puede registrar el cobro.
        if ($r->transactionReference === null) {
            return ['result' => 'no_transaction', 'transaction_id' => null];
        }

        // 4. Guardar la transacción (o actualizarla si ya existía), con una huella de la respuesta como evidencia.
        $transactionId = DB::transaction(function () use ($attempt, $attemptId, $r, $status, $source): int {
            $transaction = DB::table('tienda_transacciones_pago')
                ->where('proveedor', $attempt->proveedor)
                ->where('referencia_transaccion_proveedor', $r->transactionReference)
                ->lockForUpdate()
                ->first();

            $cents = $r->amountCents ?? 0;
            $values = [
                'pedido_id' => $attempt->pedido_id,
                'intento_pago_id' => $attemptId,
                'proveedor' => $attempt->proveedor,
                'referencia_transaccion_proveedor' => $r->transactionReference,
                'estado' => $status->value,
                'monto' => sprintf('%d.%02d', intdiv($cents, 100), $cents % 100),
                'moneda' => $r->currency ?? $attempt->moneda,
                'evidence_digest' => $r->responseDigest,
                'updated_at' => now(),
            ];

            // Solo una respuesta clara cuenta como verificación: se anota cuándo y quién la pidió.
            if ($status !== EstadoCobroPasarela::Uncertain) {
                $values = array_merge($values, [
                    'verificado_en' => now(),
                    'fuente_verificacion' => 'server_query:'.$source,
                ]);
            }

            if (! $transaction) {
                $values['observado_en'] = now();
                $values['created_at'] = now();

                return (int) DB::table('tienda_transacciones_pago')->insertGetId($values);
            }

            DB::table('tienda_transacciones_pago')->where('id', $transaction->id)->update($values);

            return (int) $transaction->id;
        });

        // 5. Cobro aprobado: se intenta acreditar en el pedido.
        if ($status->estaCobrado()) {
            $res = $this->apply->marcarPedidoPagado($transactionId);

            return ['result' => $res['result'], 'transaction_id' => $transactionId];
        }

        return ['result' => $status->value, 'transaction_id' => $transactionId];
    }
}
