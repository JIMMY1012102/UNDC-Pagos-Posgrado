<?php

namespace App\Modules\Usuarios\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Con el interruptor apagado, las rutas de correo de cuenta no existen (404). */
final class PermitirSoloSiCorreoActivo
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(config('market.account_mail_enabled') === true, 404);

        return $next($request);
    }
}
