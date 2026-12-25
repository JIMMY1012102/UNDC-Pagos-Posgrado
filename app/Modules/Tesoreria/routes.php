<?php

use App\Modules\Tesoreria\Http\Controllers\PanelTesoreriaController;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\RoleMiddleware;

// Rutas de Tesoreria: solo lectura, rol Spatie «tesoreria». No exponer operaciones no implementadas.
Route::middleware(['auth', RoleMiddleware::using('tesoreria'), 'throttle:60,1,tesoreria'])
    ->get('/tesoreria/panel', PanelTesoreriaController::class)
    ->name('tesoreria.panel');
