<?php

use App\Modules\Usuarios\Http\Controllers\BuyerProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/tienda/login', 'modules.usuarios.login')->name('tienda.login');

// Authentication is provided by a trusted session, never by user_id in JSON.
Route::middleware(['auth', 'throttle:market-access'])
    ->prefix('api/v1/acceso')
    ->name('api.acceso.')
    ->group(function (): void {
        Route::get('/estado', [BuyerProfileController::class, 'state'])->name('estado');
        Route::get('/perfil', [BuyerProfileController::class, 'show'])->name('perfil.show');
        Route::put('/perfil', [BuyerProfileController::class, 'update'])->name('perfil.update');
    });

// Web-session OAuth routes: keep Google login disabled until OTI configuration.
Route::middleware('throttle:market-oauth')->group(function (): void {
    Route::get('/auth/google/redirect', [\App\Modules\Usuarios\Http\Controllers\GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [\App\Modules\Usuarios\Http\Controllers\GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});
// Logout must remain available even when browsing exhausts an API rate limit.
// POST, the web CSRF middleware and the authenticated session still protect it.
Route::post('/auth/logout', [\App\Modules\Usuarios\Http\Controllers\GoogleAuthController::class, 'logout'])->middleware(['auth', 'throttle:20,1'])->name('auth.logout');


// Account and profile web forms use Laravel CSRF and session protection.
Route::get('/tienda/registro', [\App\Modules\Usuarios\Http\Controllers\AccountController::class, 'registerForm'])->name('tienda.registro');
Route::middleware('throttle:market-registration')->group(function (): void {
    Route::post('/tienda/registro', [\App\Modules\Usuarios\Http\Controllers\AccountController::class, 'register'])->name('tienda.registro.store');
});
Route::post('/tienda/login', [\App\Modules\Usuarios\Http\Controllers\AccountController::class, 'login'])
    ->middleware('throttle:market-login')->name('tienda.login.store');
Route::get('/tienda/perfil', [\App\Modules\Usuarios\Http\Controllers\AccountController::class, 'profileForm'])->middleware('auth')->name('tienda.perfil');
Route::post('/tienda/perfil', [\App\Modules\Usuarios\Http\Controllers\AccountController::class, 'saveProfile'])->middleware(['auth', 'throttle:market-profile'])->name('tienda.perfil.store');
