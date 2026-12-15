<?php

namespace App\Modules\Pagos\Services;

use App\Modules\Pagos\Contracts\EmbeddedCheckoutGateway;
use App\Modules\Pagos\Data\NotificationReference;
use App\Modules\Pagos\Data\PaymentSession;
use App\Modules\Pagos\Data\PaymentSessionRequest;
use App\Modules\Pagos\Data\ProviderStatusResult;
use App\Modules\Pagos\Enums\TransactionStatus;
use App\Modules\Pagos\Exceptions\PaymentGatewayUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Pay-me Checkout Web (Flex). Los errores nunca incluyen secreto, token ni cuerpos del proveedor.
 */
final class PaymeFlexGateway implements EmbeddedCheckoutGateway
{
    /** Estado de Pay-me → estado propio. Lo que no esté aquí queda como incierto. */
    private const STATES = [
        'REGISTRADO' => TransactionStatus::PendingVerification,
        'PENDIENTE' => TransactionStatus::PendingVerification,
        'AUTORIZADO' => TransactionStatus::Authorized,
        'LIQUIDADO' => TransactionStatus::Settled,
        'DEPOSITADO' => TransactionStatus::Settled,
        'DENEGADO' => TransactionStatus::Declined,
        'CANCELADO' => TransactionStatus::Cancelled,
        'EXPIRADO' => TransactionStatus::Expired,
        'EXTORNADO' => TransactionStatus::Reversed,
        'INVALIDO' => TransactionStatus::Invalid,
    ];

    /** Moneda propia → código ISO numérico. */
    private const CURRENCIES = ['PEN' => '604'];

    private const SCOPE = 'create:token post:charges get:charges delete:charges';

    public function name(): string
    {
        return 'payme';
    }

    public function createSession(PaymentSessionRequest $request): PaymentSession
    {
        // 12 dígitos aleatorios: único por intento (índice proveedor + referencia) sin depender del id local.
        return $this->refreshSession($request, (string) random_int(100_000_000_000, 999_999_999_999));
    }

    public function refreshSession(PaymentSessionRequest $request, string $sessionReference): PaymentSession
    {
        $payload = $this->payload($request, $sessionReference);
        $nonce = $this->requestNonce();
        $origin = $this->environment('flex_origin');
        $checkout = [
            'nonce' => $nonce,
            'payload' => $payload,
            'flex_js' => $origin.'/flex-payment-forms.min.js',
            'flex_css' => $origin.'/main-flex-payment-forms.css',
        ];

        if (config('payments.payme.methods') !== []) {
            $checkout['methods'] = config('payments.payme.methods');
        }

        return new PaymentSession($sessionReference, $checkout);
    }

    public function queryStatus(string $sessionReference): ProviderStatusResult
    {
        $transactionId = $this->knownTransactionId($sessionReference);
        $url = $this->environment('api').'/charges/'.rawurlencode((string) config('payments.payme.merchant_code'))
            .'/'.rawurlencode($sessionReference).'/'.rawurlencode($transactionId);
        $response = $this->authorized(fn (PendingRequest $http): Response => $http->get($url));
        $body = $response->json();

        $all = data_get($body, 'operation.transactions');
        $all = is_array($all) ? array_values($all) : [];
        $transaction = collect($all)
            ->first(fn ($item): bool => is_array($item) && (string) ($item['transaction_id'] ?? '') === $transactionId);
        // Una única transacción sin identificador corresponde a la consultada.
        if ($transaction === null && count($all) === 1 && ! isset($all[0]['transaction_id'])) {
            $transaction = $all[0];
        }

        if (! is_array($transaction)) {
            throw new PaymentGatewayUnavailable('La consulta de Pay-me no devolvió la transacción esperada.');
        }

        $state = (string) ($transaction['state'] ?? '');

        // La ubicación de monto y moneda en la consulta debe confirmarse en sandbox; si faltan, no se acredita.
        $amount = $transaction['amount']
            ?? data_get($body, 'operation.amount') ?? data_get($body, 'operation.payment_details.amount');
        $currency = $transaction['currency']
            ?? data_get($body, 'operation.currency') ?? data_get($body, 'operation.payment_details.currency');

        return new ProviderStatusResult(
            self::STATES[$this->normalizeState($state)] ?? TransactionStatus::Uncertain,
            $state,
            $transactionId,
            // Centavos enteros; un decimal ("10.50") es ambiguo y se descarta.
            (is_int($amount) || is_string($amount)) && preg_match('/^\d{1,14}$/D', (string) $amount) ? (int) $amount : null,
            $this->currencyFromProvider($currency),
            hash('sha256', $response->body()),
        );
    }

