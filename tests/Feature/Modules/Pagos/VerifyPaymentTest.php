<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Data\RespuestaCobroPasarela;
use App\Modules\Pagos\Enums\EstadoCobroPasarela;
use App\Modules\Pagos\Services\PrepararFormularioPago;
use App\Modules\Pagos\Services\ConsultarCobroEnPasarela;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VerifyPaymentTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPayableOrder;

    public function test_authorized_status_marks_order_paid_once(): void
    {
        [$buyer, $code, $orderId, $attemptId, $gateway] = $this->startPayment();
        $gateway->nextStatus = new RespuestaCobroPasarela(EstadoCobroPasarela::Authorized, 'AUTORIZADO', 'TX-1', 5020, 'PEN', str_repeat('a', 64));

        $first = app(ConsultarCobroEnPasarela::class)->consultarCobroYActualizarPago($attemptId, 'test');
        $second = app(ConsultarCobroEnPasarela::class)->consultarCobroYActualizarPago($attemptId, 'test');

        $this->assertSame('applied', $first['result']);
        $this->assertSame('already_applied', $second['result']);
        $this->assertSame('paid', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
        $this->assertSame(1, DB::table('tienda_transacciones_pago')->where('pedido_id', $orderId)->count());
        $this->assertSame('server_query:test', DB::table('tienda_transacciones_pago')->where('pedido_id', $orderId)->value('fuente_verificacion'));
    }

    public function test_amount_mismatch_opens_incident_and_order_stays_pending(): void
    {
        [, , $orderId, $attemptId, $gateway] = $this->startPayment();
        $gateway->nextStatus = new RespuestaCobroPasarela(EstadoCobroPasarela::Authorized, 'AUTORIZADO', 'TX-MISMATCH', 5000, 'PEN', str_repeat('b', 64));

        $result = app(ConsultarCobroEnPasarela::class)->consultarCobroYActualizarPago($attemptId, 'test');

        $this->assertSame('mismatch', $result['result']);
        $this->assertSame('pending', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
    }

    public function test_declined_status_does_not_pay(): void
    {
        [, , $orderId, $attemptId, $gateway] = $this->startPayment();
        $gateway->nextStatus = new RespuestaCobroPasarela(EstadoCobroPasarela::Declined, 'DENEGADO', 'TX-DECLINED', 5020, 'PEN', str_repeat('c', 64));

        $result = app(ConsultarCobroEnPasarela::class)->consultarCobroYActualizarPago($attemptId, 'test');

        $this->assertSame('declined', $result['result']);
        $this->assertSame('declined', DB::table('tienda_intentos_pago')->where('id', $attemptId)->value('estado'));
        $this->assertSame('pending', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
    }

    public function test_unknown_state_is_uncertain_without_verification_evidence(): void
    {
        [, , , $attemptId, $gateway] = $this->startPayment();
        $gateway->nextStatus = new RespuestaCobroPasarela(EstadoCobroPasarela::Uncertain, 'RARO', 'TX-UNKNOWN', 5020, 'PEN', str_repeat('d', 64));

        $result = app(ConsultarCobroEnPasarela::class)->consultarCobroYActualizarPago($attemptId, 'test');

        $this->assertSame('uncertain', $result['result']);
        $this->assertDatabaseHas('tienda_transacciones_pago', [
            'referencia_transaccion_proveedor' => 'TX-UNKNOWN',
            'estado' => 'uncertain',
            'verificado_en' => null,
        ]);
        $this->assertSame('uncertain', DB::table('tienda_intentos_pago')->where('id', $attemptId)->value('estado'));
    }

    public function test_query_failure_changes_nothing(): void
    {
        [, , $orderId, $attemptId] = $this->startPayment();

        $result = app(ConsultarCobroEnPasarela::class)->consultarCobroYActualizarPago($attemptId, 'test');

        $this->assertSame('query_failed', $result['result']);
        $this->assertSame('initiated', DB::table('tienda_intentos_pago')->where('id', $attemptId)->value('estado'));
        $this->assertSame(0, DB::table('tienda_transacciones_pago')->where('pedido_id', $orderId)->count());
    }

    public function test_payable_without_amount_is_uncertain(): void
    {
        [, , $orderId, $attemptId, $gateway] = $this->startPayment();
        $gateway->nextStatus = new RespuestaCobroPasarela(EstadoCobroPasarela::Authorized, 'AUTORIZADO', 'TX-NO-AMOUNT', null, 'PEN', str_repeat('e', 64));

        $result = app(ConsultarCobroEnPasarela::class)->consultarCobroYActualizarPago($attemptId, 'test');

        $this->assertSame('uncertain', $result['result']);
        $this->assertSame('pending', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
    }

    public function test_concurrent_verification_returns_busy(): void
    {
        [, , , $attemptId] = $this->startPayment();
        $lock = Cache::lock("pagos:verificar:{$attemptId}", 30);
        $this->assertTrue($lock->get());

        try {
            $result = app(ConsultarCobroEnPasarela::class)->consultarCobroYActualizarPago($attemptId, 'test');
        } finally {
            $lock->release();
        }

        $this->assertSame(['result' => 'busy', 'transaction_id' => null], $result);
    }

    public function test_late_response_does_not_regress_final_attempt(): void
    {
        [, , , $attemptId, $gateway] = $this->startPayment();
        $finalizedAt = now()->subMinute();
        DB::table('tienda_intentos_pago')->where('id', $attemptId)->update([
            'estado' => 'authorized',
            'finalizado_en' => $finalizedAt,
        ]);
        $gateway->nextStatus = new RespuestaCobroPasarela(EstadoCobroPasarela::PendingVerification, 'PENDIENTE', 'TX-LATE-PENDING', 5020, 'PEN', str_repeat('f', 64));

        app(ConsultarCobroEnPasarela::class)->consultarCobroYActualizarPago($attemptId, 'test');

        $attempt = DB::table('tienda_intentos_pago')->where('id', $attemptId)->first();
        $this->assertSame('authorized', $attempt->estado);
        $this->assertSame($finalizedAt->toDateTimeString(), $attempt->finalizado_en);
    }

    private function startPayment(): array
    {
        [$buyer, $code, $orderId] = $this->payableOrder();
        $gateway = $this->fakeGateway();
        $attempt = app(PrepararFormularioPago::class)->prepararFormulario($buyer->id, $code);

        return [$buyer, $code, $orderId, $attempt['attempt_id'], $gateway];
    }
}
