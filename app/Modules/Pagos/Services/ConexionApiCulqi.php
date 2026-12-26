<?php

namespace App\Modules\Pagos\Services;

use App\Modules\Pagos\Contracts\PasarelaPago;
use App\Modules\Pagos\Data\DatosAvisoPasarela;
use App\Modules\Pagos\Data\FormularioPagoListo;
use App\Modules\Pagos\Data\DatosParaPrepararFormulario;
use App\Modules\Pagos\Data\RespuestaCobroPasarela;
use App\Modules\Pagos\Enums\EstadoCobroPasarela;
use App\Modules\Pagos\Exceptions\PasarelaNoDisponible;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Conector con Culqi (tarjeta y Yape)
 * Archivo: ConexionApiCulqi.php
 * ──────────────────────────────────────────────────────────────────────
 * Con Culqi el navegador entrega un «token» y NUESTRO servidor crea el cargo:
 * - armarFormulario: no llama a Culqi; solo entrega al navegador la llave pública y el monto.
 * - crearCargo:  POST /v2/charges con la llave privada (lo usa CrearCargoEnCulqi).
 * - consultarCobro:   GET /v2/charges/{id}; es la única fuente para dar un pedido por pagado.
 * - Avisos:        Culqi no firma sus avisos, por eso no se leen (siempre se consulta).
 * La llave privada y los datos de tarjeta nunca se registran en logs ni en errores.
 */
final class ConexionApiCulqi implements PasarelaPago
{
    /** Prefijo de la referencia provisional (aún sin cargo). Tras el cargo se guarda el id chr_… */
    public const PENDING_PREFIX = 'culqi-';

    public function nombrePasarela(): string
    {
        return 'culqi';
    }

    /** No llama a Culqi: arma el contrato que usa la pantalla para abrir el Checkout Custom. */
    public function armarFormulario(DatosParaPrepararFormulario $datosDelPago): FormularioPagoListo
    {
        $comprador = $datosDelPago->comprador;

        return new FormularioPagoListo(self::PENDING_PREFIX.$datosDelPago->claveDelIntento, [
            'provider' => 'culqi',
            'public_key' => (string) config('payments.culqi.public_key'),
            'checkout_script' => (string) config('payments.culqi.checkout_script'),
            'three_ds_script' => (string) config('payments.culqi.three_ds_script'),
            'title' => (string) config('payments.culqi.title'),
            'currency' => $datosDelPago->moneda,
            'amount' => $datosDelPago->montoCentimos,
            'client' => [
                'email' => (string) ($comprador['email'] ?? ''),
                'firstName' => (string) ($comprador['names'] ?? ''),
                'lastName' => (string) ($comprador['surnames'] ?? ''),
            ],
            'payment_methods' => [
                'tarjeta' => true, 'yape' => true, 'billetera' => false,
                'bancaMovil' => false, 'agente' => false, 'cuotealo' => false,
            ],
            'charge_url' => '/api/v1/tienda/pedidos/'.rawurlencode($datosDelPago->codigoPedido).'/pago/culqi/cargo',
        ]);
    }

