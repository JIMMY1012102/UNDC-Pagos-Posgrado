<?php

namespace Tests\Feature\Modules\Pagos;

use App\Http\Middleware\SecurityHeaders;
use App\Modules\Pagos\Contracts\PaymentGateway;
use App\Modules\Pagos\Enums\TransactionStatus;
use App\Modules\Pagos\Exceptions\PaymentGatewayUnavailable;
use App\Modules\Pagos\Services\PaymeFlexGateway;
use App\Modules\Pagos\Services\UnavailablePaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaymeFlexGatewayTest extends TestCase
{
    use CreatesPayableOrder;
    use RefreshDatabase;

    private const SECRET = 'secreto-de-prueba';

    private const TOKEN = 'token-de-prueba';

    private ?\OpenSSLAsymmetricKey $privateKey = null;

    private string $publicKeyPath;

    private string $providerState = 'AUTORIZADO';

    private int $queryHttpStatus = 200;

    private ?string $providerAmount = '5020';

    protected function setUp(): void
    {
        parent::setUp();

        $this->privateKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->publicKeyPath = tempnam(storage_path('framework/testing'), 'pem');
        file_put_contents($this->publicKeyPath, openssl_pkey_get_details($this->privateKey)['key']);
        config([
            'payments.payme.env' => 'preprod',
            'payments.payme.client_id' => 'cliente-prueba',
            'payments.payme.client_secret' => self::SECRET,
            'payments.payme.merchant_code' => 'comercio-prueba',
            'payments.payme.public_key_path' => $this->publicKeyPath,
            'payments.payme.methods' => [],
        ]);

        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            if (str_ends_with($request->url(), '/token')) {
                return Http::response(['access_token' => self::TOKEN, 'expires_in' => 8600]);
            }
            if (str_ends_with($request->url(), '/nonce')) {
                return Http::response(['nonce' => 'nonce-'.Http::recorded()->count(), 'expires_in' => 30]);
            }
            $parts = explode('/', $request->url());

            return Http::response(['operation' => ['transactions' => [array_filter([
                'transaction_id' => end($parts),
                'state' => $this->providerState,
                'amount' => $this->providerAmount,
                'currency' => '604',
            ])]]], $this->queryHttpStatus);
        });
    }

    protected function tearDown(): void
    {
        @unlink($this->publicKeyPath);
        parent::tearDown();
    }

    private function startPayment(string $code): TestResponse
    {
        return $this->postJson("/api/v1/tienda/pedidos/{$code}/pago");
    }

    private function notify(string $operation, string $state = 'AUTORIZADO', ?string $signature = null, string $transaction = 'TX-1'): TestResponse
    {
        // Espaciado propio: la firma debe verificarse sobre estos bytes exactos.
        $body = "{ \"merchant_code\": \"comercio-prueba\",  \"merchant_operation_number\": \"{$operation}\",\n"
            ."\"transaction\": {\"transaction_id\": \"{$transaction}\", \"state\": \"{$state}\"} }";
        if ($signature === null) {
            openssl_sign($body, $raw, $this->privateKey, OPENSSL_ALGO_SHA512);
            $signature = base64_encode($raw);
        }

        return $this->call('POST', '/api/v1/pagos/notificaciones/payme', server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_SIGNATURE' => $signature,
        ], content: $body);
    }

    private function attempt(int $orderId): ?object
    {
        return DB::table('tienda_intentos_pago')->where('pedido_id', $orderId)->first();
    }

    private function requestsTo(string $suffix): int
    {
        return Http::recorded(fn (Request $request) => str_ends_with($request->url(), $suffix))->count();
    }

    public function test_gateway_is_selected_only_when_enabled(): void
    {
        config(['payments.payme_enabled' => false]);
        $this->assertInstanceOf(UnavailablePaymentGateway::class, app(PaymentGateway::class));

        config(['payments.payme_enabled' => true]);
        $this->assertInstanceOf(PaymeFlexGateway::class, app(PaymentGateway::class));
    }

    public function test_enabled_flag_requires_every_credential(): void
    {
        $values = [
            'PAYME_ENABLED' => 'true', 'PAYME_ENV' => 'preprod', 'PAYME_CLIENT_ID' => 'a',
            'PAYME_CLIENT_SECRET' => 'b', 'PAYME_MERCHANT_CODE' => 'c', 'PAYME_PUBLIC_KEY_PATH' => 'd',
        ];
        $previous = [$_ENV, $_SERVER];
        $enabled = function (array $override) use ($values): bool {
            foreach (array_merge($values, $override) as $key => $value) {
                $_ENV[$key] = $_SERVER[$key] = $value;
            }

            return (require config_path('payments.php'))['payme_enabled'];
        };

        try {
            $this->assertTrue($enabled([]));
            foreach (['PAYME_CLIENT_ID', 'PAYME_CLIENT_SECRET', 'PAYME_MERCHANT_CODE', 'PAYME_PUBLIC_KEY_PATH'] as $key) {
                $this->assertFalse($enabled([$key => '']), $key);
            }
            $this->assertFalse($enabled(['PAYME_ENABLED' => 'false']));
            $this->assertFalse($enabled(['PAYME_ENV' => 'prod']));
        } finally {
            [$_ENV, $_SERVER] = $previous;
        }
    }

    public function test_disabled_blocks_payment_and_notification_without_calling_payme(): void
    {
        [, $code, $orderId] = $this->payableOrder();
        config(['payments.payme_enabled' => false]);

        $this->startPayment($code)->assertServiceUnavailable();
        $this->notify('123456789012')->assertNotFound();

        $this->assertNull($this->attempt($orderId));
        Http::assertNothingSent();
    }

    public function test_session_builds_payload_and_caches_token(): void
    {
        [, $code, $orderId] = $this->payableOrder();

        $response = $this->startPayment($code)->assertCreated();
        $checkout = $response->json('data.checkout');
        $reference = $this->attempt($orderId)->referencia_sesion_proveedor;

        $this->assertMatchesRegularExpression('/^\d{12}$/', $reference);
        $this->assertSame($reference, $checkout['payload']['merchant_operation_number']);
        $this->assertSame('authorize', $checkout['payload']['action']);
        $this->assertSame('ecommerce', $checkout['payload']['channel']);
        $this->assertSame('5020', $checkout['payload']['payment_details']['amount']);
        $this->assertSame('604', $checkout['payload']['payment_details']['currency']);
        $this->assertSame($code, $checkout['payload']['payment_details']['additional_fields']['external_id']);
        $this->assertSame('+51', $checkout['payload']['payment_details']['billing']['phone']['country_code']);
        $this->assertSame('Peru', $checkout['payload']['payment_details']['billing']['location']['country']);
        $this->assertNotEmpty($checkout['payload']['payment_details']['billing']['location']['line_2']);
        $this->assertStringContainsString('"payment_method":{}', $response->getContent());
        $this->assertSame('https://flex.dev.pay-me.cloud/flex-payment-forms.min.js', $checkout['flex_js']);
        $this->assertStringNotContainsString(self::SECRET, $response->getContent());
        $this->assertStringNotContainsString(self::TOKEN, $response->getContent());
        Http::assertSent(fn (Request $request) => $request->url() === 'https://auth.preprod.alignet.io/token'
            && $request->hasHeader('ALG-API-VERSION', '1709847567')
            && $request['grant_type'] === 'client_credentials'
            && $request['audience'] === 'https://api.preprod.alignet.io/');
        Http::assertSent(fn (Request $request) => $request->url() === 'https://auth.preprod.alignet.io/nonce'
            && $request['action'] === 'create.nonce'
            && $request['audience'] === 'https://api.preprod.alignet.io/'
            && $request['scope'] === 'post:charges'
            && filled($request['client_id']));

        // Reabrir: misma operación, nonce nuevo, token reutilizado.
        $again = $this->startPayment($code)->assertOk()->json('data.checkout');
        $this->assertSame($reference, $again['payload']['merchant_operation_number']);
        $this->assertNotSame($checkout['nonce'], $again['nonce']);
        $this->assertSame(1, $this->requestsTo('/token'));
        $this->assertSame(2, $this->requestsTo('/nonce'));
    }

    public function test_missing_buyer_data_uses_configured_defaults(): void
    {
        [, $code, $orderId] = $this->payableOrder();
        DB::table('tienda_pedidos')->where('id', $orderId)->update([
            'comprador_telefono' => null, 'comprador_direccion_linea_1' => null,
        ]);

        $billing = $this->startPayment($code)->assertCreated()->json('data.checkout.payload.payment_details.billing');

        $this->assertSame('000000000', $billing['phone']['subscriber']);
        $this->assertSame('No especificado', $billing['location']['line_1']);
    }

    public function test_query_maps_provider_states_and_never_guesses_the_amount(): void
    {
        [, $code, $orderId] = $this->payableOrder();
        $this->startPayment($code);
        $reference = $this->attempt($orderId)->referencia_sesion_proveedor;
        DB::table('tienda_intentos_pago')->where('pedido_id', $orderId)
            ->update(['metadatos_no_sensibles' => json_encode(['transaction_reference' => 'TX-1'])]);

        foreach ([
            'AUTORIZADO' => TransactionStatus::Authorized, 'LIQUIDADO' => TransactionStatus::Settled,
            'DEPOSITADO' => TransactionStatus::Settled, 'CANCELADO' => TransactionStatus::Cancelled,
            'EXPIRADO' => TransactionStatus::Expired, 'Denegado' => TransactionStatus::Declined,
            'REGISTRADO' => TransactionStatus::PendingVerification, 'PENDIENTE' => TransactionStatus::PendingVerification,
            'OTRO' => TransactionStatus::Uncertain,
        ] as $state => $expected) {
            $this->providerState = $state;
            $result = app(PaymeFlexGateway::class)->queryStatus($reference);
            $this->assertSame($expected, $result->status, $state);
        }
        $this->assertSame(5020, $result->amountCents);
        $this->assertSame('PEN', $result->currency);

        $this->providerAmount = '50.20';
        $this->assertNull(app(PaymeFlexGateway::class)->queryStatus($reference)->amountCents);
    }

    public function test_query_without_known_transaction_fails_closed(): void
    {
        $this->expectException(PaymentGatewayUnavailable::class);

        app(PaymeFlexGateway::class)->queryStatus('123456789012');
    }

    public function test_signed_notification_pays_after_server_query_and_is_idempotent(): void
    {
        [, $code, $orderId] = $this->payableOrder();
        $this->startPayment($code);
        $reference = $this->attempt($orderId)->referencia_sesion_proveedor;

        $this->providerState = 'PENDIENTE';
        $this->notify($reference, 'PENDIENTE')->assertOk()->assertJsonPath('status', 'processed');
        $this->assertSame('pending', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));

        $this->providerState = 'AUTORIZADO';
        $this->notify($reference)->assertOk()->assertJsonPath('status', 'processed');
        $this->notify($reference)->assertOk()->assertJsonPath('status', 'duplicate');

        $this->assertSame('paid', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
        $this->assertSame(1, DB::table('tienda_pagos_aplicados_pedidos')->where('pedido_id', $orderId)->count());
    }

    public function test_failed_query_asks_for_retry_and_the_retry_is_processed(): void
    {
        [, $code, $orderId] = $this->payableOrder();
        $this->startPayment($code);
        $reference = $this->attempt($orderId)->referencia_sesion_proveedor;

        $this->queryHttpStatus = 500;
        $this->notify($reference)->assertServiceUnavailable();
        $this->startPayment($code)->assertConflict()->assertJsonPath('reason', 'payment_in_progress');

        $this->queryHttpStatus = 200;
        $this->notify($reference)->assertOk()->assertJsonPath('status', 'processed');
        $this->assertSame('paid', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
    }

    public function test_invalid_signature_never_queries_nor_pays(): void
    {
        [, $code, $orderId] = $this->payableOrder();
        $this->startPayment($code);
        $reference = $this->attempt($orderId)->referencia_sesion_proveedor;

        $this->notify($reference, signature: base64_encode('firma falsa'))
            ->assertAccepted()->assertJsonPath('status', 'rejected');

        $this->assertSame(0, $this->requestsTo('/TX-1'));
        $this->assertSame('pending', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
        $this->assertSame(0, DB::table('tienda_eventos_notificacion_pago')->count());
    }

    public function test_csp_adds_flex_domain_only_when_enabled(): void
    {
        config(['payments.payme_enabled' => false]);
        $this->get('/tienda/catalogo')->assertHeader('Content-Security-Policy', SecurityHeaders::CSP);

        config([
            'payments.payme_enabled' => true,
            'payments.payme.csp.frame-src' => ['https://form.example.test', '*', 'https://x.test; script-src *'],
        ]);
        $csp = $this->get('/tienda/catalogo')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self' 'unsafe-inline' https://flex.dev.pay-me.cloud;", $csp);
        $this->assertStringContainsString("https://fonts.googleapis.com https://flex.dev.pay-me.cloud;", $csp);
        $this->assertStringEndsWith("frame-src 'self' https://form.example.test", $csp);
        $this->assertStringNotContainsString('*', $csp);

        config(['payments.payme.env' => 'production']);
        $this->assertStringContainsString('https://flex.alignet.io', $this->get('/tienda/catalogo')->headers->get('Content-Security-Policy'));
    }
}
