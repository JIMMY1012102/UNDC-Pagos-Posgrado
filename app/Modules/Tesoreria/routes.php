<?php

use App\Modules\Tesoreria\Http\Controllers\TreasuryPanelController;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\RoleMiddleware;

// Rutas de Tesoreria: solo lectura, rol Spatie «tesoreria». No exponer operaciones no implementadas.
Route::middleware(['auth', RoleMiddleware::using('tesoreria'), 'throttle:60,1,tesoreria'])
    ->get('/tesoreria/panel', TreasuryPanelController::class)
    ->name('tesoreria.panel');
