<?php

namespace Tests\Feature;

use App\Modules\Pagos\Data\DatosAvisoPasarela;
use App\Modules\Pagos\Data\RespuestaCobroPasarela;
use App\Modules\Pagos\Enums\EstadoCobroPasarela;
use App\Modules\Pagos\Services\PrepararFormularioPago;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Feature\Modules\Pagos\CreatesPayableOrder;
use Tests\TestCase;

class SeguridadLimitesT072Test extends TestCase
{
    use RefreshDatabase;
    use CreatesPayableOrder;

    public function test_login_se_bloquea_por_correo_desde_ips_distintas_y_responde_igual(): void
    {
        $mensaje = 'Has realizado varios intentos de acceso. Espera un minuto y vuelve a intentarlo.';
        foreach (['inexistente@example.test', 'otro@example.test'] as $correo) {
            RateLimiter::clear(md5('market-login'.'login-email:'.sha1($correo)));
            for ($i = 1; $i <= 6; $i++) {
                $r = $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.$i"])
                    ->post('/tienda/login', ['email' => strtoupper($correo), 'password' => 'mala-clave']);
            }
            $r->assertRedirect()->assertSessionHasErrors(['email' => $mensaje]);
        }
    }

    public function test_login_correo_existente_e_inexistente_dan_la_misma_respuesta_y_bloqueo(): void
    {
        $existente = \App\Models\User::factory()->create(['email' => 'existe@example.test']);
        $resultados = [];
        foreach ([$existente->email, 'noexiste@example.test'] as $correo) {
            $log = [];
            for ($i = 1; $i <= 6; $i++) {
                $r = $this->withServerVariables(['REMOTE_ADDR' => "10.1.0.$i"])
                    ->post('/tienda/login', ['email' => $correo, 'password' => 'mala-clave']);
                $log[] = [$r->status(), $r->headers->get('Location'), json_decode(json_encode(session('errors')), true)['default']['messages']['email'] ?? null];
            }
            $resultados[] = $log;
        }
        $this->assertSame($resultados[0], $resultados[1]);
        $this->assertStringContainsString('varios intentos', $resultados[0][5][2][0]);
        $this->assertStringContainsString('no son correctos', $resultados[0][4][2][0]);
    }

    public function test_firma_invalida_no_reserva_la_clave_y_el_duplicado_legitimo_sigue(): void
    {
        [$buyer, $code] = $this->payableOrder();
        $gateway = $this->fakeGateway();
        app(PrepararFormularioPago::class)->prepararFormulario($buyer->id, $code);

        $gateway->nextNotification = new DatosAvisoPasarela('EV-T072', 'FAKE-'.$code.'-1', false);
        $this->postJson('/api/v1/pagos/notificaciones/fake')->assertAccepted()->assertJsonPath('status', 'rejected');
        $this->assertSame(0, DB::table('tienda_eventos_notificacion_pago')->where('clave_evento', 'EV-T072')->count());

        $gateway->nextNotification = new DatosAvisoPasarela('EV-T072', 'FAKE-'.$code.'-1', true);
        $gateway->nextStatus = new RespuestaCobroPasarela(EstadoCobroPasarela::Declined, 'DENEGADO', 'TX-T072', 5020, 'PEN', str_repeat('d', 64));
        $this->postJson('/api/v1/pagos/notificaciones/fake')->assertAccepted()->assertJsonPath('status', 'processed');

        $this->postJson('/api/v1/pagos/notificaciones/fake')->assertOk()->assertJsonPath('status', 'duplicate');
    }

    public function test_asistente_tiene_tope_diario_y_sigue_el_limite_por_minuto(): void
    {
        config(['services.asistente.limite_diario' => 3, 'services.gemini.api_key' => 'k', 'services.gemini.model' => 'm']);
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'ok']]]]]])]);
        $this->limpiarContadoresAsistente();

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])->assertOk();
        }
        // T104: el tope diario ya no es un 429; responde el respaldo con las preguntas frecuentes.
        $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])
            ->assertOk()->assertJsonStructure(['data' => ['answer', 'menu']]);

        config(['services.asistente.limite_diario' => 1000]);
        $this->limpiarContadoresAsistente();
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])->assertOk();
        }
        $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])->assertStatus(429);
    }

    /** ThrottleRequests guarda cada contador con md5(nombre del limitador + clave). */
    private function limpiarContadoresAsistente(): void
    {
        foreach (['asistente-min:ip:127.0.0.1', 'asistente-dia:ip:127.0.0.1'] as $clave) {
            RateLimiter::clear(md5('asistente-mensajes'.$clave));
        }
    }
}
