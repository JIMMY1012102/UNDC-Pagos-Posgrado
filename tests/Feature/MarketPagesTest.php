<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_accessibility_page_responds_ok(): void
    {
        $this->get('/tienda/accesibilidad')->assertOk();
    }

    public function test_my_orders_redirects_guests_to_login_and_opens_with_session(): void
    {
        $this->get('/tienda/mis-pedidos')->assertRedirect();
        $this->actingAs(User::factory()->create())->get('/tienda/mis-pedidos')->assertOk();
    }

    public function test_catalog_does_not_render_cart_or_login_forms(): void
    {
        $this->get('/tienda/catalogo')->assertOk()->assertViewIs('modules.catalogo.catalogo')
            ->assertSee('id="tusneCatalog"', false)
            ->assertDontSee('id="cartRows"', false)
            ->assertDontSee('id="marketLoginEmail"', false);
    }

    public function test_cart_has_its_own_page_without_catalog_or_login(): void
    {
        $this->get('/tienda/carrito')->assertOk()->assertViewIs('modules.pedidos.cart')
            ->assertSee('id="cartRows"', false)
            ->assertDontSee('id="tusneCatalog"', false)
            ->assertDontSee('id="marketLoginEmail"', false);
    }

    public function test_login_shows_shared_market_header_and_accessibility(): void
    {
        $this->get('/tienda/login')->assertOk()->assertViewIs('modules.usuarios.login')
            ->assertSee('id="marketLoginEmail"', false)
            ->assertSee('id="accessibilityPanel"', false)
            ->assertSee('class="portada-header"', false)
            ->assertSee('name="q"', false)
            ->assertSee('id="cartBadge"', false)
            ->assertDontSee('id="cartRows"', false)
            ->assertDontSee('id="tusneCatalog"', false);
    }

    public function test_old_login_link_redirects_to_dedicated_page(): void
    {
        $this->get('/tienda?login=1')->assertRedirect('/tienda/login');
    }

    public function test_legal_footer_is_shared_across_public_pages(): void
    {
        foreach (['/', '/tienda/catalogo', '/tienda/login'] as $url) {
            $response = $this->get($url)->assertOk();
            $response->assertSee('Transparencia Estándar')
                ->assertSee('Transparencia Universitaria')
                ->assertSee('Términos y condiciones')
                ->assertSee('Política de privacidad')
                ->assertSee('Libro de Reclamaciones')
                ->assertSee('20491363402')
                ->assertSee('tramite@undc.edu.pe');
        }
    }
}
