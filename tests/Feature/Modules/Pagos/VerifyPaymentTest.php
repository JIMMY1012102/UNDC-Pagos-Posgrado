<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Data\ProviderStatusResult;
use App\Modules\Pagos\Services\StartPaymentAttemptService;
use App\Modules\Pagos\Services\VerifyPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VerifyPaymentTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPayableOrder;

    public function test_authorized_status_marks_order_paid_once(): void
    {
        [$buyer, $code, $orderId, $attemptId, $gateway] = $this->startPayment();
        $gateway->nextStatus = new ProviderStatusResult('AUTORIZADO', 'TX-1', 5020, 'PEN', str_repeat('a', 64));

        $first = app(VerifyPaymentService::class)->verify($attemptId, 'test');
        $second = app(VerifyPaymentService::class)->verify($attemptId, 'test');

        $this->assertSame('applied', $first['result']);
        $this->assertSame('already_applied', $second['result']);
        $this->assertSame('paid', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
        $this->assertSame(1, DB::table('tienda_transacciones_pago')->where('pedido_id', $orderId)->count());
        $this->assertSame('server_query:test', DB::table('tienda_transacciones_pago')->where('pedido_id', $orderId)->value('fuente_verificacion'));
    }

    public function test_amount_mismatch_opens_incident_and_order_stays_pending(): void
    {
        [, , $orderId, $attemptId, $gateway] = $this->startPayment();
        $gateway->nextStatus = new ProviderStatusResult('AUTORIZADO', 'TX-MISMATCH', 5000, 'PEN', str_repeat('b', 64));

        $result = app(VerifyPaymentService::class)->verify($attemptId, 'test');

        $this->assertSame('mismatch', $result['result']);
        $this->assertSame('pending', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
    }

    public function test_declined_status_does_not_pay(): void
    {
        [, , $orderId, $attemptId, $gateway] = $this->startPayment();
        $gateway->nextStatus = new ProviderStatusResult('DENEGADO', 'TX-DECLINED', 5020, 'PEN', str_repeat('c', 64));

        $result = app(VerifyPaymentService::class)->verify($attemptId, 'test');

        $this->assertSame('declined', $result['result']);
        $this->assertSame('declined', DB::table('tienda_intentos_pago')->where('id', $attemptId)->value('estado'));
        $this->assertSame('pending', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
    }

    public function test_unknown_state_is_uncertain_without_verification_evidence(): void
    {
        [, , , $attemptId, $gateway] = $this->startPayment();
        $gateway->nextStatus = new ProviderStatusResult('RARO', 'TX-UNKNOWN', 5020, 'PEN', str_repeat('d', 64));

        $result = app(VerifyPaymentService::class)->verify($attemptId, 'test');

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

        $result = app(VerifyPaymentService::class)->verify($attemptId, 'test');

        $this->assertSame('query_failed', $result['result']);
        $this->assertSame('initiated', DB::table('tienda_intentos_pago')->where('id', $attemptId)->value('estado'));
        $this->assertSame(0, DB::table('tienda_transacciones_pago')->where('pedido_id', $orderId)->count());
    }

    public function test_payable_without_amount_is_uncertain(): void
    {
        [, , $orderId, $attemptId, $gateway] = $this->startPayment();
        $gateway->nextStatus = new ProviderStatusResult('AUTORIZADO', 'TX-NO-AMOUNT', null, 'PEN', str_repeat('e', 64));

        $result = app(VerifyPaymentService::class)->verify($attemptId, 'test');

        $this->assertSame('uncertain', $result['result']);
        $this->assertSame('pending', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
    }

    private function startPayment(): array
    {
        [$buyer, $code, $orderId] = $this->payableOrder();
        $gateway = $this->fakeGateway();
        $attempt = app(StartPaymentAttemptService::class)->start($buyer->id, $code);

        return [$buyer, $code, $orderId, $attempt['attempt_id'], $gateway];
    }
}
