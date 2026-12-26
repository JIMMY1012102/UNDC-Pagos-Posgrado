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
    public function __construct(private readonly RegistrarAuditoria $registrarAuditoria) {}

    /**
     * Acredita un cobro en su pedido, solo si la pasarela lo confirmó de servidor a servidor
     * y la evidencia de esa verificación ya está guardada.
     *
     * @return array{result: string, order_id: int}
     */
    public function marcarPedidoPagado(int $idTransaccion): array
    {
        // Todo dentro de una transacción, bloqueando la transacción y el pedido mientras se revisan.
        // El 3 del final indica que se reintenta hasta 3 veces si la base de datos choca con otro proceso.
        return DB::transaction(function () use ($idTransaccion): array {
            $transaccion = DB::table('tienda_transacciones_pago')
                ->where('id', $idTransaccion)->lockForUpdate()->first();

            if (! $transaccion) {
                throw new InvalidArgumentException('La transacción de pago no existe.');
            }

            $pedido = DB::table('tienda_pedidos')
                ->where('id', $transaccion->pedido_id)->lockForUpdate()->first();

            if (! $pedido) {
                throw new InvalidArgumentException('El pedido asociado no existe.');
            }

            // Paso 1: ¿hay verificación de la pasarela y el estado permite cobrar?
            $estadoCobro = EstadoCobroPasarela::tryFrom((string) $transaccion->estado);
            $cobroVerificado = $transaccion->verificado_en !== null
                && is_string($transaccion->fuente_verificacion)
                && trim($transaccion->fuente_verificacion) !== ''
                && is_string($transaccion->referencia_transaccion_proveedor)
                && trim($transaccion->referencia_transaccion_proveedor) !== '';

            if (! $cobroVerificado || ! $estadoCobro?->estaCobrado()) {
                return ['result' => 'not_verified', 'order_id' => (int) $pedido->id];
            }

            // Paso 2: ¿el pedido ya tiene un pago aplicado?
            $pagoYaAplicado = DB::table('tienda_pagos_aplicados_pedidos')
                ->where('pedido_id', $pedido->id)->first();

            if ($pagoYaAplicado) {
                // Es el mismo cobro que ya se aplicó: no se hace nada (repetición inofensiva).
                if ((int) $pagoYaAplicado->transaccion_pago_id === (int) $transaccion->id) {
                    return ['result' => 'already_applied', 'order_id' => (int) $pedido->id];
                }

                $this->abrirIncidencia(
                    (int) $pedido->id,
                    (int) $transaccion->id,
                    TipoIncidenciaPago::DuplicateCharge,
                    'Se observó otro cobro verificado para un pedido que ya tiene un pago aplicado. Requiere revisión de Tesorería.',
                );

                return ['result' => 'duplicate_charge', 'order_id' => (int) $pedido->id];
            }

            // Paso 3: ¿coinciden la moneda y el monto, comparados en céntimos?
            if (
                $transaccion->moneda !== $pedido->moneda
                || self::convertirACentimos((string) $transaccion->monto) !== self::convertirACentimos((string) $pedido->monto_total)
            ) {
                $this->abrirIncidencia(
                    (int) $pedido->id,
                    (int) $transaccion->id,
                    TipoIncidenciaPago::Mismatch,
                    'El monto o la moneda del cobro verificado no coincide con la instantánea del pedido.',
                );

                return ['result' => 'mismatch', 'order_id' => (int) $pedido->id];
            }

            // Paso 4: ¿el pago empezó antes de que el pedido venciera, y el pedido sigue pendiente?
            $pagoIniciadoEn = $transaccion->intento_pago_id !== null
                ? DB::table('tienda_intentos_pago')->where('id', $transaccion->intento_pago_id)->value('iniciado_en')
                : $transaccion->observado_en;
            if ($pagoIniciadoEn === null) {
                return ['result' => 'not_verified', 'order_id' => (int) $pedido->id];
            }

            $empezoDespuesDeVencer = $pedido->vence_en !== null
                && \Illuminate\Support\Carbon::parse($pagoIniciadoEn)->greaterThan(\Illuminate\Support\Carbon::parse($pedido->vence_en));

            if (
                $empezoDespuesDeVencer
                || ! in_array($pedido->estado, ['pending', 'expired'], true)
                || $pedido->pagado_en !== null
            ) {
                $this->abrirIncidencia(
                    (int) $pedido->id,
                    (int) $transaccion->id,
                    TipoIncidenciaPago::LatePayment,
                    'Se verificó un cobro cuando el pedido ya no estaba pendiente y vigente. No se aplicó automáticamente; requiere revisión de Tesorería.',
                );

                return ['result' => 'late_payment', 'order_id' => (int) $pedido->id];
            }

            // Todo cuadra: se registra el pago, se marca el pedido como pagado,
            // se guarda el cambio en su historial y se anota en la auditoría.
            $ahora = now();
            DB::table('tienda_pagos_aplicados_pedidos')->insert([
                'pedido_id' => $pedido->id,
                'transaccion_pago_id' => $transaccion->id,
                'aplicado_en' => $ahora,
            ]);

            DB::table('tienda_pedidos')->where('id', $pedido->id)->update([
                'estado' => 'paid',
                'pagado_en' => $ahora,
                'updated_at' => $ahora,
            ]);

            DB::table('tienda_historial_estados_pedido')->insert([
                'pedido_id' => $pedido->id,
                'estado_anterior' => $pedido->estado,
                'estado_nuevo' => 'paid',
                'motivo' => 'Pago aplicado después de verificar servidor-servidor la referencia, el monto y la moneda; el inicio ocurrió antes del vencimiento.',
                'ocurrido_en' => $ahora,
            ]);

            $this->registrarAuditoria->anotarEvento(RegistrarAuditoria::PAYMENT_CREDITED, 'transaccion_pago', (int) $transaccion->id, null,
                ['pedido_id' => (int) $pedido->id, 'origen' => 'verificacion_servidor']);
            $this->registrarAuditoria->anotarEvento(RegistrarAuditoria::ORDER_STATUS_CHANGED, 'pedido', (int) $pedido->id, null,
                ['estado_anterior' => $pedido->estado, 'estado_nuevo' => 'paid']);

            return ['result' => 'applied', 'order_id' => (int) $pedido->id];
        }, 3);
    }

    /**
     * Abre una incidencia para Tesorería, sin repetirla si ya hay una abierta del mismo tipo.
     */
    private function abrirIncidencia(int $idPedido, int $idTransaccion, TipoIncidenciaPago $tipoIncidencia, string $descripcion): void
    {
        $yaEstaAbierta = DB::table('tienda_incidencias_pago')
            ->where('transaccion_pago_id', $idTransaccion)
            ->where('tipo', $tipoIncidencia->value)
            ->where('estado', 'open')
            ->exists();

        if (! $yaEstaAbierta) {
            DB::table('tienda_incidencias_pago')->insert([
                'pedido_id' => $idPedido,
                'transaccion_pago_id' => $idTransaccion,
                'tipo' => $tipoIncidencia->value,
                'estado' => 'open',
                'descripcion' => $descripcion,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Convierte un monto en texto a céntimos: "50.2" → 5020.
     * Se trabaja con el texto y no con decimales de la computadora, que pueden redondear mal.
     */
    public static function convertirACentimos(string $monto): int
    {
        // Solo se acepta un número con hasta 2 decimales; nunca se multiplica un decimal de la computadora.
        if (! preg_match('/^\\d{1,12}(?:\\.(\\d{1,2}))?$/D', $monto, $coincidencias)) {
            throw new InvalidArgumentException('El monto debe ser no negativo y tener como máximo dos decimales.');
        }

        $partes = explode('.', $monto, 2);
        $soles = $partes[0];
        $decimales = $partes[1] ?? '';
        $centimos = (int) str_pad($decimales, 2, '0');

        return ((int) $soles * 100) + $centimos;
    }
}
