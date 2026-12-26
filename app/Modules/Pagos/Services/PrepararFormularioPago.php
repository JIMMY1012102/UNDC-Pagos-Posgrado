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
    public function __construct(private readonly PasarelaPago $pasarelaPago) {}

    public function prepararFormulario(int $idUsuario, string $codigoPedido): array
    {
        // 1. ¿Hoy cobramos con Culqi? Si está apagado, ni siquiera se va al almacén.
        if (! config('payments.culqi_enabled')) {
            throw new CobroEnLineaApagado('El cobro en línea no está habilitado.');
        }

        // 2. Todo lo que toca el almacén va en una transacción: o se hace completo, o no se hace.
        $intentoPreparado = DB::transaction(function () use ($idUsuario, $codigoPedido): array {
            $pedido = DB::table('tienda_pedidos')
                ->where('codigo', $codigoPedido)
                ->where('usuario_id', $idUsuario)
                // Candado (lockForUpdate): nadie más toca el pedido mientras se revisa; evita intentos duplicados.
                ->lockForUpdate()
                ->first();

            if (! $pedido) {
                throw new PedidoNoSePuedePagar('order_not_found');
            }

            // Solo se paga un pedido pendiente, sin pagar, sin confirmar y que no haya vencido.
            if ($pedido->estado !== 'pending'
                || $pedido->pagado_en !== null
                || $pedido->confirmado_en !== null
                || $pedido->vence_en === null
                || \Illuminate\Support\Carbon::parse($pedido->vence_en)->lte(now())) {
                throw new PedidoNoSePuedePagar('order_not_payable');
            }

            // Culqi solo necesita nombre y correo (el formulario es suyo): no exige dirección ni teléfono.
            foreach ($this->pasarelaPago->nombrePasarela() === 'culqi' ? [] : [
                $pedido->comprador_direccion_linea_1,
                $pedido->comprador_direccion_ciudad,
                $pedido->comprador_direccion_region,
                $pedido->comprador_direccion_pais,
                $pedido->comprador_telefono,
                $pedido->comprador_codigo_pais_telefono,
            ] as $datoObligatorio) {
                if (trim((string) $datoObligatorio) === '') {
                    throw new PedidoNoSePuedePagar('buyer_snapshot_incomplete');
                }
            }

            // 3. ¿Ya tiene un cobro empezado? (un intento que no esté en estado final)
            $intentoAbierto = DB::table('tienda_intentos_pago')
                ->where('pedido_id', $pedido->id)
                ->whereNotIn('estado', EstadoIntentoPago::listarEstadosFinales())
                ->orderByDesc('id')
                ->first();

            if ($intentoAbierto) {
                $metadatos = json_decode((string) $intentoAbierto->metadatos_no_sensibles, true);

                $metadatos = is_array($metadatos) ? $metadatos : [];

                // Volvió sin haber pagado: abrir y cerrar la maquinita no cobra nada. Si la referencia sigue
                // siendo la provisional «culqi-…», no hay charge_id y no quedó un cargo dudoso, se reutiliza.
                // Si estaba en pending_verification, vuelve a initiated.
                $sinCobroEnCulqi = $intentoAbierto->proveedor === 'culqi'
                    && in_array($intentoAbierto->estado, ['initiated', 'pending_verification'], true)
                    && str_starts_with((string) $intentoAbierto->referencia_sesion_proveedor, ConexionApiCulqi::PENDING_PREFIX)
                    && ! isset($metadatos['charge_id'])
                    && ($metadatos['culqi_charge_unknown'] ?? false) !== true;

                if ($sinCobroEnCulqi && $intentoAbierto->estado !== 'initiated') {
                    DB::table('tienda_intentos_pago')->where('id', $intentoAbierto->id)
                        ->update(['estado' => 'initiated', 'updated_at' => now()]);
                }

                if ($sinCobroEnCulqi || ($intentoAbierto->estado === 'initiated' && $intentoAbierto->referencia_sesion_proveedor !== null
                    && ! isset($metadatos['transaction_reference']))) {

                    return [
                        'order' => $pedido,
                        'attempt_id' => (int) $intentoAbierto->id,
                        'reused' => true,
                        'checkout' => $metadatos['checkout'] ?? [],
                        'reference' => $intentoAbierto->referencia_sesion_proveedor,
                        'provider' => $intentoAbierto->proveedor,
                        'idempotency_key' => $intentoAbierto->idempotency_key,
                    ];
                }

                // Pago en revisión o con cargo: quizá ya se cobró. Abrir otro podría cobrar dos veces (→ 409).
                throw new PedidoNoSePuedePagar('payment_in_progress');
            }

            // 4. Primera vez: se anota un intento nuevo de Culqi. Su clave (código del pedido + número,
            //    por ejemplo UNDC-01J8K-1) evita duplicarlo. Al terminar la transacción se quita el candado.
            $numeroDeIntento = DB::table('tienda_intentos_pago')->where('pedido_id', $pedido->id)->count() + 1;
            $claveDelIntento = "{$pedido->codigo}-{$numeroDeIntento}";
            $ahora = now();
            $idIntentoPago = DB::table('tienda_intentos_pago')->insertGetId([
                'pedido_id' => $pedido->id,
                'canal' => 'gateway',
                'proveedor' => $this->pasarelaPago->nombrePasarela(),
                'estado' => 'initiated',
                'idempotency_key' => $claveDelIntento,
                'monto_solicitado' => $pedido->monto_total,
                'moneda' => $pedido->moneda,
                'iniciado_en' => $ahora,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);

            return [
                'order' => $pedido,
                'attempt_id' => (int) $idIntentoPago,
                'idempotency_key' => $claveDelIntento,
                'reused' => false,
            ];
        });

        // 5a. Intento reutilizado: se devuelve la misma maquinita guardada (reused = true → 200).
        if ($intentoPreparado['reused']) {
            return [
                'attempt_id' => $intentoPreparado['attempt_id'],
                'reused' => true,
                'checkout' => $intentoPreparado['checkout'],
            ];
        }

        $pedido = $intentoPreparado['order'];
        $idIntentoPago = $intentoPreparado['attempt_id'];
        $claveDelIntento = $intentoPreparado['idempotency_key'];

        // 5b. Intento nuevo: se prepara la maquinita. ConexionApiCulqi::armarFormulario no llama a Culqi;
        //     solo arma la llave pública, el monto en céntimos, el nombre y el correo.
        //     Si algo falla, el intento se marca como fallido y se responde 503.
        try {
            $formularioListo = $this->pasarelaPago->armarFormulario($this->reunirDatosDelPedido($pedido, $claveDelIntento));
        } catch (\Throwable $e) {
            DB::table('tienda_intentos_pago')->where('id', $idIntentoPago)->update([
                'estado' => 'failed',
                'finalizado_en' => now(),
                'updated_at' => now(),
            ]);

            throw new PasarelaNoDisponible('No se pudo iniciar el pago.', 0, $e);
        }

        // Se anota la referencia provisional «culqi-…» y los datos del formulario (sin secretos),
        // por si el comprador cierra la maquinita y vuelve a pulsar «Pagar».
        DB::table('tienda_intentos_pago')->where('id', $idIntentoPago)->update([
            'referencia_sesion_proveedor' => $formularioListo->referenciaPago,
            'metadatos_no_sensibles' => json_encode(['checkout' => $formularioListo->datosFormulario]),
            'updated_at' => now(),
        ]);

        return [
            'attempt_id' => $idIntentoPago,
            'reused' => false,
            'checkout' => $formularioListo->datosFormulario,
        ];
    }

    /**
     * Arma la solicitud para la pasarela con los datos guardados en el pedido.
     * El monto se pasa a céntimos (S/ 50.20 → 5020) para no tener errores de redondeo.
     */
    private function reunirDatosDelPedido(object $pedido, string $claveDelIntento): DatosParaPrepararFormulario
    {
        return new DatosParaPrepararFormulario(
            $pedido->codigo,
            $claveDelIntento,
            MarcarPedidoPagado::convertirACentimos((string) $pedido->monto_total),
            $pedido->moneda,
            [
                'names' => $pedido->comprador_nombres,
                'surnames' => $pedido->comprador_apellidos,
                'email' => $pedido->comprador_correo,
                'phone_country_code' => $pedido->comprador_codigo_pais_telefono,
                'phone' => $pedido->comprador_telefono,
                'address_line_1' => $pedido->comprador_direccion_linea_1,
                'address_line_2' => $pedido->comprador_direccion_linea_2,
                'city' => $pedido->comprador_direccion_ciudad,
                'region' => $pedido->comprador_direccion_region,
                'country' => $pedido->comprador_direccion_pais,
            ],
        );
    }
}
