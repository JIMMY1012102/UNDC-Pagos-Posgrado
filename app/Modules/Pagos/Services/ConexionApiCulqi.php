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
    public function armarFormulario(DatosParaPrepararFormulario $request): FormularioPagoListo
    {
        $buyer = $request->buyer;

        return new FormularioPagoListo(self::PENDING_PREFIX.$request->attemptKey, [
            'provider' => 'culqi',
            'public_key' => (string) config('payments.culqi.public_key'),
            'checkout_script' => (string) config('payments.culqi.checkout_script'),
            'three_ds_script' => (string) config('payments.culqi.three_ds_script'),
            'title' => (string) config('payments.culqi.title'),
            'currency' => $request->currency,
            'amount' => $request->amountCents,
            'client' => [
                'email' => (string) ($buyer['email'] ?? ''),
                'firstName' => (string) ($buyer['names'] ?? ''),
                'lastName' => (string) ($buyer['surnames'] ?? ''),
            ],
            'payment_methods' => [
                'tarjeta' => true, 'yape' => true, 'billetera' => false,
                'bancaMovil' => false, 'agente' => false, 'cuotealo' => false,
            ],
            'charge_url' => '/api/v1/tienda/pedidos/'.rawurlencode($request->orderCode).'/pago/culqi/cargo',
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
    public function consultarCobro(string $sessionReference): RespuestaCobroPasarela
    {
        // Aún no hay cargo: nada que consultar, sin HTTP.
        if (str_starts_with($sessionReference, self::PENDING_PREFIX)) {
            return new RespuestaCobroPasarela(EstadoCobroPasarela::PendingVerification, 'no_charge', null, null, null, hash('sha256', $sessionReference));
        }

        if (preg_match('/^chr_(test|live)_[A-Za-z0-9]+$/D', $sessionReference) !== 1) {
            throw new PasarelaNoDisponible('Referencia de Culqi no reconocida.');
        }

        $response = $this->enviarPeticionACulqi(fn (): Response => $this->prepararConexionConCulqi()->get($this->leerDireccionApiCulqi().'/v2/charges/'.$sessionReference));

        if (! $response->successful()) {
            throw new PasarelaNoDisponible("Culqi respondió con HTTP {$response->status()}.");
        }

        $body = $response->json();

        if (! is_array($body) || ($body['id'] ?? null) !== $sessionReference) {
            throw new PasarelaNoDisponible('La consulta de Culqi no devolvió el cargo esperado.');
        }

        $refunded = $body['amount_refunded'] ?? 0;
        $hasRefund = ! (is_numeric($refunded) && (int) $refunded === 0) && $refunded !== null && $refunded !== '';

        $outcome = is_array($body['outcome'] ?? null) ? $body['outcome'] : [];
        $outcomeType = is_string($outcome['type'] ?? null) ? $outcome['type'] : '';
        $outcomeCode = is_string($outcome['code'] ?? null) ? $outcome['code'] : '';
        $approved = $outcomeType === 'venta_exitosa' || $outcomeCode === 'AUT0000';
        $denied = ! $approved && $outcomeType !== '' && $outcomeCode !== '';

        $status = match (true) {
            $hasRefund => EstadoCobroPasarela::Reversed,
            ($body['capture'] ?? true) === false => EstadoCobroPasarela::Uncertain,
            $approved => EstadoCobroPasarela::Authorized,
            $denied => EstadoCobroPasarela::Declined,
            default => EstadoCobroPasarela::Uncertain,
        };

        $amount = $body['amount'] ?? null;
        $currency = is_string($body['currency_code'] ?? null) ? strtoupper($body['currency_code']) : null;

        return new RespuestaCobroPasarela(
            $status,
            'outcome:'.($outcomeType !== '' ? $outcomeType : 'none').';paid:'.var_export($body['paid'] ?? null, true),
            $sessionReference,
            (is_int($amount) || is_string($amount)) && preg_match('/^\d{1,14}$/D', (string) $amount) ? (int) $amount : null,
            in_array($currency, ['PEN', 'USD'], true) ? $currency : null,
            hash('sha256', $response->body()),
        );
    }

    /** Culqi no firma sus avisos: no se lee ninguno. Siempre se consulta el cargo. */
    public function leerAviso(array $payload, array $headers): ?DatosAvisoPasarela
    {
        return null;
    }

    /**
     * Crea el cargo (POST /v2/charges). Devuelve la respuesta tal cual; quien llama decide.
     * Puede lanzar ConnectionException (timeout o sin conexión): en ese caso el resultado es desconocido.
     *
     * @param array<string, mixed> $payload
     */
    public function crearCargo(array $payload): Response
    {
        return $this->prepararConexionConCulqi()->post($this->leerDireccionApiCulqi().'/v2/charges', $payload);
    }

    private function prepararConexionConCulqi(): PendingRequest
    {
        $timeout = max(1, (int) config('payments.culqi.timeout'));

        return Http::asJson()->acceptJson()
            ->timeout($timeout)->connectTimeout($timeout)
            ->withToken((string) config('payments.culqi.secret_key'))
            ->withHeaders(['x-culqi-product' => 'online']);
    }

    private function leerDireccionApiCulqi(): string
    {
        return rtrim((string) config('payments.culqi.api_base'), '/');
    }

    private function enviarPeticionACulqi(\Closure $call): Response
    {
        try {
            return $call();
        } catch (ConnectionException) {
            // Sin encadenar la excepción original: puede arrastrar datos de la petición.
            throw new PasarelaNoDisponible('No se pudo conectar con Culqi.');
        }
    }
}
