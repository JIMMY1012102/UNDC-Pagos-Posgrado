<?php

namespace App\Modules\Pagos\Services;

use App\Modules\Pagos\Contracts\EmbeddedCheckoutGateway;
use App\Modules\Pagos\Contracts\PaymentGateway;
use App\Modules\Pagos\Data\PaymentSessionRequest;
use App\Modules\Pagos\Enums\AttemptStatus;
use App\Modules\Pagos\Exceptions\PaymentGatewayUnavailable;
use App\Modules\Pagos\Exceptions\PaymentNotAllowed;
use App\Modules\Pagos\Exceptions\PaymentsDisabled;
use Illuminate\Support\Facades\DB;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Preparación del cobro de un pedido
 * Archivo: StartPaymentAttemptService.php
 * ──────────────────────────────────────────────────────────────────────
 * Se ejecuta cuando el comprador pulsa «Pagar». Pasos:
 * 1. Comprobar que el cobro en línea esté activo.
 * 2. Bloquear el pedido (para que dos clics seguidos no creen dos pagos) y revisar
 *    que sea del comprador, esté pendiente y no haya vencido.
 * 3. Si ya hay un intento abierto, reutilizarlo en vez de crear otro.
 * 4. Si no, crear un intento nuevo y pedir a Pay-me que prepare el formulario.
 * 5. Devolver al navegador lo necesario para abrir el formulario.
 */
