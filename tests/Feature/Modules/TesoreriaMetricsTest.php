<?php

namespace Tests\Feature\Modules;

use App\Models\User;
use App\Modules\Tesoreria\Queries\CalcularTotalesTesoreria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Feature\Modules\Pagos\CreatesPayableOrder;
use Tests\TestCase;

class TesoreriaMetricsTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPayableOrder;

    public function test_metrics_aggregate_orders_concepts_and_days(): void
    {
        $this->payableOrder();

        $metrics = app(CalcularTotalesTesoreria::class)->calcularTotalesDePedidos();

        $this->assertSame(1, $metrics['orders']);
        $this->assertSame(['pending' => 1], $metrics['by_status']);
        $this->assertSame('0.00', $metrics['paid_amount']);
        $this->assertSame([['code' => 'DEMO', 'name' => 'Concepto prueba', 'total' => 2]], $metrics['top_concepts']);
        $this->assertCount(CalcularTotalesTesoreria::DAYS, $metrics['by_day']);
        $this->assertSame(1, $metrics['by_day'][now()->toDateString()]);
    }

    public function test_empty_metrics_render_without_errors(): void
    {
        Role::findOrCreate('tesoreria', 'web');
        $staff = User::factory()->create();
        $staff->assignRole('tesoreria');

        $this->actingAs($staff)->get('/tesoreria/panel')
            ->assertOk()->assertSee('Métricas')->assertSee('Pedidos por día');
    }

    public function test_panel_shows_aggregated_metrics_without_personal_data(): void
    {
        $this->payableOrder();
        Role::findOrCreate('tesoreria', 'web');
        $staff = User::factory()->create();
        $staff->assignRole('tesoreria');

        $this->actingAs($staff)->get('/tesoreria/panel')
            ->assertOk()
            ->assertSee('Conceptos más pedidos')
            ->assertSee('DEMO · Concepto prueba')
            ->assertSee('data-metric="by-status"', false)
            ->assertDontSee('Persona')
            ->assertDontSee('00000000');
    }
}
