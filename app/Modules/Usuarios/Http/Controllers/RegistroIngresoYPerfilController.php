<?php

namespace App\Modules\Usuarios\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Usuarios\Services\CrearCuentaComprador;
use App\Modules\Usuarios\Services\GuardarPerfilComprador;
use App\Modules\Usuarios\Validation\ReglasPerfilComprador;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Páginas para registrarse, ingresar con contraseña y completar el perfil. */
final class RegistroIngresoYPerfilController extends Controller
{
    public function mostrarRegistro(Request $request)
    {
        return $request->user() ? redirect('/tienda/perfil') : view('modules.usuarios.register', ['profile' => []]);
    }

    public function registrarComprador(Request $request, CrearCuentaComprador $accounts)
    {
        if ($request->user()) {
            return redirect('/tienda/perfil');
        }
        $request->merge(ReglasPerfilComprador::limpiarDatosDelPerfil($request->all()));
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate(ReglasPerfilComprador::reglasConCamposExtra($request->all(), [
            'email' => ['required', 'email', 'max:254', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'max:128', 'confirmed', Password::min(12)],
        ]), ReglasPerfilComprador::mensajesDeError());
        $user = $accounts->crearCuenta($data);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        if (config('market.account_mail_enabled') === true) {
            event(new Registered($user)); // Envía el enlace de verificación del correo.
            return redirect()->route('tienda.verificacion.aviso');
        }
        return redirect('/tienda/carrito');
    }

    public function iniciarSesion(Request $request, GuardarPerfilComprador $profiles)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:128'],
        ]);
        $data['email'] = mb_strtolower(trim($data['email']));
        if (! Auth::guard('web')->attempt($data)) {
            return back()->withErrors(['email' => 'El correo o la contraseña no son correctos.'])
                ->withInput($request->only('email'));
        }
        $request->session()->regenerate();
        return redirect($profiles->tienePerfilCompleto((int) $request->user()->id) ? '/tienda/carrito' : '/tienda/perfil');
    }

    public function mostrarPerfil(Request $request, GuardarPerfilComprador $profiles)
    {
        if (! $request->user()) {
            return redirect('/tienda/login');
        }
        // Only provider-verified server-side session data is used for prefilling.
        $profile = array_merge($request->session()->get('market_google_profile', []),
            array_filter($profiles->buscarPerfil((int) $request->user()->id) ?? [], fn ($value) => filled($value)));
        // La primera vez (datos incompletos) se muestra solo el formulario, sin menú ni pie.
        $firstTime = ! $profiles->tienePerfilCompleto((int) $request->user()->id);
        return response()->view('modules.usuarios.profile', ['profile' => $profile, 'hideSiteChrome' => $firstTime])->header('Cache-Control', 'no-store');
    }

    public function guardarPerfil(Request $request, GuardarPerfilComprador $profiles)
    {
        if (! $request->user()) {
            return redirect('/tienda/login');
        }
        $request->merge(ReglasPerfilComprador::limpiarDatosDelPerfil($request->all()));
        $data = $request->validate(ReglasPerfilComprador::reglasConCamposExtra($request->all()), ReglasPerfilComprador::mensajesDeError());
        $profiles->guardarPerfil((int) $request->user()->id, array_merge($data, ['contact_email' => $request->user()->email]));
        $request->session()->forget('market_google_profile');
        return redirect('/tienda/carrito');
    }
}
