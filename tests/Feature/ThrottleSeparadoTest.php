<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Cada grupo de rutas tiene su propio contador de límite: navegar por el
 * catálogo o el carrito no debe gastar los intentos de «Generar pedido» ni de «Pagar».
 */
class ThrottleSeparadoTest extends TestCase
{
    use RefreshDatabase;

    public function test_ningun_limite_numerico_comparte_contador(): void
    {
        $sinPrefijo = [];
        foreach (Route::getRoutes() as $route) {
            foreach ($route->gatherMiddleware() as $middleware) {
                if (is_string($middleware) && preg_match('/^throttle:\d+,\d+$/', $middleware)) {
                    $sinPrefijo[] = $route->uri().' ('.$middleware.')';
                }
            }
        }
        $this->assertSame([], $sinPrefijo, 'Estas rutas comparten contador: '.implode(', ', $sinPrefijo));
    }

    public function test_gastar_el_limite_de_pedidos_no_bloquea_el_pago(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($user)->getJson('/api/v1/tienda/pedidos');
        }
        $this->actingAs($user)->getJson('/api/v1/tienda/pedidos')->assertStatus(429);
        $this->actingAs($user)->postJson('/api/v1/tienda/pedidos/UNDC-NOEXISTE/pago')->assertStatus(503);
    }
}
