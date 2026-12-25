<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Data\DatosAvisoPasarela;
use App\Modules\Pagos\Data\RespuestaCobroPasarela;
use App\Modules\Pagos\Enums\EstadoCobroPasarela;
use App\Modules\Pagos\Services\PrepararFormularioPago;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentEndpointsTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPayableOrder;

    public function test_guest_cannot_start_payment(): void
    {
        [, $code] = $this->payableOrder();
        auth()->logout();

        $this->postJson("/api/v1/tienda/pedidos/{$code}/pago")->assertUnauthorized();
    }

    public function test_start_payment_returns_201_then_200(): void
    {
        [, $code] = $this->payableOrder();
        $this->fakeGateway();

        $this->postJson("/api/v1/tienda/pedidos/{$code}/pago")
            ->assertCreated()
            ->assertJsonPath('data.checkout.form', 'fake');
        $this->postJson("/api/v1/tienda/pedidos/{$code}/pago")
            ->assertOk()
            ->assertJsonPath('data.reused', true);
    }

    public function test_start_payment_disabled_returns_503(): void
    {
        [, $code] = $this->payableOrder();
        $this->fakeGateway();
        config(['payments.culqi_enabled' => false]);

        $this->postJson("/api/v1/tienda/pedidos/{$code}/pago")->assertServiceUnavailable();
    }

    public function test_start_payment_incomplete_snapshot_returns_422(): void
    {
        [, $code, $orderId] = $this->payableOrder();
        DB::table('tienda_pedidos')->where('id', $orderId)->update(['comprador_telefono' => null]);
        $this->fakeGateway();

        $this->postJson("/api/v1/tienda/pedidos/{$code}/pago")
            ->assertUnprocessable()
            ->assertJsonPath('reason', 'buyer_snapshot_incomplete');
    }

    public function test_notification_returns_404_when_disabled_or_wrong_provider(): void
    {
        $this->fakeGateway();
        config(['payments.culqi_enabled' => false]);
        $this->postJson('/api/v1/pagos/notificaciones/fake')->assertNotFound();

        config(['payments.culqi_enabled' => true]);
        $this->postJson('/api/v1/pagos/notificaciones/wrong')->assertNotFound();
    }

    public function test_valid_notification_triggers_server_verification(): void
    {
        [$buyer, $code, $orderId] = $this->payableOrder();
        $gateway = $this->fakeGateway();
        app(PrepararFormularioPago::class)->prepararFormulario($buyer->id, $code);
        $gateway->nextNotification = new DatosAvisoPasarela('EV-1', 'FAKE-'.$code.'-1', true);
        $gateway->nextStatus = new RespuestaCobroPasarela(EstadoCobroPasarela::Authorized, 'AUTORIZADO', 'TX-NOTIFY', 5020, 'PEN', str_repeat('a', 64));

        $this->postJson('/api/v1/pagos/notificaciones/fake', ['estado' => 'DENEGADO'])
            ->assertAccepted()
            ->assertJsonPath('status', 'processed');

        $this->assertSame('paid', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
    }

    public function test_payload_cannot_force_payment(): void
    {
        [$buyer, $code, $orderId] = $this->payableOrder();
        $gateway = $this->fakeGateway();
        app(PrepararFormularioPago::class)->prepararFormulario($buyer->id, $code);
        $gateway->nextNotification = new DatosAvisoPasarela('EV-NEG', 'FAKE-'.$code.'-1', true);
        $gateway->nextStatus = new RespuestaCobroPasarela(EstadoCobroPasarela::Declined, 'DENEGADO', 'TX-NEG', 5020, 'PEN', str_repeat('b', 64));

        $this->postJson('/api/v1/pagos/notificaciones/fake', ['estado' => 'AUTORIZADO', 'monto' => '50.20'])
            ->assertAccepted();

        $this->assertSame('pending', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
    }

    public function test_duplicate_event_is_processed_once(): void
    {
        [$buyer, $code] = $this->payableOrder();
        $gateway = $this->fakeGateway();
        app(PrepararFormularioPago::class)->prepararFormulario($buyer->id, $code);
        $gateway->nextNotification = new DatosAvisoPasarela('EV-DUP', 'FAKE-'.$code.'-1', true);
        $gateway->nextStatus = new RespuestaCobroPasarela(EstadoCobroPasarela::Declined, 'DENEGADO', 'TX-DUP', 5020, 'PEN', str_repeat('c', 64));

        $this->postJson('/api/v1/pagos/notificaciones/fake')->assertAccepted();
        $this->postJson('/api/v1/pagos/notificaciones/fake')
            ->assertOk()
            ->assertJsonPath('status', 'duplicate');

        $this->assertSame(1, DB::table('tienda_eventos_notificacion_pago')->where('proveedor', 'fake')->where('clave_evento', 'EV-DUP')->count());
    }

    public function test_invalid_signature_is_rejected_without_verification(): void
    {
        [$buyer, $code, $orderId] = $this->payableOrder();
        $gateway = $this->fakeGateway();
        app(PrepararFormularioPago::class)->prepararFormulario($buyer->id, $code);
        $gateway->nextNotification = new DatosAvisoPasarela('EV-BAD', 'FAKE-'.$code.'-1', false);

        $this->postJson('/api/v1/pagos/notificaciones/fake')
            ->assertAccepted()
            ->assertJsonPath('status', 'rejected');

        $this->assertSame(0, DB::table('tienda_transacciones_pago')->where('pedido_id', $orderId)->count());
    }
}