final class StartPaymentAttemptService
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    public function start(int $userId, string $orderCode): array
    {
        // 1. ¿Está activo el cobro en línea?
        if (! \App\Support\PaymentProvider::enabled()) {
            throw new PaymentsDisabled('El cobro en línea no está habilitado.');
        }

        // 2. Todo lo que toca la base de datos va en una transacción: o se hace completo, o no se hace.
        $created = DB::transaction(function () use ($userId, $orderCode): array {
            $order = DB::table('tienda_pedidos')
                ->where('codigo', $orderCode)
                ->where('usuario_id', $userId)
                // lockForUpdate bloquea el pedido mientras se revisa, para evitar pagos duplicados.
                ->lockForUpdate()
                ->first();

            if (! $order) {
                throw new PaymentNotAllowed('order_not_found');
            }

            // Solo se paga un pedido pendiente, sin pagar, sin confirmar y que no haya vencido.
            if ($order->estado !== 'pending'
                || $order->pagado_en !== null
                || $order->confirmado_en !== null
                || $order->vence_en === null
                || \Illuminate\Support\Carbon::parse($order->vence_en)->lte(now())) {
                throw new PaymentNotAllowed('order_not_payable');
            }

            // Un adaptador embebido completa los datos faltantes con valores configurados.
            // Culqi solo necesita nombre y correo (el formulario es suyo): no exige dirección ni teléfono.
            foreach ($this->gateway instanceof EmbeddedCheckoutGateway || $this->gateway->name() === 'culqi' ? [] : [
                $order->comprador_direccion_linea_1,
                $order->comprador_direccion_ciudad,
                $order->comprador_direccion_region,
                $order->comprador_direccion_pais,
                $order->comprador_telefono,
                $order->comprador_codigo_pais_telefono,
            ] as $value) {
                if (trim((string) $value) === '') {
                    throw new PaymentNotAllowed('buyer_snapshot_incomplete');
                }
            }

            // 3. ¿Ya hay un intento de pago abierto para este pedido?
            $existing = DB::table('tienda_intentos_pago')
                ->where('pedido_id', $order->id)
                ->whereNotIn('estado', AttemptStatus::terminalValues())
                ->orderByDesc('id')
                ->first();

            if ($existing) {
                $metadata = json_decode((string) $existing->metadatos_no_sensibles, true);

                // Con una transacción ya notificada no se reabre el formulario, aunque falte consultarla.
                $metadata = is_array($metadata) ? $metadata : [];

                // Culqi sin cargo (referencia provisional, sin charge_id): abrir y cerrar el checkout no
                // cobra nada, así que el intento se reutiliza. Con cargo o resultado desconocido, no.
                $culqiNoCharge = $existing->proveedor === 'culqi'
                    && in_array($existing->estado, ['initiated', 'pending_verification'], true)
                    && str_starts_with((string) $existing->referencia_sesion_proveedor, CulqiGateway::PENDING_PREFIX)
                    && ! isset($metadata['charge_id'])
                    && ($metadata['culqi_charge_unknown'] ?? false) !== true;

                if ($culqiNoCharge && $existing->estado !== 'initiated') {
                    DB::table('tienda_intentos_pago')->where('id', $existing->id)
                        ->update(['estado' => 'initiated', 'updated_at' => now()]);
                }

                if ($culqiNoCharge || ($existing->estado === 'initiated' && $existing->referencia_sesion_proveedor !== null
                    && ! isset($metadata['transaction_reference']))) {

                    return [
                        'order' => $order,
                        'attempt_id' => (int) $existing->id,
                        'reused' => true,
                        'checkout' => $metadata['checkout'] ?? [],
                        'reference' => $existing->referencia_sesion_proveedor,
                        'provider' => $existing->proveedor,
                        'idempotency_key' => $existing->idempotency_key,
                    ];
                }

                throw new PaymentNotAllowed('payment_in_progress');
            }

            // 4. Crear un intento nuevo. Su clave (código del pedido + número) evita duplicarlo.
            $n = DB::table('tienda_intentos_pago')->where('pedido_id', $order->id)->count() + 1;
            $idempotencyKey = "{$order->codigo}-{$n}";
            $now = now();
            $attemptId = DB::table('tienda_intentos_pago')->insertGetId([
                'pedido_id' => $order->id,
                'canal' => 'gateway',
                'proveedor' => $this->gateway->name(),
                'estado' => 'initiated',
                'idempotency_key' => $idempotencyKey,
                'monto_solicitado' => $order->monto_total,
                'moneda' => $order->moneda,
                'iniciado_en' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return [
                'order' => $order,
                'attempt_id' => (int) $attemptId,
                'idempotency_key' => $idempotencyKey,
                'reused' => false,
            ];
        });

        // 5a. Intento reutilizado: se pide a Pay-me un formulario nuevo para la misma operación.
        if ($created['reused']) {
            // El nonce caduca en segundos: se pide uno nuevo para la misma operación.
            if ($this->gateway instanceof EmbeddedCheckoutGateway && $created['provider'] === $this->gateway->name()) {
                try {
                    $created['checkout'] = $this->gateway->refreshSession(
                        $this->sessionRequest($created['order'], $created['idempotency_key']),
                        $created['reference'],
                    )->checkoutData;
                } catch (\Throwable $e) {
                    // El intento sigue abierto: la operación pudo haberse usado.
                    throw new PaymentGatewayUnavailable('No se pudo iniciar el pago.', 0, $e);
                }
            }

            return [
                'attempt_id' => $created['attempt_id'],
                'reused' => true,
                'checkout' => $created['checkout'],
            ];
        }

        $order = $created['order'];
        $attemptId = $created['attempt_id'];
        $idempotencyKey = $created['idempotency_key'];

        // 5b. Intento nuevo: se pide a Pay-me que prepare el cobro.
        // Si falla, el intento se marca como fallido y se avisa al comprador.
        try {
            $session = $this->gateway->createSession($this->sessionRequest($order, $idempotencyKey));
        } catch (\Throwable $e) {
            DB::table('tienda_intentos_pago')->where('id', $attemptId)->update([
                'estado' => 'failed',
                'finalizado_en' => now(),
                'updated_at' => now(),
            ]);

            throw new PaymentGatewayUnavailable('No se pudo iniciar el pago.', 0, $e);
        }

        // Se guarda el número de operación y los datos del formulario (sin secretos), por si hay que reabrirlo.
        DB::table('tienda_intentos_pago')->where('id', $attemptId)->update([
            'referencia_sesion_proveedor' => $session->sessionReference,
            'metadatos_no_sensibles' => json_encode(['checkout' => $session->checkoutData]),
            'updated_at' => now(),
        ]);

        return [
            'attempt_id' => $attemptId,
            'reused' => false,
            'checkout' => $session->checkoutData,
        ];
    }

    /**
     * Arma la solicitud para Pay-me con los datos guardados en el pedido.
     * El monto se pasa a céntimos (S/ 50.20 → 5020) para no tener errores de redondeo.
     */
    private function sessionRequest(object $order, string $idempotencyKey): PaymentSessionRequest
    {
        return new PaymentSessionRequest(
            $order->codigo,
            $idempotencyKey,
            ApplyVerifiedPaymentService::toCents((string) $order->monto_total),
            $order->moneda,
            [
                'names' => $order->comprador_nombres,
                'surnames' => $order->comprador_apellidos,
                'email' => $order->comprador_correo,
                'phone_country_code' => $order->comprador_codigo_pais_telefono,
                'phone' => $order->comprador_telefono,
                'address_line_1' => $order->comprador_direccion_linea_1,
                'address_line_2' => $order->comprador_direccion_linea_2,
                'city' => $order->comprador_direccion_ciudad,
                'region' => $order->comprador_direccion_region,
                'country' => $order->comprador_direccion_pais,
            ],
        );
    }
}
