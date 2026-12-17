<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    private function assertSecurityHeaders(TestResponse $response): void
    {
        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy')
            ->assertHeader('Content-Security-Policy')
            ->assertHeaderMissing('Content-Security-Policy-Report-Only');
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
        $this->assertDoesNotMatchRegularExpression("/script-src[^;]*'unsafe-inline'/", $csp);
        $this->assertDoesNotMatchRegularExpression('/(^|[\s;])\*([\s;]|$)/', $csp);
    }

    public function test_home_has_security_headers_and_no_hsts_over_http(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $this->assertSecurityHeaders($response);
        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_catalog_page_has_security_headers(): void
    {
        $response = $this->get('/tienda/catalogo');
        $response->assertOk();
        $this->assertSecurityHeaders($response);
        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_main_store_pages_load_with_the_enforced_csp(): void
    {
        foreach (['/', '/tienda', '/tienda/catalogo', '/tienda/login', '/tienda/registro', '/tienda/accesibilidad', '/tienda/carrito'] as $path) {
            $response = $this->get($path);
            $this->assertSame(200, $response->getStatusCode(), $path);
            $this->assertSecurityHeaders($response);
        }
    }

    public function test_api_response_has_security_headers(): void
    {
        $response = $this->getJson('/api/v1/tienda/catalogo');
        $this->assertSecurityHeaders($response);
        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_hsts_is_sent_only_over_https(): void
    {
        $response = $this->get('https://localhost/');
        $this->assertSecurityHeaders($response);
        $this->assertStringContainsString('max-age=31536000', $response->headers->get('Strict-Transport-Security'));
    }

    public function test_session_cookie_security_follows_the_environment(): void
    {
        $config = file_get_contents(config_path('session.php'));
        $this->assertStringContainsString("env('SESSION_SECURE_COOKIE', env('APP_ENV') === 'production'", $config);
        $this->assertStringContainsString('APP_DEBUG=false', file_get_contents(base_path('.env.example')));
    }
}
