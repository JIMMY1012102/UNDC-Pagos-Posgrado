<?php

namespace App\Providers;

use App\Modules\Asistente\Contracts\AssistantProvider;
use App\Modules\Asistente\Services\AgentAssistantProvider;
use App\Modules\Catalogo\Contracts\DisponibilidadConcepto;
use App\Modules\Catalogo\Contracts\NombresYPreciosCatalogo;
use App\Modules\Catalogo\Services\ListarCatalogoPorOficina;
use App\Modules\Catalogo\Services\VerificarConceptoDisponible;
use App\Modules\Catalogo\Contracts\PreciosOficiales;
use App\Modules\Catalogo\Services\CalcularPrecioOficialConcepto;
use App\Modules\Pagos\Contracts\OrderPaymentStatus;
use App\Modules\Pagos\Services\OrderPaymentGuard;
use App\Modules\Pagos\Contracts\PaymentGateway;
use App\Modules\Pagos\Services\UnavailablePaymentGateway;
use App\Modules\Pagos\Services\CulqiGateway;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DisponibilidadConcepto::class, VerificarConceptoDisponible::class);
        $this->app->bind(AssistantProvider::class, AgentAssistantProvider::class);
        $this->app->bind(NombresYPreciosCatalogo::class, ListarCatalogoPorOficina::class);
        $this->app->bind(PreciosOficiales::class, CalcularPrecioOficialConcepto::class);
        $this->app->bind(OrderPaymentStatus::class, OrderPaymentGuard::class);
        // `culqi_enabled` ya exige CULQI_ENABLED=true y las llaves (config/payments.php).
        // Apagado, se usa la pasarela de reemplazo.
        $this->app->bind(PaymentGateway::class, fn ($app) => $app->make(
            config('payments.culqi_enabled') ? CulqiGateway::class : UnavailablePaymentGateway::class,
        ));
    }

    public function boot(): void
    {
        RateLimiter::for('market-login', function (Request $request) {
            $response = function (Request $request, array $headers) {
                return redirect()->route('tienda.login')
                    ->withErrors(['email' => 'Has realizado varios intentos de acceso. Espera un minuto y vuelve a intentarlo.'])
                    ->withInput($request->only('email'))
                    ->withHeaders($headers);
            };
            $email = mb_strtolower(trim((string) $request->input('email')));

            $limits = [Limit::perMinute(10)->by($request->ip())->response($response)];
            // Sin correo la validación falla antes de autenticar: no hay cuenta que proteger.
            if ($email !== '') {
                $limits[] = Limit::perMinutes(5, 5)->by('login-email:'.sha1($email))->response($response);
            }

            return $limits;
        });

        // Menú de preguntas frecuentes (sin IA): límite por minuto propio, sin tope diario.
        RateLimiter::for('asistente-faq', fn (Request $request) => Limit::perMinute(60)
            ->by('asistente-faq:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('asistente-mensajes', function (Request $request) {
            // Con sesión cuenta cada cuenta; los visitantes siguen limitados por IP.
            $who = $request->user() ? 'u:'.$request->user()->getAuthIdentifier() : 'ip:'.$request->ip();

            return [
                Limit::perMinute(20)->by('asistente-min:'.$who),
                Limit::perDay(max(1, (int) config('services.asistente.limite_diario', 100)))
                    ->by('asistente-dia:'.$who),
            ];
        });

        foreach (['market-access' => 30, 'market-oauth' => 15,
            'market-registration' => 10, 'market-profile' => 20] as $name => $attempts) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($attempts)
                ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
        }
    }
}
