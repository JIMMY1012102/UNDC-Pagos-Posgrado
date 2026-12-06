<?php

namespace Tests\Feature;

use App\Modules\Pagos\Data\NotificationReference;
use App\Modules\Pagos\Data\ProviderStatusResult;
use App\Modules\Pagos\Enums\TransactionStatus;
use App\Modules\Pagos\Services\StartPaymentAttemptService;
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
        $mensaje = 'Has realizado varios intentos de acceso. Espera unos minutos y vuelve a intentarlo.';
        foreach (['inexistente@example.test', 'otro@example.test'] as $correo) {
            RateLimiter::clear('login-email:'.sha1($correo));
            for ($i = 1; $i <= 6; $i++) {
                $r = $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.$i"])
                    ->post('/tienda/login', ['email' => strtoupper($correo), 'password' => 'mala-clave']);
            }
            $r->assertRedirect()->assertSessionHasErrors(['email' => $mensaje]);
        }
    }

    public function test_firma_invalida_no_reserva_la_clave_y_el_duplicado_legitimo_sigue(): void
    {
        [$buyer, $code] = $this->payableOrder();
        $gateway = $this->fakeGateway();
        app(StartPaymentAttemptService::class)->start($buyer->id, $code);

        $gateway->nextNotification = new NotificationReference('EV-T072', 'FAKE-'.$code.'-1', false);
        $this->postJson('/api/v1/pagos/notificaciones/fake')->assertAccepted()->assertJsonPath('status', 'rejected');
        $this->assertSame(0, DB::table('tienda_eventos_notificacion_pago')->where('clave_evento', 'EV-T072')->count());

        $gateway->nextNotification = new NotificationReference('EV-T072', 'FAKE-'.$code.'-1', true);
        $gateway->nextStatus = new ProviderStatusResult(TransactionStatus::Declined, 'DENEGADO', 'TX-T072', 5020, 'PEN', str_repeat('d', 64));
        $this->postJson('/api/v1/pagos/notificaciones/fake')->assertAccepted()->assertJsonPath('status', 'processed');

        $this->postJson('/api/v1/pagos/notificaciones/fake')->assertOk()->assertJsonPath('status', 'duplicate');
    }

    public function test_asistente_tiene_tope_diario_y_sigue_el_limite_por_minuto(): void
    {
        config(['services.asistente.limite_diario' => 3, 'services.gemini.api_key' => 'k', 'services.gemini.model' => 'm']);
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'ok']]]]]])]);
        RateLimiter::clear('asistente-dia:127.0.0.1');
        RateLimiter::clear('asistente-min:127.0.0.1');

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])->assertOk();
        }
        $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])->assertStatus(429);

        config(['services.asistente.limite_diario' => 1000]);
        RateLimiter::clear('asistente-dia:127.0.0.1');
        RateLimiter::clear('asistente-min:127.0.0.1');
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])->assertOk();
        }
        $this->postJson('/api/v1/asistente/mensajes', ['message' => 'Hola'])->assertStatus(429);
    }
}
