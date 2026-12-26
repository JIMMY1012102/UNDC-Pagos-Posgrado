<?php

namespace App\Modules\Usuarios\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Usuarios\Services\BuscarOCrearCuentaGoogle;
use App\Modules\Usuarios\Services\GuardarPerfilComprador;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/** Permite entrar con Google. También cierra la sesión de cualquier cuenta. */
final class EntrarConGoogleController extends Controller
{
    public function irAGoogle(Request $request): RedirectResponse
    {
        abort_unless($this->estaActivoIngresoConGoogle($request), 404);

        // Stateful OAuth 2.0: Socialite protects the redirect/callback with state.
        return Socialite::driver('google')->redirect();
    }

    public function recibirRespuestaDeGoogle(Request $request, BuscarOCrearCuentaGoogle $buscarOCrearCuentaGoogle, GuardarPerfilComprador $guardarPerfilComprador): RedirectResponse
    {
        abort_unless($this->estaActivoIngresoConGoogle($request), 404);

        if ($request->has('error')) {
            return redirect('/tienda/login')->with('auth_error', 'No se completó el inicio de sesión.');
        }

        try {
            $cuentaGoogle = Socialite::driver('google')->user();
            $usuario = $buscarOCrearCuentaGoogle->buscarOCrearCuenta($cuentaGoogle);
        } catch (Throwable $e) {
            report($e);

            // Never expose OAuth access tokens, provider details, or emails.
            return redirect('/tienda/login')->with('auth_error', 'No se pudo validar la cuenta. Contacta con soporte.');
        }

        Auth::guard('web')->login($usuario);
        $request->session()->regenerate();
        $request->session()->put('market_google_profile', [
            'first_names' => (string) ($cuentaGoogle->user['given_name'] ?? ''),
            'last_names' => (string) ($cuentaGoogle->user['family_name'] ?? ''),
        ]);

        // Public catalog remains available before authentication; the first
        // authenticated visit needs a profile once, subsequent visits do not.
        $paginaSiguiente = $guardarPerfilComprador->tienePerfilCompleto((int) $usuario->id)
            ? '/tienda/carrito'
            : '/tienda/perfil';

        return redirect($paginaSiguiente)->with('auth_success', 'Sesión iniciada correctamente.');
    }

    public function cerrarSesion(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($request->input('return_to') === 'login' ? '/tienda/login' : '/tienda');
    }

    private function estaActivoIngresoConGoogle(Request $request): bool
    {
        return config('services.google.enabled') === true
            && filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'))
            && $request->isSecure()
            && str_starts_with((string) config('services.google.redirect'), 'https://');
    }
}
