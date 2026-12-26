<?php

namespace Tests\Feature\Modules\Pagos;

use App\Models\User;
use App\Modules\Pagos\Enums\EstadoCobroPasarela;
use App\Modules\Pagos\Services\ConexionApiCulqi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CulqiGatewayTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPayableOrder;

    private const TOKEN = 'tkn_test_RvtfMbLatXRJrJQo';
    private const CHARGE = 'chr_test_kEazTaQBDtzNdwFr';

    private function useCulqi(): void
    {
        config([
            'payments.culqi_enabled' => true,
            'payments.culqi.public_key' => 'pk_test_abc',
            'payments.culqi.secret_key' => 'sk_test_secreta',
        ]);
    }

    /** Pedido pagable + intento abierto de Culqi. @return array{0:string,1:int,2:int} */
    private function openAttempt(): array
    {
        [$buyer, $code, $orderId] = $this->payableOrder();
        $this->useCulqi();
        $attemptId = (int) $this->postJson("/api/v1/tienda/pedidos/{$code}/pago")->assertCreated()->json('data.attempt_id');

        return [$code, $attemptId, $orderId];
    }

    private function cargo(string $code, array $body): \Illuminate\Testing\TestResponse
    {
        return $this->postJson("/api/v1/tienda/pedidos/{$code}/pago/culqi/cargo", $body);
    }

    private function chargeBody(array $over = []): array
    {
        return array_merge([
            'object' => 'charge', 'id' => self::CHARGE, 'amount' => 5020, 'currency_code' => 'PEN',
            'paid' => false, 'capture' => null, 'state' => null, 'amount_refunded' => 0,
            'outcome' => ['type' => 'venta_exitosa', 'code' => 'AUT0000', 'merchant_message' => 'La operación de venta ha sido autorizada exitosamente'],
        ], $over);
    }

    private function charges(): array
    {
        return Http::recorded(fn (Request $r) => $r->method() === 'POST' && str_contains($r->url(), '/v2/charges'))->all();
    }

    public function test_start_returns_exact_checkout_contract(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        $attempt = DB::table('tienda_intentos_pago')->where('id', $attemptId)->first();

        $this->assertSame('culqi', $attempt->proveedor);
        $this->assertSame('culqi-'.$attempt->idempotency_key, $attempt->referencia_sesion_proveedor);
        $checkout = json_decode($attempt->metadatos_no_sensibles, true)['checkout'];
        $this->assertSame([
            'provider' => 'culqi',
            'public_key' => 'pk_test_abc',
            'checkout_script' => 'https://js.culqi.com/checkout-js',
            'three_ds_script' => 'https://3ds.culqi.com',
            'title' => 'UNDC Posgrado',
            'currency' => 'PEN',
            'amount' => 5020,
            'client' => ['email' => $checkout['client']['email'], 'firstName' => 'Persona', 'lastName' => 'Prueba'],
            'payment_methods' => ['tarjeta' => true, 'yape' => true, 'billetera' => false, 'bancaMovil' => false, 'agente' => false, 'cuotealo' => false],
            'charge_url' => "/api/v1/tienda/pedidos/{$code}/pago/culqi/cargo",
        ], $checkout);
        $this->assertStringNotContainsString('sk_test', $attempt->metadatos_no_sensibles);
    }

    public function test_charge_200_marks_order_paid_and_sends_database_amount(): void
    {
        [$code, $attemptId, $orderId] = $this->openAttempt();
        Http::fake([
            'api.culqi.com/v2/charges' => Http::response($this->chargeBody(), 200),
            'api.culqi.com/v2/charges/*' => Http::response($this->chargeBody(), 200),
        ]);

        $this->cargo($code, [
            'attempt_id' => $attemptId, 'token_id' => self::TOKEN, 'device_fingerprint_id' => 'fp1',
            'amount' => 1, 'monto' => 1,
        ])->assertOk()->assertJsonPath('data.status', 'authorized');

        $this->assertNotNull(DB::table('tienda_pedidos')->where('id', $orderId)->value('pagado_en'));
        $sent = $this->charges()[0][0];
        $this->assertSame(5020, $sent['amount']);
        $this->assertSame('PEN', $sent['currency_code']);
        $this->assertSame(self::TOKEN, $sent['source_id']);
        $this->assertSame("Pedido {$code}", $sent['description']);
        $this->assertSame($code, $sent['metadata']['order_code']);
        $this->assertSame('fp1', $sent['antifraud_details']['device_finger_print_id']);
        $this->assertSame(self::CHARGE, DB::table('tienda_intentos_pago')->where('id', $attemptId)->value('referencia_sesion_proveedor'));
        $this->assertTrue($this->charges()[0][0] !== null);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer sk_test_secreta'));
    }

    public function test_charge_201_requests_3ds_and_stores_nothing(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        $before = DB::table('tienda_intentos_pago')->where('id', $attemptId)->first();
        Http::fake(['api.culqi.com/v2/charges' => Http::response(['user_message' => 'El usuario necesita autenticarse', 'action_code' => 'REVIEW'], 201)]);

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => self::TOKEN])
            ->assertStatus(202)->assertJsonPath('data.action', '3ds');

        $after = DB::table('tienda_intentos_pago')->where('id', $attemptId)->first();
        $this->assertSame($before->referencia_sesion_proveedor, $after->referencia_sesion_proveedor);
        $this->assertSame($before->estado, $after->estado);
    }

    public function test_3ds_parameters_are_forwarded_whitelisted(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        Http::fake(['api.culqi.com/v2/charges' => Http::response(['action_code' => 'REVIEW'], 201)]);

        $this->cargo($code, [
            'attempt_id' => $attemptId, 'token_id' => self::TOKEN,
            'authentication_3ds' => ['eci' => '05', 'xid' => 'x', 'cavv' => 'c', 'protocolVersion' => '2.2.0', 'directoryServerTransactionId' => 'd', 'extra' => 'no'],
        ])->assertStatus(202);

        $sent = $this->charges()[0][0];
        $this->assertSame(['eci' => '05', 'xid' => 'x', 'cavv' => 'c', 'protocolVersion' => '2.2.0', 'directoryServerTransactionId' => 'd'], $sent['authentication_3DS']);
    }

    public function test_card_error_returns_402_and_attempt_stays_open(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        Http::fake([
            'api.culqi.com/v2/charges' => Http::sequence()
                ->push(['object' => 'error', 'type' => 'card_error', 'user_message' => 'Su tarjeta no tiene fondos suficientes.'], 402)
                ->push($this->chargeBody(), 200),
            'api.culqi.com/v2/charges/*' => Http::response($this->chargeBody(), 200),
        ]);

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => self::TOKEN])
            ->assertStatus(402)
            ->assertJsonPath('reason', 'card_declined')
            ->assertJsonPath('message', 'Su tarjeta no tiene fondos suficientes.');
        $this->assertSame('initiated', DB::table('tienda_intentos_pago')->where('id', $attemptId)->value('estado'));

        // Con otro token se puede intentar de nuevo.
        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => 'tkn_test_otroTokenNuevo123'])->assertOk();
    }

    public function test_operacion_denegada_400_is_a_decline_and_attempt_stays_open(): void
    {
        [$code, $attemptId, $orderId] = $this->openAttempt();
        Http::fake([
            'api.culqi.com/v2/charges' => Http::sequence()
                ->push(['object' => 'error', 'type' => 'operacion_denegada', 'code' => 'x', 'user_message' => 'texto no documentado'], 400)
                ->push($this->chargeBody(), 200),
            'api.culqi.com/v2/charges/*' => Http::response($this->chargeBody(), 200),
        ]);

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => self::TOKEN])
            ->assertStatus(402)
            ->assertJsonPath('reason', 'card_declined')
            ->assertJsonPath('message', 'Tu tarjeta fue rechazada. Intenta con otra tarjeta.');
        $this->assertSame('initiated', DB::table('tienda_intentos_pago')->where('id', $attemptId)->value('estado'));
        $this->assertSame('pending', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
        $this->assertSame(0, DB::table('tienda_transacciones_pago')->count());

        // Con otro token el mismo intento se paga.
        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => 'tkn_test_otroTokenNuevo123'])->assertOk();
    }

    public function test_invalid_request_error_400_stays_provider_error(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        Http::fake(['api.culqi.com/v2/charges' => Http::response(['object' => 'error', 'type' => 'invalid_request_error'], 400)]);

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => self::TOKEN])
            ->assertStatus(503)->assertJsonPath('reason', 'provider_error');
    }

    public function test_operacion_denegada_with_500_stays_unknown_and_blocks_retry(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        $calls = 0;
        Http::fake(['api.culqi.com/v2/charges' => function () use (&$calls) {
            $calls++;

            return Http::response(['object' => 'error', 'type' => 'operacion_denegada'], 500);
        }]);

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => self::TOKEN])
            ->assertStatus(503)->assertJsonPath('reason', 'unknown_result');
        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => 'tkn_test_otroTokenNuevo123'])
            ->assertStatus(503)->assertJsonPath('reason', 'unknown_result');
        $this->assertSame(1, $calls);
    }

    public function test_timeout_returns_503_and_second_post_does_not_call_culqi(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        $calls = 0;
        Http::fake(['api.culqi.com/*' => function () use (&$calls) {
            $calls++;
            throw new ConnectionException('timeout');
        }]);

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => self::TOKEN])
            ->assertStatus(503)->assertJsonPath('reason', 'unknown_result');
        $this->assertSame('uncertain', DB::table('tienda_intentos_pago')->where('id', $attemptId)->value('estado'));
        $this->assertSame(1, $calls);

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => 'tkn_test_otroTokenNuevo123'])
            ->assertStatus(503)->assertJsonPath('reason', 'unknown_result');
        $this->assertSame(1, $calls);
    }

    public function test_server_error_is_unknown_result_and_logs_no_secrets(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        Http::fake(['api.culqi.com/v2/charges' => Http::response('boom', 502)]);
        \Illuminate\Support\Facades\Log::spy();

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => self::TOKEN])
            ->assertStatus(503)->assertJsonPath('reason', 'unknown_result');

        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->withArgs(
            fn ($message, $context = []) => ! str_contains(json_encode($context), self::TOKEN)
        );
    }

    public function test_unknown_flag_survives_reconciliation_status_change(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        Http::fake(['api.culqi.com/v2/charges' => Http::response('boom', 500)]);
        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => self::TOKEN])->assertStatus(503);
        // La conciliación puede cambiar el estado a pending_verification: el cobro sigue bloqueado.
        DB::table('tienda_intentos_pago')->where('id', $attemptId)->update(['estado' => 'pending_verification']);

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => self::TOKEN])->assertStatus(503);
        $this->assertCount(1, $this->charges());
    }

    public function test_closed_checkout_without_charge_survives_reconciliation_and_is_reused(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        Http::fake();
        $this->travel(31)->minutes();

        $counts = app(\App\Modules\Pagos\Services\ReconsultarPagosSinResolver::class)->reconsultarPagos();

        $this->assertSame(1, $counts['no_charge']);
        $this->assertSame(0, $counts['verified']);
        $this->assertSame('initiated', DB::table('tienda_intentos_pago')->where('id', $attemptId)->value('estado'));
        Http::assertNothingSent();

        $this->postJson("/api/v1/tienda/pedidos/{$code}/pago")
            ->assertOk()
            ->assertJsonPath('data.attempt_id', $attemptId)
            ->assertJsonPath('data.reused', true)
            ->assertJsonPath('data.checkout.provider', 'culqi');
        $this->assertSame(1, DB::table('tienda_intentos_pago')->count());
    }

    public function test_attempt_stuck_in_pending_verification_without_charge_is_reused(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        DB::table('tienda_intentos_pago')->where('id', $attemptId)->update(['estado' => 'pending_verification']);

        $this->postJson("/api/v1/tienda/pedidos/{$code}/pago")
            ->assertOk()->assertJsonPath('data.attempt_id', $attemptId)->assertJsonPath('data.reused', true);
        $this->assertSame('initiated', DB::table('tienda_intentos_pago')->where('id', $attemptId)->value('estado'));
    }

    public function test_attempt_with_charge_id_stays_blocked(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        DB::table('tienda_intentos_pago')->where('id', $attemptId)->update([
            'estado' => 'pending_verification',
            'metadatos_no_sensibles' => json_encode(['charge_id' => self::CHARGE, 'checkout' => []]),
        ]);

        $this->postJson("/api/v1/tienda/pedidos/{$code}/pago")->assertStatus(409);
        $this->assertSame(1, DB::table('tienda_intentos_pago')->count());

        DB::table('tienda_intentos_pago')->where('id', $attemptId)->update([
            'referencia_sesion_proveedor' => self::CHARGE,
            'metadatos_no_sensibles' => json_encode(['checkout' => []]),
        ]);
        $this->postJson("/api/v1/tienda/pedidos/{$code}/pago")->assertStatus(409);
    }

    public function test_attempt_with_unknown_charge_result_stays_blocked(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        DB::table('tienda_intentos_pago')->where('id', $attemptId)->update([
            'estado' => 'pending_verification',
            'metadatos_no_sensibles' => json_encode(['culqi_charge_unknown' => true, 'checkout' => []]),
        ]);

        $this->postJson("/api/v1/tienda/pedidos/{$code}/pago")->assertStatus(409);
    }

    public function test_attempt_with_stored_charge_is_not_charged_again(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        DB::table('tienda_intentos_pago')->where('id', $attemptId)->update(['referencia_sesion_proveedor' => self::CHARGE, 'estado' => 'pending_verification']);
        Http::fake(['api.culqi.com/v2/charges/*' => Http::response($this->chargeBody(), 200)]);

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => self::TOKEN])
            ->assertOk()->assertJsonPath('data.status', 'authorized');
        $this->assertCount(0, $this->charges());
    }

    public function test_other_user_gets_404_and_no_call(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        $this->actingAs(User::factory()->create());
        Http::fake();

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => self::TOKEN])->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_guest_is_rejected(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        auth()->logout();

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => self::TOKEN])->assertUnauthorized();
    }

    public function test_invalid_token_format_returns_422(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        Http::fake();

        foreach (['abc', 'tkn_prod_abc', 'tkn_test_', 'crd_test_abc123', 'tkn_test_ab cd'] as $token) {
            $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => $token])->assertUnprocessable();
        }
        $this->cargo($code, ['attempt_id' => $attemptId])->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_yape_token_is_accepted(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        Http::fake(['api.culqi.com/v2/charges' => Http::response(['action_code' => 'REVIEW'], 201)]);

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => 'ype_live_0CjjdWhFpEAZlxlz'])->assertStatus(202);
    }

    public function test_closed_attempt_returns_409(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        DB::table('tienda_intentos_pago')->where('id', $attemptId)->update(['estado' => 'declined']);
        Http::fake();

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => self::TOKEN])->assertStatus(409);
        Http::assertNothingSent();
    }

    public function test_endpoint_is_disabled_when_culqi_is_off(): void
    {
        [$code, $attemptId] = $this->openAttempt();
        config(['payments.culqi_enabled' => false]);
        Http::fake();

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => self::TOKEN])->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_query_status_with_pending_reference_makes_no_http_call(): void
    {
        $this->useCulqi();
        Http::fake();

        $result = app(ConexionApiCulqi::class)->consultarCobro('culqi-UNDC-1');

        $this->assertSame(EstadoCobroPasarela::PendingVerification, $result->estadoCobro);
        $this->assertNull($result->referenciaTransaccion);
        Http::assertNothingSent();
    }

    public function test_query_status_paid_rule_is_strict(): void
    {
        $this->useCulqi();
        $gateway = app(ConexionApiCulqi::class);
        $cases = [
            [$this->chargeBody(), EstadoCobroPasarela::Authorized],
            // Cuerpo real de Culqi: venta_exitosa con paid=false sigue siendo pago autorizado.
            [$this->chargeBody(['paid' => false]), EstadoCobroPasarela::Authorized],
            [$this->chargeBody(['paid' => true]), EstadoCobroPasarela::Authorized],
            [$this->chargeBody(['outcome' => ['type' => 'venta_exitosa']]), EstadoCobroPasarela::Authorized],
            [$this->chargeBody(['outcome' => ['code' => 'AUT0000']]), EstadoCobroPasarela::Authorized],
            // Rechazo, sin outcome o con paid=true pero sin outcome: no se acredita.
            [$this->chargeBody(['paid' => false, 'outcome' => ['type' => 'card_declined', 'code' => 'CARD_DECLINED']]), EstadoCobroPasarela::Declined],
            [$this->chargeBody(['paid' => true, 'outcome' => ['type' => 'card_declined', 'code' => 'CARD_DECLINED']]), EstadoCobroPasarela::Declined],
            [array_diff_key($this->chargeBody(['paid' => true]), ['outcome' => 1]), EstadoCobroPasarela::Uncertain],
            [$this->chargeBody(['outcome' => ['type' => 'otro']]), EstadoCobroPasarela::Uncertain],
            [$this->chargeBody(['amount_refunded' => '500', 'paid' => true]), EstadoCobroPasarela::Reversed],
            [$this->chargeBody(['amount_refunded' => '500']), EstadoCobroPasarela::Reversed],
            [$this->chargeBody(['capture' => false]), EstadoCobroPasarela::Uncertain],
        ];

        $current = [];
        Http::fake(['api.culqi.com/*' => function () use (&$current) {
            return Http::response($current, 200);
        }]);

        foreach ($cases as [$body, $expected]) {
            $current = $body;
            $result = $gateway->consultarCobro(self::CHARGE);
            $this->assertSame($expected, $result->estadoCobro, json_encode($body));
            $this->assertSame(self::CHARGE, $result->referenciaTransaccion);
            $this->assertSame(5020, $result->montoCentimos);
            $this->assertSame('PEN', $result->moneda);
        }
    }

    public function test_query_status_rejects_other_charge_id_and_errors(): void
    {
        $this->useCulqi();
        $gateway = app(ConexionApiCulqi::class);

        Http::fake(['api.culqi.com/*' => Http::response($this->chargeBody(['id' => 'chr_test_otro']), 200)]);
        $this->expectException(\App\Modules\Pagos\Exceptions\PasarelaNoDisponible::class);
        $gateway->consultarCobro(self::CHARGE);
    }

    public function test_wrong_amount_from_provider_is_not_credited(): void
    {
        [$code, $attemptId, $orderId] = $this->openAttempt();
        $body = $this->chargeBody(['amount' => 100]);
        Http::fake([
            'api.culqi.com/v2/charges' => Http::response($body, 200),
            'api.culqi.com/v2/charges/*' => Http::response($body, 200),
        ]);

        $this->cargo($code, ['attempt_id' => $attemptId, 'token_id' => self::TOKEN])->assertOk();
        $this->assertNull(DB::table('tienda_pedidos')->where('id', $orderId)->value('pagado_en'));
    }

    public function test_notification_endpoint_ignores_culqi_and_credits_nothing(): void
    {
        [$code, $attemptId, $orderId] = $this->openAttempt();
        Http::fake();

        $this->postJson('/api/v1/pagos/notificaciones/culqi', ['type' => 'charge.creation.succeeded', 'data' => ['id' => self::CHARGE]])
            ->assertStatus(202);
        $this->assertNull(DB::table('tienda_pedidos')->where('id', $orderId)->value('pagado_en'));
        Http::assertNothingSent();
        $this->assertNull(app(ConexionApiCulqi::class)->leerAviso([], []));
    }

    public function test_order_exposes_payment_provider(): void
    {
        [, $code] = $this->payableOrder();
        $this->useCulqi();
        $this->getJson("/api/v1/tienda/pedidos/{$code}")->assertOk()->assertJsonPath('data.payment_provider', 'culqi');
    }

    public function test_csp_includes_culqi_origins_only_when_active(): void
    {
        $this->useCulqi();
        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        // Verificación 3DS: la librería de Culqi envía formularios al verificador del banco (Cardinal) y la
        // respuesta vuelve por api.culqi.com dentro de un iframe. Si falta un permiso, el pago se queda cargando.
        foreach (['centinelapi.cardinalcommerce.com', 'centinelapistag.cardinalcommerce.com', 'client.cardinaltrusted.com', 'cas.client.cardinaltrusted.com'] as $verificadorDelBanco) {
            $this->assertMatchesRegularExpression("/form-action 'self' [^;]*https:\/\/".preg_quote($verificadorDelBanco, '/').'/', $csp);
        }
        $this->assertMatchesRegularExpression('/frame-src [^;]*https:\/\/api\.culqi\.com/', $csp);
        $this->assertStringContainsString('https://js.culqi.com', $csp);
        $this->assertStringContainsString('https://api.culqi.com', $csp);
        $this->assertStringContainsString('https://checkout.culqi.com', $csp);
        $this->assertStringContainsString('https://static.culqi.com', $csp);

        config(['payments.culqi_enabled' => false]);
        $this->assertStringNotContainsString('culqi', $this->get('/')->headers->get('Content-Security-Policy'));
    }

    public function test_config_is_off_by_default_and_validates_culqi_keys(): void
    {
        $load = function (array $env): array {
            // Se parte de un entorno sin estas variables y al final se restaura el valor previo (no se borra).
            $keys = ['CULQI_ENABLED', 'CULQI_PUBLIC_KEY', 'CULQI_SECRET_KEY'];
            $saved = [];
            foreach ($keys as $k) {
                $saved[$k] = [getenv($k), $_ENV[$k] ?? null, $_SERVER[$k] ?? null];
                putenv($k); unset($_ENV[$k], $_SERVER[$k]);
            }
            foreach ($env as $k => $v) {
                putenv("$k=$v"); $_ENV[$k] = $v; $_SERVER[$k] = $v;
            }
            try {
                return require config_path('payments.php');
            } finally {
                foreach (array_unique(array_merge($keys, array_keys($env))) as $k) {
                    [$g, $e, $s] = $saved[$k] ?? [false, null, null];
                    $g === false ? putenv($k) : putenv("$k=$g");
                    if ($e === null) { unset($_ENV[$k]); } else { $_ENV[$k] = $e; }
                    if ($s === null) { unset($_SERVER[$k]); } else { $_SERVER[$k] = $s; }
                }
            }
        };

        $this->assertFalse($load([])['culqi_enabled']);
        $ok = ['CULQI_ENABLED' => 'true', 'CULQI_PUBLIC_KEY' => 'pk_test_a', 'CULQI_SECRET_KEY' => 'sk_test_b'];
        $this->assertTrue($load($ok)['culqi_enabled']);
        $this->assertFalse($load(array_merge($ok, ['CULQI_SECRET_KEY' => 'pk_test_b']))['culqi_enabled']);
        $this->assertFalse($load(array_merge($ok, ['CULQI_PUBLIC_KEY' => '']))['culqi_enabled']);
        $this->assertFalse($load(array_merge($ok, ['CULQI_ENABLED' => 'false']))['culqi_enabled']);
    }
}
