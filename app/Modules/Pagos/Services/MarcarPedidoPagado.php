<?php

namespace App\Modules\Pagos\Services;

use App\Modules\Pagos\Enums\TipoIncidenciaPago;
use App\Modules\Pagos\Enums\EstadoCobroPasarela;
use App\Support\RegistrarAuditoria;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Registro final del pago en el pedido
 * Archivo: MarcarPedidoPagado.php
 * ──────────────────────────────────────────────────────────────────────
 * Es el último paso: marca el pedido como pagado, pero solo si todo cuadra.
 * Como un cajero que, antes de sellar «PAGADO», revisa el voucher:
 * 1. Que la pasarela haya confirmado el cobro (verificación de servidor a servidor).
 * 2. Que el pedido no tenga ya otro pago (si lo tiene → incidencia de cobro duplicado).
 * 3. Que el monto y la moneda coincidan (si no → incidencia).
 * 4. Que el pago empezara antes de que el pedido venciera (si no → incidencia).
 * Si todo está bien, registra el pago, cambia el pedido a «paid» y lo anota en la auditoría.
 * Las incidencias las revisa Tesorería; nunca se acredita algo dudoso de forma automática.
 */
final class MarcarPedidoPagado
{
    public function __construct(private readonly RegistrarAuditoria $audit) {}

    /**
     * Acredita un cobro en su pedido, solo si la pasarela lo confirmó de servidor a servidor
     * y la evidencia de esa verificación ya está guardada.
     *
     * @return array{result: string, order_id: int}
     */
    public function marcarPedidoPagado(int $transactionId): array
    {
        // Todo dentro de una transacción, bloqueando la transacción y el pedido mientras se revisan.
        // El 3 del final indica que se reintenta hasta 3 veces si la base de datos choca con otro proceso.
        return DB::transaction(function () use ($transactionId): array {
            $transaction = DB::table('tienda_transacciones_pago')
                ->where('id', $transactionId)->lockForUpdate()->first();

            if (! $transaction) {
                throw new InvalidArgumentException('La transacción de pago no existe.');
            }

            $order = DB::table('tienda_pedidos')
                ->where('id', $transaction->pedido_id)->lockForUpdate()->first();

            if (! $order) {
                throw new InvalidArgumentException('El pedido asociado no existe.');
            }

            // Paso 1: ¿hay verificación de la pasarela y el estado permite cobrar?
            $status = EstadoCobroPasarela::tryFrom((string) $transaction->estado);
            $hasServerVerification = $transaction->verificado_en !== null
                && is_string($transaction->fuente_verificacion)
                && trim($transaction->fuente_verificacion) !== ''
                && is_string($transaction->referencia_transaccion_proveedor)
                && trim($transaction->referencia_transaccion_proveedor) !== '';

            if (! $hasServerVerification || ! $status?->estaCobrado()) {
                return ['result' => 'not_verified', 'order_id' => (int) $order->id];
            }

            // Paso 2: ¿el pedido ya tiene un pago aplicado?
            $existing = DB::table('tienda_pagos_aplicados_pedidos')
                ->where('pedido_id', $order->id)->first();

            if ($existing) {
                // Es el mismo cobro que ya se aplicó: no se hace nada (repetición inofensiva).
                if ((int) $existing->transaccion_pago_id === (int) $transaction->id) {
                    return ['result' => 'already_applied', 'order_id' => (int) $order->id];
                }

                $this->abrirIncidencia(
                    (int) $order->id,
                    (int) $transaction->id,
                    TipoIncidenciaPago::DuplicateCharge,
                    'Se observó otro cobro verificado para un pedido que ya tiene un pago aplicado. Requiere revisión de Tesorería.',
                );

                return ['result' => 'duplicate_charge', 'order_id' => (int) $order->id];
            }

            // Paso 3: ¿coinciden la moneda y el monto, comparados en céntimos?
            if (
                $transaction->moneda !== $order->moneda
                || self::convertirACentimos((string) $transaction->monto) !== self::convertirACentimos((string) $order->monto_total)
            ) {
                $this->abrirIncidencia(
                    (int) $order->id,
                    (int) $transaction->id,
                    TipoIncidenciaPago::Mismatch,
                    'El monto o la moneda del cobro verificado no coincide con la instantánea del pedido.',
                );

                return ['result' => 'mismatch', 'order_id' => (int) $order->id];
            }

            // Paso 4: ¿el pago empezó antes de que el pedido venciera, y el pedido sigue pendiente?
            $paymentStartedAt = $transaction->intento_pago_id !== null
                ? DB::table('tienda_intentos_pago')->where('id', $transaction->intento_pago_id)->value('iniciado_en')
                : $transaction->observado_en;
            if ($paymentStartedAt === null) {
                return ['result' => 'not_verified', 'order_id' => (int) $order->id];
            }

            $startedAfterExpiry = $order->vence_en !== null
                && \Illuminate\Support\Carbon::parse($paymentStartedAt)->greaterThan(\Illuminate\Support\Carbon::parse($order->vence_en));

            if (
                $startedAfterExpiry
                || ! in_array($order->estado, ['pending', 'expired'], true)
                || $order->pagado_en !== null
            ) {
                $this->abrirIncidencia(
                    (int) $order->id,
                    (int) $transaction->id,
                    TipoIncidenciaPago::LatePayment,
                    'Se verificó un cobro cuando el pedido ya no estaba pendiente y vigente. No se aplicó automáticamente; requiere revisión de Tesorería.',
                );

                return ['result' => 'late_payment', 'order_id' => (int) $order->id];
            }

            // Todo cuadra: se registra el pago, se marca el pedido como pagado,
            // se guarda el cambio en su historial y se anota en la auditoría.
            $now = now();
            DB::table('tienda_pagos_aplicados_pedidos')->insert([
                'pedido_id' => $order->id,
                'transaccion_pago_id' => $transaction->id,
                'aplicado_en' => $now,
            ]);

            DB::table('tienda_pedidos')->where('id', $order->id)->update([
                'estado' => 'paid',
                'pagado_en' => $now,
                'updated_at' => $now,
            ]);

            DB::table('tienda_historial_estados_pedido')->insert([
                'pedido_id' => $order->id,
                'estado_anterior' => $order->estado,
                'estado_nuevo' => 'paid',
                'motivo' => 'Pago aplicado después de verificar servidor-servidor la referencia, el monto y la moneda; el inicio ocurrió antes del vencimiento.',
                'ocurrido_en' => $now,
            ]);

            $this->audit->anotarEvento(RegistrarAuditoria::PAYMENT_CREDITED, 'transaccion_pago', (int) $transaction->id, null,
                ['pedido_id' => (int) $order->id, 'origen' => 'verificacion_servidor']);
            $this->audit->anotarEvento(RegistrarAuditoria::ORDER_STATUS_CHANGED, 'pedido', (int) $order->id, null,
                ['estado_anterior' => $order->estado, 'estado_nuevo' => 'paid']);

            return ['result' => 'applied', 'order_id' => (int) $order->id];
        }, 3);
    }

