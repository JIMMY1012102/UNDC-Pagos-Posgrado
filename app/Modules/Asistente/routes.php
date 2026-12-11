<?php

use App\Modules\Asistente\Http\Controllers\AssistantController;
use App\Modules\Asistente\Http\Middleware\AssistantThrottle;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

// routes/api.php agrega automáticamente el prefijo /api y el middleware API.
// 'web' añade cookies, sesión y CSRF (el widget envía X-CSRF-TOKEN) y va antes del throttle
// para que $request->user() ya exista al calcular la clave del límite.

// Preguntas frecuentes (lectura de la guía, sin IA): límite por minuto propio, sin tope diario.
RateLimiter::for('asistente-faq', fn (Request $request) => Limit::perMinute(60)
    ->by('asistente-faq:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

Route::get('/v1/asistente/preguntas', [AssistantController::class, 'faq'])
    ->middleware(['web', 'throttle:asistente-faq'])
    ->name('api.asistente.preguntas.index');

// Mensajes: AssistantThrottle aplica `asistente-mensajes` (IA) o `asistente-faq` (si trae faq_id).
Route::post('/v1/asistente/mensajes', AssistantController::class)
    ->middleware(['web', AssistantThrottle::class])
    ->name('api.asistente.mensajes.store');