    /**
     * Consulta cómo quedó un cargo.
     * Regla de «pagado»: el cargo tiene que existir con el id pedido, `outcome.type` ser «venta_exitosa»
     * (o `outcome.code` «AUT0000»), no tener devoluciones y no estar marcado como sin capturar.
     * `paid` NO se usa: en Culqi no indica que el cliente pagó (un cargo exitoso puede traer paid=false).
     * Outcome con tipo y código distintos de la venta exitosa → Declined; cualquier otra cosa queda
     * incierta (no se acredita; queda en revisión).
     */
    public function consultarCobro(string $referenciaPago): RespuestaCobroPasarela
    {
        // Aún no hay cargo: nada que consultar, sin HTTP.
        if (str_starts_with($referenciaPago, self::PENDING_PREFIX)) {
            return new RespuestaCobroPasarela(EstadoCobroPasarela::PendingVerification, 'no_charge', null, null, null, hash('sha256', $referenciaPago));
        }

        if (preg_match('/^chr_(test|live)_[A-Za-z0-9]+$/D', $referenciaPago) !== 1) {
            throw new PasarelaNoDisponible('Referencia de Culqi no reconocida.');
        }

        $respuestaCulqi = $this->enviarPeticionACulqi(fn (): Response => $this->prepararConexionConCulqi()->get($this->leerDireccionApiCulqi().'/v2/charges/'.$referenciaPago));

        if (! $respuestaCulqi->successful()) {
            throw new PasarelaNoDisponible("Culqi respondió con HTTP {$respuestaCulqi->status()}.");
        }

        $cuerpoRespuesta = $respuestaCulqi->json();

        if (! is_array($cuerpoRespuesta) || ($cuerpoRespuesta['id'] ?? null) !== $referenciaPago) {
            throw new PasarelaNoDisponible('La consulta de Culqi no devolvió el cargo esperado.');
        }

        $montoDevuelto = $cuerpoRespuesta['amount_refunded'] ?? 0;
        $tieneDevolucion = ! (is_numeric($montoDevuelto) && (int) $montoDevuelto === 0) && $montoDevuelto !== null && $montoDevuelto !== '';

        $resultadoCulqi = is_array($cuerpoRespuesta['outcome'] ?? null) ? $cuerpoRespuesta['outcome'] : [];
        $tipoResultado = is_string($resultadoCulqi['type'] ?? null) ? $resultadoCulqi['type'] : '';
        $codigoResultado = is_string($resultadoCulqi['code'] ?? null) ? $resultadoCulqi['code'] : '';
        $aprobado = $tipoResultado === 'venta_exitosa' || $codigoResultado === 'AUT0000';
        $rechazado = ! $aprobado && $tipoResultado !== '' && $codigoResultado !== '';

        $estadoCobro = match (true) {
            $tieneDevolucion => EstadoCobroPasarela::Reversed,
            ($cuerpoRespuesta['capture'] ?? true) === false => EstadoCobroPasarela::Uncertain,
            $aprobado => EstadoCobroPasarela::Authorized,
            $rechazado => EstadoCobroPasarela::Declined,
            default => EstadoCobroPasarela::Uncertain,
        };

        $monto = $cuerpoRespuesta['amount'] ?? null;
        $moneda = is_string($cuerpoRespuesta['currency_code'] ?? null) ? strtoupper($cuerpoRespuesta['currency_code']) : null;

        return new RespuestaCobroPasarela(
            $estadoCobro,
            'outcome:'.($tipoResultado !== '' ? $tipoResultado : 'none').';paid:'.var_export($cuerpoRespuesta['paid'] ?? null, true),
            $referenciaPago,
            (is_int($monto) || is_string($monto)) && preg_match('/^\d{1,14}$/D', (string) $monto) ? (int) $monto : null,
            in_array($moneda, ['PEN', 'USD'], true) ? $moneda : null,
            hash('sha256', $respuestaCulqi->body()),
        );
    }

    /** Culqi no firma sus avisos: no se lee ninguno. Siempre se consulta el cargo. */
    public function leerAviso(array $datosDelAviso, array $cabeceras): ?DatosAvisoPasarela
    {
        return null;
    }

    /**
     * Crea el cargo (POST /v2/charges). Devuelve la respuesta tal cual; quien llama decide.
     * Puede lanzar ConnectionException (timeout o sin conexión): en ese caso el resultado es desconocido.
     *
     * @param array<string, mixed> $datosDelCargo
     */
    public function crearCargo(array $datosDelCargo): Response
    {
        return $this->prepararConexionConCulqi()->post($this->leerDireccionApiCulqi().'/v2/charges', $datosDelCargo);
    }

    private function prepararConexionConCulqi(): PendingRequest
    {
        $segundosDeEspera = max(1, (int) config('payments.culqi.timeout'));

        return Http::asJson()->acceptJson()
            ->timeout($segundosDeEspera)->connectTimeout($segundosDeEspera)
            ->withToken((string) config('payments.culqi.secret_key'))
            ->withHeaders(['x-culqi-product' => 'online']);
    }

    private function leerDireccionApiCulqi(): string
    {
        return rtrim((string) config('payments.culqi.api_base'), '/');
    }

    private function enviarPeticionACulqi(\Closure $enviarPeticion): Response
    {
        try {
            return $enviarPeticion();
        } catch (ConnectionException) {
            // Sin encadenar la excepción original: puede arrastrar datos de la petición.
            throw new PasarelaNoDisponible('No se pudo conectar con Culqi.');
        }
    }
}
