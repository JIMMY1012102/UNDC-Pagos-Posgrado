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

    public function registrarComprador(Request $request, CrearCuentaComprador $crearCuentaComprador)
    {
        if ($request->user()) {
            return redirect('/tienda/perfil');
        }
        $request->merge(ReglasPerfilComprador::limpiarDatosDelPerfil($request->all()));
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $datosValidados = $request->validate(ReglasPerfilComprador::reglasConCamposExtra($request->all(), [
            'email' => ['required', 'email', 'max:254', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'max:128', 'confirmed', Password::min(12)],
        ]), ReglasPerfilComprador::mensajesDeError());
        $usuario = $crearCuentaComprador->crearCuenta($datosValidados);
        Auth::guard('web')->login($usuario);
        $request->session()->regenerate();
        if (config('market.account_mail_enabled') === true) {
            event(new Registered($usuario)); // Envía el enlace de verificación del correo.
            return redirect()->route('tienda.verificacion.aviso');
        }
        return redirect('/tienda/carrito');
    }

    public function iniciarSesion(Request $request, GuardarPerfilComprador $guardarPerfilComprador)
    {
        $datosValidados = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:128'],
        ]);
        $datosValidados['email'] = mb_strtolower(trim($datosValidados['email']));
        if (! Auth::guard('web')->attempt($datosValidados)) {
            return back()->withErrors(['email' => 'El correo o la contraseña no son correctos.'])
                ->withInput($request->only('email'));
        }
        $request->session()->regenerate();
        return redirect($guardarPerfilComprador->tienePerfilCompleto((int) $request->user()->id) ? '/tienda/carrito' : '/tienda/perfil');
    }

    public function mostrarPerfil(Request $request, GuardarPerfilComprador $guardarPerfilComprador)
    {
        if (! $request->user()) {
            return redirect('/tienda/login');
        }
        // Only provider-verified server-side session data is used for prefilling.
        $perfil = array_merge($request->session()->get('market_google_profile', []),
            array_filter($guardarPerfilComprador->buscarPerfil((int) $request->user()->id) ?? [], fn ($dato) => filled($dato)));
        // La primera vez (datos incompletos) se muestra solo el formulario, sin menú ni pie.
        $esPrimeraVez = ! $guardarPerfilComprador->tienePerfilCompleto((int) $request->user()->id);
        return response()->view('modules.usuarios.profile', ['profile' => $perfil, 'hideSiteChrome' => $esPrimeraVez])->header('Cache-Control', 'no-store');
    }

    public function guardarPerfil(Request $request, GuardarPerfilComprador $guardarPerfilComprador)
    {
        if (! $request->user()) {
            return redirect('/tienda/login');
        }
        $request->merge(ReglasPerfilComprador::limpiarDatosDelPerfil($request->all()));
        $datosValidados = $request->validate(ReglasPerfilComprador::reglasConCamposExtra($request->all()), ReglasPerfilComprador::mensajesDeError());
        $guardarPerfilComprador->guardarPerfil((int) $request->user()->id, array_merge($datosValidados, ['contact_email' => $request->user()->email]));
        $request->session()->forget('market_google_profile');
        return redirect('/tienda/carrito');
    }
}
