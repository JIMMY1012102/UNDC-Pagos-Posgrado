<?php

namespace Tests\Feature\Modules\Pagos;

use App\Models\User;
use App\Modules\Pagos\Contracts\PaymentGateway;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\FakePaymentGateway;

trait CreatesPayableOrder
{
    private function payableOrder(): array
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
        $cartId = DB::table('tienda_carritos')->insertGetId(['usuario_id' => $buyer->id, 'estado' => 'active', 'moneda' => 'PEN', 'vence_en' => now()->addDay()]);
        DB::table('tienda_detalles_carrito')->insert(['carrito_id' => $cartId, 'concepto_catalogo_id' => 101, 'cantidad' => 2]);
        $this->actingAs($buyer);

        config(['payments.payme_enabled' => false]);
        $code = $this->postJson('/api/v1/tienda/pedidos', ['cart_id' => $cartId])->json('data.code');
        $orderId = (int) DB::table('tienda_pedidos')->where('codigo', $code)->value('id');
        DB::table('tienda_pedidos')->where('id', $orderId)->update([
            'comprador_direccion_linea_1' => 'Av. Prueba 123',
            'comprador_direccion_ciudad' => 'Ciudad',
            'comprador_direccion_region' => 'Region',
            'comprador_direccion_pais' => 'PE',
            'comprador_telefono' => '900000000',
            'comprador_codigo_pais_telefono' => '+51',
        ]);
        config(['payments.payme_enabled' => true]);

        return [$buyer, $code, $orderId];
    }

    private function fakeGateway(): FakePaymentGateway
    {
        $fake = new FakePaymentGateway();
        $this->app->instance(PaymentGateway::class, $fake);

        return $fake;
    }
}
