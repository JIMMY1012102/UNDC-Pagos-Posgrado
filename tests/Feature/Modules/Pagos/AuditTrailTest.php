<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Services\MarcarPedidoPagado;
use App\Modules\Pedidos\Services\CrearYModificarPedidos;
use App\Support\RegistrarAuditoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPayableOrder;

    private function events(string $name, string $type, int $id)
    {
        return DB::table('tienda_eventos_auditoria')->where('nombre_evento', $name)
            ->where('tipo_sujeto', $type)->where('sujeto_id', $id)->get();
    }

    private function pay(int $orderId): int
    {
        $transactionId = DB::table('tienda_transacciones_pago')->insertGetId([
            'pedido_id' => $orderId, 'proveedor' => 'test', 'referencia_transaccion_proveedor' => 'AUD-1',
            'estado' => 'authorized', 'monto' => '50.20', 'moneda' => 'PEN',
            'fuente_verificacion' => 'test-server-query', 'verificado_en' => now(), 'observado_en' => now(),
        ]);
        app(MarcarPedidoPagado::class)->marcarPedidoPagado($transactionId);

        return $transactionId;
    }

    public function test_order_creation_records_actor_action_entity_and_date(): void
    {
        [$buyer, , $orderId] = $this->payableOrder();

        $event = $this->events(RegistrarAuditoria::ORDER_CREATED, 'pedido', $orderId)->sole();
        $this->assertSame($buyer->id, (int) $event->usuario_comprador_actor_id);
        $this->assertNotNull($event->ocurrido_en);
    }

    public function test_payment_credit_and_paid_status_are_recorded(): void
    {
        [, , $orderId] = $this->payableOrder();
        $transactionId = $this->pay($orderId);

        $credit = $this->events(RegistrarAuditoria::PAYMENT_CREDITED, 'transaccion_pago', $transactionId)->sole();
        $this->assertSame($orderId, json_decode($credit->contexto_seguro, true)['pedido_id']);
        $this->assertNotNull($credit->ocurrido_en);
        $status = $this->events(RegistrarAuditoria::ORDER_STATUS_CHANGED, 'pedido', $orderId)->sole();
        $this->assertSame('paid', json_decode($status->contexto_seguro, true)['estado_nuevo']);
    }

    public function test_receipt_issue_is_recorded_once_with_actor(): void
    {
        [$buyer, $code, $orderId] = $this->payableOrder();
        $this->pay($orderId);

        $this->get('/tienda/mis-pedidos/'.$code.'/constancia')->assertOk();
        $this->get('/tienda/mis-pedidos/'.$code.'/constancia')->assertOk();

        $event = $this->events(RegistrarAuditoria::RECEIPT_ISSUED, 'pedido', $orderId)->sole();
        $this->assertSame($buyer->id, (int) $event->usuario_comprador_actor_id);
    }

    public function test_cancellation_and_expiry_record_status_changes(): void
    {
        [$buyer, $code, $orderId] = $this->payableOrder();
        $this->postJson('/api/v1/tienda/pedidos/'.$code.'/modificar')->assertSuccessful();
        $cancel = $this->events(RegistrarAuditoria::ORDER_STATUS_CHANGED, 'pedido', $orderId)->sole();
        $this->assertSame('cancelled', json_decode($cancel->contexto_seguro, true)['estado_nuevo']);
        $this->assertSame($buyer->id, (int) $cancel->usuario_comprador_actor_id);

    }

    public function test_expiry_records_status_change_without_actor(): void
    {
        [, , $expiredId] = $this->payableOrder();
        DB::table('tienda_pedidos')->where('id', $expiredId)->update(['vence_en' => now()->subMinute()]);
        app(CrearYModificarPedidos::class)->vencerPedidosCaducados();
        $expiry = $this->events(RegistrarAuditoria::ORDER_STATUS_CHANGED, 'pedido', $expiredId)->sole();
        $this->assertNull($expiry->usuario_comprador_actor_id);
        $this->assertSame('expired', json_decode($expiry->contexto_seguro, true)['estado_nuevo']);
    }

    public function test_audit_context_rejects_personal_data_keys(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(RegistrarAuditoria::class)->anotarEvento(RegistrarAuditoria::ORDER_CREATED, 'pedido', 1, null, ['telefono' => '900000000']);
    }

    public function test_audit_records_contain_no_personal_data(): void
    {
        [, $code, $orderId] = $this->payableOrder();
        $this->pay($orderId);
        $this->get('/tienda/mis-pedidos/'.$code.'/constancia')->assertOk();

        $dump = DB::table('tienda_eventos_auditoria')->get()->toJson();
        foreach (['Persona', 'Prueba', '00000000', 'Av. Prueba', '900000000'] as $personal) {
            $this->assertStringNotContainsString($personal, $dump);
        }
    }
}