    /** Sin el cuerpo crudo no hay firma que verificar. */
    public function parseNotification(array $payload, array $headers): ?NotificationReference
    {
        return null;
    }

    public function parseRawNotification(string $rawBody, array $headers): ?NotificationReference
    {
        $data = json_decode($rawBody, true);
        $operation = data_get($data, 'merchant_operation_number');
        $transactionId = data_get($data, 'transaction.transaction_id');
        $state = data_get($data, 'transaction.state');

        if (! $this->isReference($operation) || ! $this->isReference($transactionId)
            || data_get($data, 'merchant_code') !== config('payments.payme.merchant_code')) {
            return null;
        }

        // Se incluye el estado: PENDIENTE y luego AUTORIZADO de la misma transacción son dos eventos.
        $key = $operation.':'.$transactionId.':'.$this->normalizeState(is_string($state) ? $state : '');

        return new NotificationReference(
            strlen($key) > 150 ? hash('sha256', $key) : $key,
            (string) $operation,
            $this->signatureIsValid($rawBody, $headers),
            (string) $transactionId,
        );
    }

    private function signatureIsValid(string $rawBody, array $headers): bool
    {
        $header = array_change_key_case($headers)['signature'] ?? null;
        $signature = base64_decode((string) (is_array($header) ? ($header[0] ?? '') : $header), true);
        $path = (string) config('payments.payme.public_key_path');
        $path = str_starts_with($path, '/') ? $path : base_path($path);

        if ($signature === false || $signature === '' || ! is_file($path) || ! is_readable($path)) {
            return false;
        }

        $publicKey = openssl_pkey_get_public((string) file_get_contents($path));

        return $publicKey !== false
            && openssl_verify($rawBody, $signature, $publicKey, OPENSSL_ALGO_SHA512) === 1;
    }

    private function isReference(mixed $value): bool
    {
        return (is_string($value) || is_int($value)) && preg_match('/^[A-Za-z0-9._-]{1,100}$/D', (string) $value) === 1;
    }

    private function normalizeState(string $state): string
    {
        return strtr(mb_strtoupper(trim($state)), ['Á' => 'A']);
    }

    private function currencyFromProvider(mixed $currency): ?string
    {
        foreach (self::CURRENCIES as $own => $numeric) {
            if ($currency === $own || (string) (is_scalar($currency) ? $currency : '') === $numeric) {
                return $own;
            }
        }

        return null;
    }

    /** El identificador de transacción llega en la notificación firmada; sin él no se puede consultar. */
    private function knownTransactionId(string $sessionReference): string
    {
        $metadata = DB::table('tienda_intentos_pago')
            ->where('proveedor', $this->name())
            ->where('referencia_sesion_proveedor', $sessionReference)
            ->value('metadatos_no_sensibles');
        $id = data_get(json_decode((string) $metadata, true), 'transaction_reference');

        if (! is_string($id) || $id === '') {
            throw new PaymentGatewayUnavailable('Aún no se conoce la transacción de Pay-me para consultar.');
        }

        return $id;
    }

    private function payload(PaymentSessionRequest $request, string $sessionReference): array
    {
        $currency = self::CURRENCIES[$request->currency]
            ?? throw new PaymentGatewayUnavailable('Moneda no admitida por Pay-me.');
        $defaults = config('payments.payme.billing_defaults');
        $buyer = static function (string $field) use ($request, $defaults): string {
            $value = trim((string) ($request->buyer[$field] ?? ''));

            return $value !== '' ? $value : (string) ($defaults[$field] ?? '');
        };

        return [
            'action' => 'authorize',
            'channel' => 'ecommerce',
            'merchant_code' => (string) config('payments.payme.merchant_code'),
            'merchant_operation_number' => $sessionReference,
            'payment_method' => (object) [],
            'payment_details' => [
                'amount' => (string) $request->amountCents,
                'currency' => $currency,
                'billing' => [
                    'first_name' => $buyer('names'),
                    'last_name' => $buyer('surnames'),
                    'email' => $buyer('email'),
                    'phone' => [
                        'country_code' => '+'.ltrim($buyer('phone_country_code'), '+'),
                        'subscriber' => $buyer('phone'),
                    ],
                    'location' => [
                        'line_1' => $buyer('address_line_1'),
                        'line_2' => $buyer('address_line_2'),
                        'city' => $buyer('city'),
                        'state' => $buyer('region'),
                        'country' => $this->countryName($buyer('country')),
                    ],
                ],
                'additional_fields' => ['external_id' => $request->orderCode],
            ],
        ];
    }

