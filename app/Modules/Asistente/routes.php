<?php

use App\Modules\Asistente\Http\Controllers\AssistantController;
use Illuminate\Support\Facades\Route;

// routes/api.php agrega automáticamente el prefijo /api y el middleware API.
// 'web' añade cookies, sesión y CSRF (el widget envía X-CSRF-TOKEN) y va antes del throttle
// para que $request->user() ya exista al calcular la clave del límite.
Route::post('/v1/asistente/mensajes', AssistantController::class)
    ->middleware(['web', 'throttle:asistente-mensajes'])
    ->name('api.asistente.mensajes.store');