    /**
     * Abre una incidencia para Tesorería, sin repetirla si ya hay una abierta del mismo tipo.
     */
    private function abrirIncidencia(int $orderId, int $transactionId, TipoIncidenciaPago $kind, string $description): void
    {
        $exists = DB::table('tienda_incidencias_pago')
            ->where('transaccion_pago_id', $transactionId)
            ->where('tipo', $kind->value)
            ->where('estado', 'open')
            ->exists();

        if (! $exists) {
            DB::table('tienda_incidencias_pago')->insert([
                'pedido_id' => $orderId,
                'transaccion_pago_id' => $transactionId,
                'tipo' => $kind->value,
                'estado' => 'open',
                'descripcion' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Convierte un monto en texto a céntimos: "50.2" → 5020.
     * Se trabaja con el texto y no con decimales de la computadora, que pueden redondear mal.
     */
    public static function convertirACentimos(string $amount): int
    {
        // Solo se acepta un número con hasta 2 decimales; nunca se multiplica un decimal de la computadora.
        if (! preg_match('/^\\d{1,12}(?:\\.(\\d{1,2}))?$/D', $amount, $matches)) {
            throw new InvalidArgumentException('El monto debe ser no negativo y tener como máximo dos decimales.');
        }

        $parts = explode('.', $amount, 2);
        $units = $parts[0];
        $fraction = $parts[1] ?? '';
        $cents = (int) str_pad($fraction, 2, '0');

        return ((int) $units * 100) + $cents;
    }
}
