<?php

namespace App\Providers;

use App\Modules\Asistente\Contracts\AssistantProvider;
use App\Modules\Asistente\Services\AgentAssistantProvider;
use App\Modules\Catalogo\Contracts\CatalogItemLookup;
use App\Modules\Catalogo\Contracts\CatalogReferences;
use App\Modules\Catalogo\Services\CatalogService;
use App\Modules\Catalogo\Services\CatalogItemLookupService;
use App\Modules\Catalogo\Contracts\OrderQuoter;
use App\Modules\Catalogo\Services\OrderQuoteService;
use App\Modules\Pagos\Contracts\OrderPaymentStatus;
use App\Modules\Pagos\Services\OrderPaymentGuard;
use App\Modules\Pagos\Contracts\PaymentGateway;
use App\Modules\Pagos\Services\UnavailablePaymentGateway;
use App\Modules\Pagos\Services\PaymeFlexGateway;
use App\Modules\Pagos\Services\CulqiGateway;
use App\Support\PaymentProvider;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CatalogItemLookup::class, CatalogItemLookupService::class);
        $this->app->bind(AssistantProvider::class, AgentAssistantProvider::class);
        $this->app->bind(CatalogReferences::class, CatalogService::class);
        $this->app->bind(OrderQuoter::class, OrderQuoteService::class);
        $this->app->bind(OrderPaymentStatus::class, OrderPaymentGuard::class);
        // `payme_enabled` ya exige PAYME_ENABLED=true y las credenciales (config/payments.php).
        // Según PAYMENT_PROVIDER se usa Pay-me (por defecto) o Culqi; apagado, la pasarela de reemplazo.
        $this->app->bind(PaymentGateway::class, fn ($app) => $app->make(match (true) {
            ! PaymentProvider::enabled() => UnavailablePaymentGateway::class,
            PaymentProvider::active() === 'culqi' => CulqiGateway::class,
            default => PaymeFlexGateway::class,
        }));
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
