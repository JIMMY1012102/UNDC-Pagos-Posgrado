<?php

namespace App\Providers;

use App\Modules\Asistente\Contracts\GeneradorRespuestasIA;
use App\Modules\Asistente\Services\PedirRespuestaAgenteOtia;
use App\Modules\Catalogo\Contracts\DisponibilidadConcepto;
use App\Modules\Catalogo\Contracts\NombresYPreciosCatalogo;
use App\Modules\Catalogo\Services\ListarCatalogoPorOficina;
use App\Modules\Catalogo\Services\VerificarConceptoDisponible;
use App\Modules\Catalogo\Contracts\PreciosOficiales;
use App\Modules\Catalogo\Services\CalcularPrecioOficialConcepto;
use App\Modules\Pagos\Contracts\PagosDelPedido;
use App\Modules\Pagos\Services\BuscarPagosDelPedido;
use App\Modules\Pagos\Contracts\PasarelaPago;
use App\Modules\Pagos\Services\PasarelaApagada;
use App\Modules\Pagos\Services\ConexionApiCulqi;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DisponibilidadConcepto::class, VerificarConceptoDisponible::class);
        $this->app->bind(GeneradorRespuestasIA::class, PedirRespuestaAgenteOtia::class);
        $this->app->bind(NombresYPreciosCatalogo::class, ListarCatalogoPorOficina::class);
        $this->app->bind(PreciosOficiales::class, CalcularPrecioOficialConcepto::class);
        $this->app->bind(PagosDelPedido::class, BuscarPagosDelPedido::class);
        // `culqi_enabled` ya exige CULQI_ENABLED=true y las llaves (config/payments.php).
        // Apagado, se usa la pasarela de reemplazo.
        $this->app->bind(PasarelaPago::class, fn ($app) => $app->make(
            config('payments.culqi_enabled') ? ConexionApiCulqi::class : PasarelaApagada::class,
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
            $correo = mb_strtolower(trim((string) $request->input('email')));

            $limites = [Limit::perMinute(10)->by($request->ip())->response($response)];
            // Sin correo la validación falla antes de autenticar: no hay cuenta que proteger.
            if ($correo !== '') {
                $limites[] = Limit::perMinutes(5, 5)->by('login-email:'.sha1($correo))->response($response);
            }

            return $limites;
        });

        // Menú de preguntas frecuentes (sin IA): límite por minuto propio, sin tope diario.
        RateLimiter::for('asistente-faq', fn (Request $request) => Limit::perMinute(60)
            ->by('asistente-faq:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('asistente-mensajes', function (Request $request) {
            // Con sesión cuenta cada cuenta; los visitantes siguen limitados por IP.
            $quienEscribe = $request->user() ? 'u:'.$request->user()->getAuthIdentifier() : 'ip:'.$request->ip();

            return [
                Limit::perMinute(20)->by('asistente-min:'.$quienEscribe),
                Limit::perDay(max(1, (int) config('services.asistente.limite_diario', 100)))
                    ->by('asistente-dia:'.$quienEscribe),
            ];
        });

        foreach (['market-access' => 30, 'market-oauth' => 15,
            'market-registration' => 10, 'market-profile' => 20] as $nombreLimite => $intentosPorMinuto) {
            RateLimiter::for($nombreLimite, fn (Request $request) => Limit::perMinute($intentosPorMinuto)
                ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
        }
    }
}
