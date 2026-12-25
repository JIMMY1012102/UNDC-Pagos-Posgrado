<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Detrás del proxy de Dokploy (HTTPS termina allí) Laravel debe confiar en X-Forwarded-*; sin esto
        // Request::isSecure() es falso y el acceso con Google queda apagado. Se activa con TRUSTED_PROXIES
        // ('*' o una lista de IP/CIDR separadas por coma); sin la variable no cambia nada.
        $trustedProxies = trim((string) env('TRUSTED_PROXIES', ''));
        if ($trustedProxies !== '') {
            $middleware->trustProxies(
                at: $trustedProxies === '*' ? '*' : array_map('trim', explode(',', $trustedProxies)),
            );
        }
        // El interruptor de correo de cuenta corre antes que 'auth': apagado, ni los invitados ven un 302.
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: \App\Modules\Usuarios\Http\Middleware\PermitirSoloSiCorreoActivo::class,
        );
        $middleware->append(\App\Http\Middleware\AgregarCabecerasSeguridad::class);
        $middleware->redirectGuestsTo(fn (Request $request) => route('tienda.login'));
        $middleware->validateCsrfTokens(except: ['api/v1/pagos/notificaciones/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
