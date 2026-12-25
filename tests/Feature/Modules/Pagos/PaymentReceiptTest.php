<?php

namespace Tests\Feature\Modules\Pagos;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaymentReceiptTest extends TestCase
{
    use RefreshDatabase;

    private function buyerCart(): array
    {
        Schema::create('tm_oficina', function (Blueprint $t): void {
            $t->integer('oficina_id')->primary(); $t->string('oficina_nom'); $t->integer('estado');
        });
        Schema::create('tm_conceptos', function (Blueprint $t): void {
            $t->integer('id_concepto')->primary(); $t->string('codigo_concepto'); $t->string('concepto'); $t->decimal('costo', 10, 2)->nullable();
        });
        DB::table('tm_oficina')->insert(['oficina_id' => 7, 'oficina_nom' => 'Posgrado prueba', 'estado' => 1]);
        DB::table('tm_conceptos')->insert(['id_concepto' => 12, 'codigo_concepto' => 'DEMO', 'concepto' => 'Concepto prueba', 'costo' => '999.00']);
        DB::table('tienda_configuracion_oficinas')->insert(['legacy_office_id' => 7, 'slug' => 'prueba', 'catalogo_habilitado' => true]);
        DB::table('tienda_conceptos_catalogo')->insert(['id' => 101, 'legacy_office_id' => 7, 'legacy_concept_id' => 12, 'slug' => 'concepto', 'esta_publicado' => true]);
        DB::table('tienda_versiones_tarifas')->insert(['concepto_catalogo_id' => 101, 'monto' => '25.10', 'moneda' => 'PEN', 'vigente_desde' => now()->subDay(), 'esta_aprobado' => true, 'referencia_aprobacion' => 'PRUEBA-NO-REAL']);
        $buyer = User::factory()->create();
        DB::table('tienda_perfiles_compradores')->insert(['usuario_id' => $buyer->id, 'nombres' => 'Persona', 'apellidos' => 'Prueba', 'tipo_documento' => 'DNI', 'numero_documento' => '00000000']);
        $id = DB::table('tienda_carritos')->insertGetId(['usuario_id' => $buyer->id, 'estado' => 'active', 'moneda' => 'PEN', 'vence_en' => now()->addDay()]);
        DB::table('tienda_detalles_carrito')->insert(['carrito_id' => $id, 'concepto_catalogo_id' => 101, 'cantidad' => 2]);
        $this->actingAs($buyer);
        return [$buyer, $id];
    }

    private function order(bool $paid): array
    {
        [$buyer, $cart] = $this->buyerCart();
        $code = $this->postJson('/api/v1/tienda/pedidos', ['cart_id' => $cart])->json('data.code');
        $orderId = (int) DB::table('tienda_pedidos')->where('codigo', $code)->value('id');
        if ($paid) {
            $transactionId = DB::table('tienda_transacciones_pago')->insertGetId([
                'pedido_id' => $orderId, 'proveedor' => 'test', 'referencia_transaccion_proveedor' => 'VERIFIED-ONCE',
                'estado' => 'authorized', 'monto' => '50.20', 'moneda' => 'PEN',
                'fuente_verificacion' => 'test-server-query', 'verificado_en' => now(), 'observado_en' => now(),
            ]);
            app(\App\Modules\Pagos\Services\MarcarPedidoPagado::class)->marcarPedidoPagado($transactionId);
        }
        return [$buyer, $code, $orderId];
    }

    public function test_owner_sees_receipt_of_paid_order(): void
    {
        [, $code] = $this->order(true);
        $response = $this->get('/tienda/mis-pedidos/'.$code.'/constancia');
        $response->assertOk()->assertSee('Constancia de pago')->assertSee('CP-'.$code)
            ->assertSee('VERIFIED-ONCE')->assertSee('S/ 50.20')->assertSee('Concepto prueba');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_pending_order_has_no_receipt(): void
    {
        [, $code] = $this->order(false);
        $this->get('/tienda/mis-pedidos/'.$code.'/constancia')->assertNotFound();
    }

    public function test_other_user_cannot_see_receipt(): void
    {
        [, $code] = $this->order(true);
        $this->actingAs(User::factory()->create())->get('/tienda/mis-pedidos/'.$code.'/constancia')->assertNotFound();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        [, $code] = $this->order(true);
        auth()->logout();
        $this->get('/tienda/mis-pedidos/'.$code.'/constancia')->assertRedirect('/tienda/login');
    }

    public function test_receipt_does_not_show_address_or_phone(): void
    {
        [, $code, $orderId] = $this->order(true);
        DB::table('tienda_pedidos')->where('id', $orderId)->update([
            'comprador_telefono' => '987654321', 'comprador_direccion_linea_1' => 'Av. Secreta 123',
        ]);
        $this->get('/tienda/mis-pedidos/'.$code.'/constancia')->assertOk()
            ->assertDontSee('987654321')->assertDontSee('Av. Secreta 123');
    }
}
