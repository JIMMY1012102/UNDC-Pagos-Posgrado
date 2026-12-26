<?php

namespace Tests\Feature\Modules\Pagos;

use App\Models\User;
use App\Modules\Pagos\Contracts\PasarelaPago;
use App\Modules\Pagos\Exceptions\PasarelaNoDisponible;
use App\Modules\Pagos\Exceptions\PedidoNoSePuedePagar;
use App\Modules\Pagos\Exceptions\CobroEnLineaApagado;
use App\Modules\Pagos\Services\PrepararFormularioPago;
use App\Modules\Pagos\Services\PasarelaApagada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StartPaymentAttemptTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPayableOrder;

    public function test_disabled_payments_are_rejected(): void
    {
        [$buyer, $code, $orderId] = $this->payableOrder();
        config(['payments.culqi_enabled' => false]);
        $this->fakeGateway();

        try {
            app(PrepararFormularioPago::class)->prepararFormulario($buyer->id, $code);
            $this->fail('Se esperaba CobroEnLineaApagado.');
        } catch (CobroEnLineaApagado) {
            $this->assertSame(0, DB::table('tienda_intentos_pago')->where('pedido_id', $orderId)->count());
        }
    }

    public function test_starts_one_attempt_and_stores_session_reference(): void
    {
        [$buyer, $code, $orderId] = $this->payableOrder();
        $this->fakeGateway();

        $result = app(PrepararFormularioPago::class)->prepararFormulario($buyer->id, $code);

        $this->assertDatabaseHas('tienda_intentos_pago', [
            'pedido_id' => $orderId,
            'estado' => 'initiated',
            'canal' => 'gateway',
            'proveedor' => 'fake',
            'referencia_sesion_proveedor' => 'FAKE-'.$code.'-1',
            'monto_solicitado' => '50.20',
        ]);
        $this->assertSame(5020, $result['checkout']['amount_cents']);
    }

    public function test_second_call_reuses_attempt_without_calling_gateway(): void
    {
        [$buyer, $code, $orderId] = $this->payableOrder();
        $gateway = $this->fakeGateway();
        $service = app(PrepararFormularioPago::class);

        $service->prepararFormulario($buyer->id, $code);
        $result = $service->prepararFormulario($buyer->id, $code);

        $this->assertTrue($result['reused']);
        $this->assertSame(1, $gateway->createCalls);
        $this->assertSame(1, DB::table('tienda_intentos_pago')->where('pedido_id', $orderId)->count());
    }

    public function test_other_users_order_is_not_found(): void
    {
        [$buyer, $code] = $this->payableOrder();
        $this->fakeGateway();

        try {
            app(PrepararFormularioPago::class)->prepararFormulario(User::factory()->create()->id, $code);
            $this->fail('Se esperaba PedidoNoSePuedePagar.');
        } catch (PedidoNoSePuedePagar $exception) {
            $this->assertSame('order_not_found', $exception->motivo);
        }
    }

    public function test_expired_order_is_not_payable(): void
    {
        [$buyer, $code, $orderId] = $this->payableOrder();
        DB::table('tienda_pedidos')->where('id', $orderId)->update(['vence_en' => now()->subSecond()]);
        $this->fakeGateway();

        try {
            app(PrepararFormularioPago::class)->prepararFormulario($buyer->id, $code);
            $this->fail('Se esperaba PedidoNoSePuedePagar.');
        } catch (PedidoNoSePuedePagar $exception) {
            $this->assertSame('order_not_payable', $exception->motivo);
        }
    }

    public function test_incomplete_snapshot_is_rejected(): void
    {
        [$buyer, $code, $orderId] = $this->payableOrder();
        DB::table('tienda_pedidos')->where('id', $orderId)->update(['comprador_telefono' => null]);
        $this->fakeGateway();

        try {
            app(PrepararFormularioPago::class)->prepararFormulario($buyer->id, $code);
            $this->fail('Se esperaba PedidoNoSePuedePagar.');
        } catch (PedidoNoSePuedePagar $exception) {
            $this->assertSame('buyer_snapshot_incomplete', $exception->motivo);
        }
    }

    public function test_gateway_failure_marks_attempt_failed(): void
    {
        [$buyer, $code, $orderId] = $this->payableOrder();
        $gateway = $this->fakeGateway();
        $gateway->failCreate = true;

        try {
            app(PrepararFormularioPago::class)->prepararFormulario($buyer->id, $code);
            $this->fail('Se esperaba PasarelaNoDisponible.');
        } catch (PasarelaNoDisponible) {
            $attempt = DB::table('tienda_intentos_pago')->where('pedido_id', $orderId)->first();
            $this->assertSame('failed', $attempt->estado);
            $this->assertNotNull($attempt->finalizado_en);
        }
    }

    public function test_container_defaults_to_unavailable_gateway(): void
    {
        $this->assertInstanceOf(PasarelaApagada::class, app(PasarelaPago::class));
    }
}
