<?php

namespace Tests\Feature\Modules;

use Tests\TestCase;

class StorefrontUiTest extends TestCase
{
    public function test_live_screens_do_not_promise_unavailable_services(): void
    {
        $this->get('/')->assertOk()
            ->assertDontSee('Pagar matrícula')
            ->assertDontSee('Pagar pensión')
            ->assertDontSee('Interbank')
            ->assertDontSee('Validado por Tesorería')
            ->assertDontSee('Cinco pasos')
            ->assertDontSee('autenticación real estará disponible')
            // La portada anuncia Yape y Visa por decisión del dueño (2026-12-04); el catálogo no.
            ->assertDontSee('demo')
            ->assertDontSee('ficticio')
            ->assertDontSee('próximamente');

        $this->get('/tienda/catalogo')->assertOk()
            ->assertDontSee('Pagar matrícula')
            ->assertDontSee('Pagar pensión')
            ->assertDontSee('Yape')
            ->assertDontSee('Interbank')
            ->assertDontSee('Validado por Tesorería')
            ->assertDontSee('Cinco pasos')
            ->assertDontSee('autenticación real estará disponible');

        $this->get('/tienda/login')->assertOk()
            ->assertDontSee('Olvidaste tu contraseña');

        $ordersJs = file_get_contents(public_path('js/undc-orders.js'));
        $this->assertIsString($ordersJs);
        $this->assertStringNotContainsString('Interbank', $ordersJs);
        $this->assertStringNotContainsString('Yape', $ordersJs);
    }

    public function test_public_catalog_and_dedicated_cart_render_without_authentication(): void
    {
        $response = $this->get('/tienda/catalogo');
        $response->assertOk()
            ->assertSee('Universidad Nacional de Cañete')
            ->assertSee('id="storeCategoryChips"', false)
            ->assertSee('id="contenido"', false)
            ->assertSee('Saltar al contenido')
            ->assertDontSee('market-social-rail', false)
            ->assertDontSee('data-category-nav="admision"', false)
            ->assertDontSee('data-category-nav="servicios_administrativos"', false)
            ->assertSee('Mi carrito')
            ->assertDontSee('data-main-view="catalogs"', false)
            ->assertDontSee('data-main-view="categories"', false)
            ->assertDontSee('id="tusneTitle"', false)
            ->assertSee('aria-labelledby="catalogResultsTitle"', false)
            ->assertSee('css/undc-tienda.css')
            ->assertSee('js/undc-tienda.js');

        // Since the UI was split into separate pages, checkout belongs in cart.
        $this->get('/tienda/carrito')->assertOk()
            ->assertSee('Revisa tu carrito')
            ->assertSee('Iniciar sesión para continuar')
            ->assertSee('id="sideContinue"', false);
        $this->get('/tienda/login')->assertOk();
    }

    public function test_frontend_files_are_available_and_do_not_enable_unapproved_checkout(): void
    {
        $css = file_get_contents(public_path('css/undc-tienda.css'));
        $js = file_get_contents(public_path('js/undc-tienda.js'));
        $portadaJs = file_get_contents(public_path('js/undc-portada.js'));

        $this->assertIsString($css);
        $this->assertIsString($js);
        $this->assertIsString($portadaJs);
        $this->assertMatchesRegularExpression('/@media\\s*\\(max-width:\\s*640px\\)/', $css);
        $this->assertStringContainsString('/api/v1/tienda/carritos', $js);
        $this->assertStringContainsString('/api/v1/tienda/precompra/resumen', $js);
        $this->assertStringContainsString('/auth/google/redirect', $js);
        $this->assertStringNotContainsString('/api/v1/pagos/confirmar', $js);
        $this->assertStringContainsString('/api/v1/tienda/catalogo/oficinas', $portadaJs);
        $this->assertStringContainsString('/api/v1/tienda/catalogo?', $portadaJs);
        $this->assertStringContainsString('/api/v1/tienda/carritos/actual/items', $portadaJs);
    }
}
