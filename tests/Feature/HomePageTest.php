<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_returns_ok(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('class="portada-header"', false)
            ->assertSee('data-portada-carousel', false)
            ->assertSee('Catálogo de trámites')
            ->assertSee('data-portada-destacados', false)
            ->assertSee('data-portada-cart-count', false)
            ->assertSee('data-portada-status', false)
            ->assertSee('data-portada-retry', false)
            ->assertSee('data-portada-live', false)
            ->assertSee('data-language-picker', false)
            ->assertSee('class="portada-footer"', false)
            // Decisión del dueño (2026-12-04): el carrusel anuncia Yape y Visa; el pago sigue sin habilitarse.
            ->assertSee('Paga con Yape o Visa.')
            ->assertSee('El pago en línea se habilitará cuando la pasarela autorizada esté disponible.')
            ->assertDontSee('Interbank')
            ->assertDontSee('demo')
            ->assertDontSee('ficticio')
            ->assertDontSee('próximamente');

        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertSame(5, substr_count($html, 'data-portada-slide aria-roledescription'));
        $this->assertSame(4, substr_count($html, 'data-portada-item'));
        $this->assertDoesNotMatchRegularExpression('/S\/\s*\d/', $html);
    }
}