    /** Pay-me usa en sus ejemplos el nombre del país («Peru»), no el código de dos letras que guardamos. */
    private function countryName(string $value): string
    {
        $code = strtoupper($value);

        if ($code === 'PE') {
            return 'Peru';
        }

        return strlen($code) === 2 && class_exists(\Locale::class)
            ? \Locale::getDisplayRegion('-'.$code, 'en')
            : $value;
    }

    private function requestNonce(): string
    {
        // Cuerpo obligatorio según la documentación de Pay-me (Generar Nonce): cuatro campos.
        // PAYME_NONCE_BODY, si se define, permite ajustar los valores sin cambiar el código.
        $configured = json_decode((string) config('payments.payme.nonce_body'), true);
        $body = array_merge([
            'action' => 'create.nonce',
            'audience' => $this->audience(),
            'client_id' => config('payments.payme.client_id'),
            'scope' => 'post:charges',
        ], is_array($configured) ? $configured : []);
        // El nonce se pide al servidor de autenticación (auth), no al de la API.
        $url = $this->environment('auth').'/nonce';
        $nonce = $this->authorized(fn (PendingRequest $http): Response => $http
            ->withBody(json_encode($body), 'application/json')->post($url))->json('nonce');

        if (! is_string($nonce) || $nonce === '') {
            throw new PaymentGatewayUnavailable('Pay-me no devolvió un nonce.');
        }

        return $nonce;
    }

    /** Llama con Bearer; ante un 401 descarta el token guardado y reintenta una sola vez. */
    private function authorized(\Closure $call): Response
    {
        $attempt = fn (): Response => $this->send(fn (): Response => $call($this->http()->withToken($this->token())));
        $response = $attempt();

        if ($response->status() === 401) {
            Cache::forget($this->tokenCacheKey());
            $response = $attempt();
        }

        if (! $response->successful()) {
            throw new PaymentGatewayUnavailable("Pay-me respondió con HTTP {$response->status()}.");
        }

        return $response;
    }

    private function token(): string
    {
        $cached = Cache::get($this->tokenCacheKey());

        if (is_string($cached)) {
            return Crypt::decryptString($cached);
        }

        $response = $this->send(fn (): Response => $this->http()->post($this->environment('auth').'/token', [
            'action' => 'authorize',
            'grant_type' => 'client_credentials',
            'audience' => $this->audience(),
            'client_id' => config('payments.payme.client_id'),
            'client_secret' => config('payments.payme.client_secret'),
            'scope' => self::SCOPE,
        ]));
        $token = $response->successful() ? $response->json('access_token') : null;

        if (! is_string($token) || $token === '') {
            throw new PaymentGatewayUnavailable("Pay-me no entregó el token (HTTP {$response->status()}).");
        }

        $seconds = (int) $response->json('expires_in') - 60;
        if ($seconds > 0) {
            Cache::put($this->tokenCacheKey(), Crypt::encryptString($token), $seconds);
        }

        return $token;
    }

    /** Pay-me solo acepta el audience con barra final: https://api.preprod.alignet.io/ o https://api.alignet.io/. */
    private function audience(): string
    {
        return rtrim((string) $this->environment('api'), '/').'/';
    }

    private function tokenCacheKey(): string
    {
        return 'pagos:payme:token:'.hash('sha256', config('payments.payme.env').'|'.config('payments.payme.client_id'));
    }

    private function http(): PendingRequest
    {
        $timeout = max(1, (int) config('payments.payme.timeout'));

        return Http::asJson()->acceptJson()->timeout($timeout)->connectTimeout($timeout)
            ->withHeaders(['ALG-API-VERSION' => (string) config('payments.payme.api_version')]);
    }

    private function send(\Closure $call): Response
    {
        try {
            return $call();
        } catch (ConnectionException) {
            // Sin encadenar la excepción original: puede arrastrar datos de la petición.
            throw new PaymentGatewayUnavailable('No se pudo conectar con Pay-me.');
        }
    }

    private function environment(string $key): string
    {
        return (string) config('payments.payme.environments.'.config('payments.payme.env').'.'.$key)
            ?: throw new PaymentGatewayUnavailable('Ambiente de Pay-me no configurado.');
    }
}
