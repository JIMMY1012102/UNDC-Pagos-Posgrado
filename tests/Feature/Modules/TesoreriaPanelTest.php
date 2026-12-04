<?php

namespace Tests\Feature\Modules;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\Feature\Modules\Pagos\CreatesPayableOrder;
use Tests\TestCase;

class TesoreriaPanelTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPayableOrder;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/tesoreria/panel')->assertRedirect(route('tienda.login'));
    }

    public function test_user_without_treasury_role_gets_403(): void
    {
        $this->actingAs(User::factory()->create())->get('/tesoreria/panel')->assertForbidden();
    }

    public function test_treasury_role_sees_orders_and_payments_read_only(): void
    {
        [, $code, $orderId] = $this->payableOrder();
        Role::findOrCreate('tesoreria', 'web');
        $staff = User::factory()->create();
        $staff->assignRole('tesoreria');
        $before = DB::table('tienda_pedidos')->get()->toJson();

        $this->actingAs($staff)->get('/tesoreria/panel')
            ->assertOk()
            ->assertSee('Consulta de Tesorería')
            ->assertSee('Pedidos pendientes de pago')
            ->assertSee($code)
            ->assertDontSee('00000000')
            ->assertDontSee('900000000')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertSame($before, DB::table('tienda_pedidos')->get()->toJson());
        $this->assertSame('pending', DB::table('tienda_pedidos')->where('id', $orderId)->value('estado'));
    }

    public function test_panel_is_get_only(): void
    {
        Role::findOrCreate('tesoreria', 'web');
        $staff = User::factory()->create();
        $staff->assignRole('tesoreria');

        $this->actingAs($staff)->post('/tesoreria/panel')->assertStatus(405);
    }
}
