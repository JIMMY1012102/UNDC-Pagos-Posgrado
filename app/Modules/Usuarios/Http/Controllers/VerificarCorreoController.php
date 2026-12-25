<?php

namespace App\Modules\Usuarios\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

/** Verificar el correo de las cuentas de registro manual. */
final class VerificarCorreoController extends Controller
{
    public function mostrarAvisoVerificarCorreo(Request $request)
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect('/tienda/carrito')
            : view('modules.usuarios.verify-email');
    }

    public function confirmarCorreo(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return redirect('/tienda/carrito');
    }

    public function reenviarEnlaceDeVerificacion(Request $request)
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', 'Te enviamos un nuevo enlace de verificación.');
    }
}
