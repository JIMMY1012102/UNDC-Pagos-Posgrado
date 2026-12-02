<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Data\ProviderStatusResult;
use App\Modules\Pagos\Enums\TransactionStatus;
use App\Modules\Pagos\Services\ReconcilePaymentAttemptsService;
use App\Modules\Pagos\Services\StartPaymentAttemptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReconcilePaymentAttemptsTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPayableOrder;

    public function test_recent_attempts_are_not_touched(): void
    {
        [$buyer, $code] = $this->payableOrder();
        $this->fakeGateway();
        app(StartPaymentAttemptService::class)->start($buyer->id, $code);

        $result = app(ReconcilePaymentAttemptsService::class)->run();

        $this->assertSame(['verified' => 0, 'uncertain' => 0, 'failed_queries' => 0], $result);
    }

    public function test_old_attempt_is_verified_server_to_server(): void
    {
        [$buyer, $code, $orderId] = $this->payableOrder();
        $gateway = $this->fakeGateway();
        $attempt = app(StartPaymentAttemptService::class)->start($buyer->id, $code);
        $this->travel(31)->minutes();
        $gateway->nextStatus = new ProviderStatusResult(TransactionStatus::Authorized, 'AUTORIZADO', 'TX-RECONCILE', 5020, 'PEN', str_repeat('a', 64));

        $result = app(ReconcilePaymentAttemptsService::class)->run();

        $this->assertSame(['verified' => 1, 'uncertain' => 0, 'failed_queries' => 0], $result);
        $this->assertSame('paid', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
        $this->assertSame('authorized', DB::table('tienda_intentos_pago')->where('id', $attempt['attempt_id'])->value('estado'));
    }

    public function test_old_attempt_without_session_becomes_uncertain(): void
    {
        [$buyer, $code] = $this->payableOrder();
        $this->fakeGateway();
        $attempt = app(StartPaymentAttemptService::class)->start($buyer->id, $code);
        DB::table('tienda_intentos_pago')->where('id', $attempt['attempt_id'])->update([
            'referencia_sesion_proveedor' => null,
            'iniciado_en' => now()->subHour(),
        ]);

        $result = app(ReconcilePaymentAttemptsService::class)->run();

        $this->assertSame(['verified' => 0, 'uncertain' => 1, 'failed_queries' => 0], $result);
        $this->assertSame('uncertain', DB::table('tienda_intentos_pago')->where('id', $attempt['attempt_id'])->value('estado'));
    }

    public function test_query_failure_keeps_attempt_open(): void
    {
        [$buyer, $code] = $this->payableOrder();
        $this->fakeGateway();
        $attempt = app(StartPaymentAttemptService::class)->start($buyer->id, $code);
        $this->travel(31)->minutes();

        $result = app(ReconcilePaymentAttemptsService::class)->run();

        $this->assertSame(['verified' => 0, 'uncertain' => 0, 'failed_queries' => 1], $result);
        $this->assertSame('initiated', DB::table('tienda_intentos_pago')->where('id', $attempt['attempt_id'])->value('estado'));
    }

    public function test_command_is_scheduled(): void
    {
        $this->artisan('pagos:conciliar-intentos')->assertSuccessful();
    }
}
