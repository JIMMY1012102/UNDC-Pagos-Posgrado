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
            ->assertSee('name="q"', false)
            ->assertSee('id="cartBadge"', false)
            ->assertDontSee('portada-institution-bar', false)
            ->assertDontSee('Enlaces institucionales')
            ->assertSee('data-portada-carousel', false)
            ->assertSee('Catálogo de <span>trámites</span>', false)
            ->assertSee('data-portada-featured-prev', false)
            ->assertSee('data-portada-featured-next', false)
            ->assertSee('data-portada-destacados', false)
            ->assertSee('data-portada-cart-count', false)
            ->assertSee('aria-label="Mi carrito, 0 trámites"', false)
            ->assertDontSee('En horario de oficina')
            ->assertDontSee('Soporte 24/7')
            ->assertDontSee('Una cuenta.')
            ->assertDontSee('24/7')
            ->assertSee('data-portada-status', false)
            ->assertSee('data-portada-retry', false)
            ->assertSee('data-portada-live', false)
            ->assertDontSee('data-language-picker', false)
            ->assertDontSee('language-button', false)
            ->assertSee('<html lang="es">', false)
            ->assertSee('class="undc-footer"', false)
            ->assertSee('https://www.facebook.com/Unicanete.peru')
            ->assertSee('https://www.instagram.com/undc2026/')
            ->assertSee('https://www.youtube.com/@Unicanete')
            ->assertSee('otia-pinguino-160.webp')
            ->assertSee('alt="" width="160" height="171" loading="lazy"', false)
            // Decisión del dueño (2026-12-04): el carrusel anuncia Yape y Visa; el pago sigue sin habilitarse.
            ->assertSee('Paga con Yape o Visa.')
            ->assertSee('Paga en línea con Yape o Visa.')
            ->assertDontSee('Interbank')
            ->assertDontSee('demo')
            ->assertDontSee('ficticio')
            ->assertDontSee('próximamente');

        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertSame(3, substr_count($html, 'data-portada-slide aria-roledescription'));
        $this->assertSame(3, substr_count($html, 'data-portada-indicator'));
        $this->assertSame(1, substr_count($html, '<h1 '));
        $this->assertSame(3, substr_count($html, '<h2 class="portada-slide-title"'));
        $this->assertStringContainsString('1 de 3', $html);
        $this->assertSame(4, substr_count($html, 'data-portada-item'));
        $this->assertDoesNotMatchRegularExpression('/S\/\s*\d/', $html);
    }
}
