<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SeguridadAuditoriaT079Test extends TestCase
{
    use RefreshDatabase;

    public function test_profile_routes_require_auth_and_keep_throttle(): void
    {
        foreach (['tienda.perfil', 'tienda.perfil.store'] as $name) {
            $middleware = Route::getRoutes()->getByName($name)->gatherMiddleware();
            $this->assertContains('auth', $middleware, $name);
        }
        $store = Route::getRoutes()->getByName('tienda.perfil.store')->gatherMiddleware();
        $this->assertContains('throttle:market-profile', $store);
    }

    public function test_guest_behaviour_on_profile_is_unchanged(): void
    {
        $this->get('/tienda/perfil')->assertRedirect('/tienda/login');
        $this->post('/tienda/perfil', [])->assertRedirect('/tienda/login');
    }

    public function test_logout_has_throttle_and_blocks_after_the_limit(): void
    {
        $middleware = Route::getRoutes()->getByName('auth.logout')->gatherMiddleware();
        $this->assertContains('throttle:20,1,logout', $middleware);

        $user = User::factory()->create();
        for ($i = 0; $i < 20; $i++) {
            $this->actingAs($user)->post('/auth/logout')->assertRedirect();
        }
        $this->actingAs($user)->post('/auth/logout')->assertStatus(429);
    }

    public function test_session_cookie_is_secure_by_default_in_production(): void
    {
        $this->assertTrue($this->sessionSecure('production', null));
        $this->assertNull($this->sessionSecure('local', null));
        $this->assertFalse($this->sessionSecure('production', 'false'));
    }

    private function sessionSecure(string $env, ?string $secure): mixed
    {
        $keys = ['APP_ENV' => $env, 'SESSION_SECURE_COOKIE' => $secure];
        $previous = [];
        foreach ($keys as $k => $v) {
            $previous[$k] = [$_ENV[$k] ?? null, $_SERVER[$k] ?? null, getenv($k)];
            unset($_ENV[$k], $_SERVER[$k]);
            $v === null ? putenv($k) : putenv("$k=$v");
        }
        try {
            return (require base_path('config/session.php'))['secure'];
        } finally {
            foreach ($previous as $k => [$e, $s, $g]) {
                if ($e !== null) {
                    $_ENV[$k] = $e;
                }
                if ($s !== null) {
                    $_SERVER[$k] = $s;
                }
                $g === false ? putenv($k) : putenv("$k=$g");
            }
        }
    }
}
