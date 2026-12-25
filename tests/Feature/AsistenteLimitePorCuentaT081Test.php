<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** T081: con sesión el límite de OTIA va por cuenta; los visitantes siguen limitados por IP. */
class AsistenteLimitePorCuentaT081Test extends TestCase
{
    use RefreshDatabase;

    private function prepararProveedor(int $limiteDiario): void
    {
        config(['services.asistente.limite_diario' => $limiteDiario,
            'services.gemini.api_key' => 'k', 'services.gemini.model' => 'm']);
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'ok']]]]]])]);
    }

    private function iniciarSesion(User $user): void
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->post('/tienda/login', ['email' => $user->email, 'password' => 'Demo-password-2026']);
        $this->assertAuthenticatedAs($user);
    }

    private function preguntar(): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola']);
    }

    private function limpiar(array $quienes): void
    {
        foreach ($quienes as $quien) {
            foreach (['asistente-min:', 'asistente-dia:'] as $prefijo) {
                RateLimiter::clear(md5('asistente-mensajes'.$prefijo.$quien));
            }
        }
    }

    public function test_dos_cuentas_en_la_misma_ip_no_comparten_el_limite_y_el_visitante_va_por_ip(): void
    {
        $a = User::factory()->create(['password' => 'Demo-password-2026']);
        $b = User::factory()->create(['password' => 'Demo-password-2026']);
        $this->prepararProveedor(2);
        $this->limpiar(['ip:127.0.0.1', "u:{$a->id}", "u:{$b->id}"]);

        $this->iniciarSesion($a);
        $this->preguntar()->assertOk();
        $this->preguntar()->assertOk();
        $this->assertRespaldo($this->preguntar());

        // Otra cuenta, misma IP: contador propio.
        $this->iniciarSesion($b);
        $this->preguntar()->assertOk();
        $this->preguntar()->assertOk();
        $this->assertRespaldo($this->preguntar());

        // Visitante sin sesión: no consumió nada de las cuentas y se limita por IP.
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->assertGuest();
        $this->preguntar()->assertOk();
        $this->preguntar()->assertOk();
        $this->assertRespaldo($this->preguntar());
    }

    /** T104: al agotar el tope diario no hay 429; responde el respaldo con las preguntas frecuentes (sin IA). */
    private function assertRespaldo(\Illuminate\Testing\TestResponse $response): void
    {
        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.answer', \App\Modules\Asistente\Services\PreguntasFrecuentesAsistente::FALLBACK)
            ->assertJsonStructure(['data' => ['menu' => [['id', 'etiqueta']]]]);
    }

    public function test_la_ruta_exige_csrf_y_responde_419_sin_token(): void
    {
        $this->prepararProveedor(100);
        $this->limpiar(['ip:127.0.0.1']);

        // Laravel apaga el CSRF en pruebas; aquí se vuelve a encender como en producción.
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery {
            protected function runningUnitTests()
            {
                return false;
            }
        });

        $this->preguntar()->assertStatus(419);

        $this->withSession(['_token' => 'token-de-prueba'])
            ->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'], ['X-CSRF-TOKEN' => 'token-de-prueba'])
            ->assertOk();
    }
}
