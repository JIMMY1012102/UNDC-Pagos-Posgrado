<?php

namespace App\Modules\Pagos\Services;

use App\Modules\Pagos\Contracts\PasarelaPago;
use App\Modules\Pagos\Data\DatosParaPrepararFormulario;
use App\Modules\Pagos\Enums\EstadoIntentoPago;
use App\Modules\Pagos\Exceptions\PasarelaNoDisponible;
use App\Modules\Pagos\Exceptions\PedidoNoSePuedePagar;
use App\Modules\Pagos\Exceptions\CobroEnLineaApagado;
use Illuminate\Support\Facades\DB;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Preparación del cobro de un pedido
 * Archivo: PrepararFormularioPago.php
 * ──────────────────────────────────────────────────────────────────────
 * Es el «supervisor»: se ejecuta cuando el comprador pulsa «Pagar». Pasos:
 * 1. Comprobar que el cobro con Culqi esté encendido (si no → 503).
 * 2. Ir al almacén (base de datos), poner candado al pedido (para que dos clics seguidos
 *    no creen dos pagos) y revisar que sea del comprador, esté pendiente y no haya vencido.
 * 3. Si ya hay un intento abierto y nunca hubo cargo, reutilizarlo (→ 200).
 *    Si está en revisión o ya tiene cargo, no se abre otro cobro (→ 409).
 * 4. Si no hay ninguno, anotar un intento nuevo y quitar el candado.
 * 5. Preparar la «maquinita» de Culqi: aquí NO se llama a Culqi ni se cobra nada;
 *    solo se arma una referencia provisional «culqi-…» y los datos del formulario (→ 201).
 * El cobro de verdad ocurre después, en la ruta 1b (CrearCargoEnCulqi).
 */
final class PrepararFormularioPago
{
    public function __construct(private readonly PasarelaPago $gateway) {}

    public function prepararFormulario(int $userId, string $orderCode): array
    {
        // 1. ¿Hoy cobramos con Culqi? Si está apagado, ni siquiera se va al almacén.
        if (! config('payments.culqi_enabled')) {
            throw new CobroEnLineaApagado('El cobro en línea no está habilitado.');
        }

        // 2. Todo lo que toca el almacén va en una transacción: o se hace completo, o no se hace.
        $created = DB::transaction(function () use ($userId, $orderCode): array {
            $order = DB::table('tienda_pedidos')
                ->where('codigo', $orderCode)
                ->where('usuario_id', $userId)
                // Candado (lockForUpdate): nadie más toca el pedido mientras se revisa; evita intentos duplicados.
                ->lockForUpdate()
                ->first();

            if (! $order) {
                throw new PedidoNoSePuedePagar('order_not_found');
            }

            // Solo se paga un pedido pendiente, sin pagar, sin confirmar y que no haya vencido.
            if ($order->estado !== 'pending'
                || $order->pagado_en !== null
                || $order->confirmado_en !== null
                || $order->vence_en === null
                || \Illuminate\Support\Carbon::parse($order->vence_en)->lte(now())) {
                throw new PedidoNoSePuedePagar('order_not_payable');
            }

            // Culqi solo necesita nombre y correo (el formulario es suyo): no exige dirección ni teléfono.
            foreach ($this->gateway->nombrePasarela() === 'culqi' ? [] : [
                $order->comprador_direccion_linea_1,
                $order->comprador_direccion_ciudad,
                $order->comprador_direccion_region,
                $order->comprador_direccion_pais,
                $order->comprador_telefono,
                $order->comprador_codigo_pais_telefono,
            ] as $value) {
                if (trim((string) $value) === '') {
                    throw new PedidoNoSePuedePagar('buyer_snapshot_incomplete');
                }
            }

            // 3. ¿Ya tiene un cobro empezado? (un intento que no esté en estado final)
            $existing = DB::table('tienda_intentos_pago')
                ->where('pedido_id', $order->id)
                ->whereNotIn('estado', EstadoIntentoPago::listarEstadosFinales())
                ->orderByDesc('id')
                ->first();

            if ($existing) {
                $metadata = json_decode((string) $existing->metadatos_no_sensibles, true);

                $metadata = is_array($metadata) ? $metadata : [];

                // Volvió sin haber pagado: abrir y cerrar la maquinita no cobra nada. Si la referencia sigue
                // siendo la provisional «culqi-…», no hay charge_id y no quedó un cargo dudoso, se reutiliza.
                // Si estaba en pending_verification, vuelve a initiated.
                $culqiNoCharge = $existing->proveedor === 'culqi'
                    && in_array($existing->estado, ['initiated', 'pending_verification'], true)
                    && str_starts_with((string) $existing->referencia_sesion_proveedor, ConexionApiCulqi::PENDING_PREFIX)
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

                // Pago en revisión o con cargo: quizá ya se cobró. Abrir otro podría cobrar dos veces (→ 409).
                throw new PedidoNoSePuedePagar('payment_in_progress');
            }

            // 4. Primera vez: se anota un intento nuevo de Culqi. Su clave (código del pedido + número,
            //    por ejemplo UNDC-01J8K-1) evita duplicarlo. Al terminar la transacción se quita el candado.
            $n = DB::table('tienda_intentos_pago')->where('pedido_id', $order->id)->count() + 1;
            $idempotencyKey = "{$order->codigo}-{$n}";
            $now = now();
            $attemptId = DB::table('tienda_intentos_pago')->insertGetId([
                'pedido_id' => $order->id,
                'canal' => 'gateway',
                'proveedor' => $this->gateway->nombrePasarela(),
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

        // 5a. Intento reutilizado: se devuelve la misma maquinita guardada (reused = true → 200).
        if ($created['reused']) {
            return [
                'attempt_id' => $created['attempt_id'],
                'reused' => true,
                'checkout' => $created['checkout'],
            ];
        }

        $order = $created['order'];
        $attemptId = $created['attempt_id'];
        $idempotencyKey = $created['idempotency_key'];

        // 5b. Intento nuevo: se prepara la maquinita. ConexionApiCulqi::armarFormulario no llama a Culqi;
        //     solo arma la llave pública, el monto en céntimos, el nombre y el correo.
        //     Si algo falla, el intento se marca como fallido y se responde 503.
        try {
            $session = $this->gateway->armarFormulario($this->reunirDatosDelPedido($order, $idempotencyKey));
        } catch (\Throwable $e) {
            DB::table('tienda_intentos_pago')->where('id', $attemptId)->update([
                'estado' => 'failed',
                'finalizado_en' => now(),
                'updated_at' => now(),
            ]);

            throw new PasarelaNoDisponible('No se pudo iniciar el pago.', 0, $e);
        }

        // Se anota la referencia provisional «culqi-…» y los datos del formulario (sin secretos),
        // por si el comprador cierra la maquinita y vuelve a pulsar «Pagar».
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
     * Arma la solicitud para la pasarela con los datos guardados en el pedido.
     * El monto se pasa a céntimos (S/ 50.20 → 5020) para no tener errores de redondeo.
     */
    private function reunirDatosDelPedido(object $order, string $idempotencyKey): DatosParaPrepararFormulario
    {
        return new DatosParaPrepararFormulario(
            $order->codigo,
            $idempotencyKey,
            MarcarPedidoPagado::convertirACentimos((string) $order->monto_total),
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
