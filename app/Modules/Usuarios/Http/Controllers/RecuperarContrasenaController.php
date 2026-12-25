<?php

namespace App\Modules\Usuarios\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\RegistrarAuditoria;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/** «Olvidé mi contraseña»: solo cuentas con contraseña propia (no las de Google). */
final class RecuperarContrasenaController extends Controller
{
    public function mostrarOlvideContrasena()
    {
        return view('modules.usuarios.forgot-password');
    }

    public function enviarEnlaceDeRecuperacion(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:254']]);
        $email = mb_strtolower(trim($data['email']));

        $user = User::query()->where('email', $email)->first();
        if ($user !== null && ! $user->esCuentaGoogle()) {
            Password::broker()->sendResetLink(['email' => $email]);
        }

        // Misma respuesta exista o no el correo: no se revela qué cuentas hay.
        return back()->with('status', 'Si el correo está registrado, te enviamos un enlace para restablecer tu contraseña.');
    }

    public function mostrarCambioContrasena(Request $request, string $token)
    {
        return view('modules.usuarios.reset-password', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function cambiarContrasena(Request $request, RegistrarAuditoria $audit)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:128', 'confirmed', PasswordRule::min(12)],
        ]);

        $status = Password::broker()->reset(
            ['email' => $data['email'], 'password' => $data['password'], 'password_confirmation' => $request->input('password_confirmation'), 'token' => $data['token']],
            function (User $user, string $password) use ($audit): void {
                if ($user->esCuentaGoogle()) {
                    return; // Las cuentas de Google no usan contraseña.
                }
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
                $audit->anotarEvento('cuenta.contrasena_restablecida', 'usuario', (int) $user->id, (int) $user->id);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'El enlace no es válido o ya venció. Pide uno nuevo.'])->withInput($request->only('email'));
        }

        return redirect()->route('tienda.login')->with('auth_error', 'Tu contraseña se actualizó. Ya puedes iniciar sesión.');
    }
}
