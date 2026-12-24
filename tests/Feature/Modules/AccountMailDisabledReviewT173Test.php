<?php

namespace Tests\Feature\Modules;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Revisión QA de T173: con MARKET_ACCOUNT_MAIL_ENABLED=false nada cambia para
 * las cuentas ni para los pedidos, y las rutas nuevas no existen (404).
 */
class AccountMailDisabledReviewT173Test extends TestCase
{
    use RefreshDatabase;

    private function registrationInput(): array
    {
        return ['first_names' => 'Persona', 'last_names' => 'Prueba',
            'document_type' => 'DNI', 'document_number' => '00000000',
            'email' => 'nuevo@example.test', 'password' => 'Demo-password-2026',
            'password_confirmation' => 'Demo-password-2026'];
    }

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
        $buyer = User::factory()->unverified()->create();
        DB::table('tienda_perfiles_compradores')->insert(['usuario_id' => $buyer->id, 'nombres' => 'Persona', 'apellidos' => 'Prueba', 'tipo_documento' => 'DNI', 'numero_documento' => '00000000']);
        $id = DB::table('tienda_carritos')->insertGetId(['usuario_id' => $buyer->id, 'estado' => 'active', 'moneda' => 'PEN', 'vence_en' => now()->addDay()]);
        DB::table('tienda_detalles_carrito')->insert(['carrito_id' => $id, 'concepto_catalogo_id' => 101, 'cantidad' => 1]);

        return [$buyer, $id];
    }

    public function test_new_account_mail_routes_are_404_when_switch_is_off(): void
    {
        $this->assertFalse(config('market.account_mail_enabled'));
        $user = User::factory()->unverified()->create();

        $this->get('/tienda/olvide-contrasena')->assertNotFound();
        $this->post('/tienda/olvide-contrasena', ['email' => 'a@example.test'])->assertNotFound();
        $this->get('/tienda/restablecer-contrasena/token')->assertNotFound();
        $this->post('/tienda/restablecer-contrasena/token', [])->assertNotFound();
        $this->actingAs($user)->get('/tienda/verificar-correo')->assertNotFound();
        $this->actingAs($user)->get('/tienda/verificar-correo/1/hash')->assertNotFound();
        $this->actingAs($user)->post('/tienda/verificar-correo/reenviar')->assertNotFound();
    }

    public function test_guest_verification_routes_are_404_not_login_redirect_when_switch_is_off(): void
    {
        $this->assertFalse(config('market.account_mail_enabled'));

        $statuses = [
            $this->get('/tienda/verificar-correo')->getStatusCode(),
            $this->get('/tienda/verificar-correo/1/hash')->getStatusCode(),
            $this->post('/tienda/verificar-correo/reenviar')->getStatusCode(),
        ];

        $this->assertSame([404, 404, 404], $statuses);
    }

    public function test_existing_account_routes_and_names_still_work_when_switch_is_off(): void
    {
        foreach (['tienda.login', 'tienda.login.store', 'tienda.registro', 'tienda.registro.store',
            'tienda.perfil', 'tienda.perfil.store', 'tienda.carrito', 'tienda.pedidos'] as $name) {
            $this->assertTrue(Route::has($name), "La ruta {$name} desapareció");
        }
        $this->get('/tienda/login')->assertOk();
        $this->get('/tienda/registro')->assertOk();
        $this->get('/tienda/carrito')->assertOk();
    }

    public function test_login_is_unchanged_when_switch_is_off(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'demo@example.test', 'password' => 'Demo-password-2026',
        ]);

        $this->from('/tienda/login')->post('/tienda/login', [
            'email' => 'demo@example.test', 'password' => 'incorrecta',
        ])->assertRedirect('/tienda/login')->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/tienda/login', [
            'email' => 'demo@example.test', 'password' => 'Demo-password-2026',
        ])->assertRedirect('/tienda/perfil');
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_is_unchanged_when_switch_is_off(): void
    {
        Notification::fake();
        $this->post('/tienda/registro', $this->registrationInput())->assertRedirect('/tienda/carrito');
        Notification::assertNothingSent();
        $user = User::where('email', 'nuevo@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->email_verified_at);
        $this->get('/tienda/verificar-correo')->assertNotFound();
    }

    public function test_unverified_buyer_can_still_create_order_when_switch_is_off(): void
    {
        [$buyer, $cart] = $this->buyerCart();

        $this->actingAs($buyer)
            ->postJson('/api/v1/tienda/pedidos', ['cart_id' => $cart])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('tienda_pedidos', ['usuario_id' => $buyer->id, 'estado' => 'pending']);
    }
}
