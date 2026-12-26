<?php

namespace App\Modules\Usuarios\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

/**
 * Con el interruptor encendido, una cuenta manual sin correo verificado no puede crear
 * ni modificar pedidos. Consultar y cotizar sigue permitido. Con el interruptor apagado no hace nada.
 * Las cuentas de Google (con identidad OAuth) ya vienen con el correo verificado por Google.
 */
final class ExigirCorreoVerificadoParaPedir
{
    public function handle(Request $request, Closure $next)
    {
        $usuario = $request->user();
        if (config('market.account_mail_enabled') === true
            && $usuario instanceof User
            && ! $request->isMethod('GET') && ! $request->isMethod('HEAD')
            && ! $request->is('*/cotizar')
            && ! $usuario->hasVerifiedEmail()
            && ! $usuario->esCuentaGoogle()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Verifica tu correo para crear pedidos.', 'code' => 'EMAIL_NOT_VERIFIED'], 403);
            }

            return redirect()->route('tienda.verificacion.aviso');
        }

        return $next($request);
    }
}
