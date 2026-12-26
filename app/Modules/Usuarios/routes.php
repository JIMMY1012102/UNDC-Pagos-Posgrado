<?php

// Rutas del módulo Usuarios: entrar, registrarse, salir y completar los datos personales.
// Una ruta es como el letrero de una ventanilla: cuando el navegador pide una dirección,
// aquí se decide quién la atiende.
//
// Palabras que se repiten:
// - get: solo ver o leer.  post: enviar datos o hacer una acción.  put: actualizar datos.
// - middleware: el vigilante que revisa antes de dejar pasar.
// - auth: solo pasa quien ya inició sesión.
// - throttle: límite de intentos, para que nadie sature ni adivine contraseñas.
//   Los límites «market-...» están definidos en app/Providers/AppServiceProvider.php.
// - name(): apodo de la ruta, para llamarla desde el código sin escribir la dirección.

use App\Modules\Usuarios\Http\Controllers\PerfilCompradorApiController;
use Illuminate\Support\Facades\Route;

// ── 1. Pantalla de inicio de sesión ─────────────────────────────────────────
// GET /tienda/login muestra directamente la pantalla, sin pasar por un controlador.
Route::view('/tienda/login', 'modules.usuarios.login')->name('tienda.login');

// ── 2. Datos del comprador en formato JSON ──────────────────────────────────
// El sistema sabe quién eres por tu sesión, que él mismo controla.
// Nunca se confía en un user_id enviado por el navegador, porque alguien podría
// cambiar el número y ver o modificar los datos de otra persona.
// Todas exigen sesión iniciada y permiten 30 pedidos por minuto.
// prefix() antepone 'api/v1/acceso' a la dirección y name() antepone 'api.acceso.' al apodo.
Route::middleware(['auth', 'throttle:market-access'])
    ->prefix('api/v1/acceso')
    ->name('api.acceso.')
    ->group(function (): void {
        // ¿Ya completó sus datos? Indica cuál es el siguiente paso.
        Route::get('/estado', [PerfilCompradorApiController::class, 'consultarSiPerfilEstaCompleto'])->name('estado');
        // Consultar mis datos.
        Route::get('/perfil', [PerfilCompradorApiController::class, 'verPerfil'])->name('perfil.show');
        // Actualizar mis datos.
        Route::put('/perfil', [PerfilCompradorApiController::class, 'guardarPerfil'])->name('perfil.update');
    });

// ── 3. Entrar con Google ────────────────────────────────────────────────────
// Está apagado hasta que la OTI entregue la configuración: mientras tanto,
// estas direcciones responden «página no encontrada» (error 404).
// Límite: 15 pedidos por minuto.
Route::middleware('throttle:market-oauth')->group(function (): void {
    // Paso de ida: envía a la persona a Google para que se identifique.
    Route::get('/auth/google/redirect', [\App\Modules\Usuarios\Http\Controllers\EntrarConGoogleController::class, 'irAGoogle'])->name('auth.google.redirect');
    // Paso de vuelta: Google devuelve a la persona y aquí se abre su sesión.
    Route::get('/auth/google/callback', [\App\Modules\Usuarios\Http\Controllers\EntrarConGoogleController::class, 'recibirRespuestaDeGoogle'])->name('auth.google.callback');
});

// ── 4. Cerrar sesión ────────────────────────────────────────────────────────
// Tiene su propio límite (20 por minuto) para que se pueda salir aunque ya se hayan
// agotado los pedidos de otras rutas.
// Sigue protegido: usa POST, exige sesión iniciada y Laravel verifica un sello secreto
// (CSRF) que impide que otra página web cierre tu sesión sin permiso.
Route::post('/auth/logout', [\App\Modules\Usuarios\Http\Controllers\EntrarConGoogleController::class, 'cerrarSesion'])->middleware(['auth', 'throttle:20,1,logout'])->name('auth.logout');

// ── 5. Formularios de cuenta y perfil ───────────────────────────────────────
// Todos los formularios que envían datos están protegidos con la sesión y el sello CSRF.

// Mostrar el formulario de registro. Si ya iniciaste sesión, te lleva a tu perfil.
Route::get('/tienda/registro', [\App\Modules\Usuarios\Http\Controllers\RegistroIngresoYPerfilController::class, 'mostrarRegistro'])->name('tienda.registro');

// Crear la cuenta. Límite: 10 intentos por minuto.
Route::middleware('throttle:market-registration')->group(function (): void {
    Route::post('/tienda/registro', [\App\Modules\Usuarios\Http\Controllers\RegistroIngresoYPerfilController::class, 'registrarComprador'])->name('tienda.registro.store');
});

// Iniciar sesión con correo y contraseña.
// Límite: 10 intentos por minuto desde la misma conexión y 5 cada 5 minutos para el mismo correo.
Route::post('/tienda/login', [\App\Modules\Usuarios\Http\Controllers\RegistroIngresoYPerfilController::class, 'iniciarSesion'])
    ->middleware('throttle:market-login')->name('tienda.login.store');

// Mostrar el formulario de mis datos personales (requiere sesión).
Route::get('/tienda/perfil', [\App\Modules\Usuarios\Http\Controllers\RegistroIngresoYPerfilController::class, 'mostrarPerfil'])->middleware('auth')->name('tienda.perfil');

// Guardar mis datos personales (requiere sesión). Límite: 20 por minuto.
Route::post('/tienda/perfil', [\App\Modules\Usuarios\Http\Controllers\RegistroIngresoYPerfilController::class, 'guardarPerfil'])->middleware(['auth', 'throttle:market-profile'])->name('tienda.perfil.store');

// ── 6. Olvidé mi contraseña y verificar correo ──────────────────────────────
// Apagado por el interruptor MARKET_ACCOUNT_MAIL_ENABLED (config/market.php) hasta que la OTI
// entregue el SMTP: mientras esté en false, todas estas direcciones responden 404.
Route::middleware([\App\Modules\Usuarios\Http\Middleware\PermitirSoloSiCorreoActivo::class, 'throttle:5,1,olvide-contrasena'])->group(function (): void {
    $recuperarContrasena = \App\Modules\Usuarios\Http\Controllers\RecuperarContrasenaController::class;
    Route::get('/tienda/olvide-contrasena', [$recuperarContrasena, 'mostrarOlvideContrasena'])->name('password.request');
    Route::post('/tienda/olvide-contrasena', [$recuperarContrasena, 'enviarEnlaceDeRecuperacion'])->name('password.email');
    Route::get('/tienda/restablecer-contrasena/{token}', [$recuperarContrasena, 'mostrarCambioContrasena'])->name('password.reset');
    Route::post('/tienda/restablecer-contrasena/{token}', [$recuperarContrasena, 'cambiarContrasena'])->name('password.update');
});

Route::middleware([\App\Modules\Usuarios\Http\Middleware\PermitirSoloSiCorreoActivo::class, 'auth'])->group(function (): void {
    $verificarCorreo = \App\Modules\Usuarios\Http\Controllers\VerificarCorreoController::class;
    Route::get('/tienda/verificar-correo', [$verificarCorreo, 'mostrarAvisoVerificarCorreo'])->name('tienda.verificacion.aviso');
    Route::get('/tienda/verificar-correo/{id}/{hash}', [$verificarCorreo, 'confirmarCorreo'])->middleware(['signed', 'throttle:6,1,verificar-correo'])->name('verification.verify');
    Route::post('/tienda/verificar-correo/reenviar', [$verificarCorreo, 'reenviarEnlaceDeVerificacion'])->middleware('throttle:5,1,reenviar-verificacion')->name('tienda.verificacion.reenviar');
});
