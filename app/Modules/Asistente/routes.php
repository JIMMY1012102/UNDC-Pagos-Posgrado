<?php

use App\Modules\Asistente\Http\Controllers\ChatAsistenteController;
use App\Modules\Asistente\Http\Middleware\LimitarMensajesAsistente;
use Illuminate\Support\Facades\Route;

// routes/api.php agrega automáticamente el prefijo /api y el middleware API.
// 'web' añade cookies, sesión y CSRF (el widget envía X-CSRF-TOKEN) y va antes del throttle
// para que $request->user() ya exista al calcular la clave del límite.

// Preguntas frecuentes (lectura de la guía, sin IA). Su límite `asistente-faq` se declara en
// AppServiceProvider: en producción las rutas se guardan en caché y lo declarado aquí no se ejecuta.
Route::get('/v1/asistente/preguntas', [ChatAsistenteController::class, 'mostrarMenuPreguntas'])
    ->middleware(['web', 'throttle:asistente-faq'])
    ->name('api.asistente.preguntas.index');

// Mensajes: LimitarMensajesAsistente aplica `asistente-mensajes` (IA) o `asistente-faq` (si trae faq_id).
Route::post('/v1/asistente/mensajes', ChatAsistenteController::class)
    ->middleware(['web', LimitarMensajesAsistente::class])
    ->name('api.asistente.mensajes.store');
