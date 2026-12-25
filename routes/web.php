<?php

use Illuminate\Support\Facades\Route;

// La portada pública adopta la nueva experiencia UNDC Market.
Route::view('/', 'paginas.inicio')->name('inicio');

// Interfaz de precompra: no crea pedidos ni procesa pagos.
Route::view('/tienda/accesibilidad', 'paginas.accesibilidad')
    ->name('tienda.accesibilidad');

Route::get('/tienda', \App\Modules\Catalogo\Http\Controllers\PortadaTiendaController::class)->name('tienda');

// Siete módulos web; Asistente se registra en routes/api.php bajo middleware API.
foreach (['Sispagos', 'Catalogo', 'Usuarios', 'Pedidos', 'Pagos', 'Tesoreria', 'Seguridad'] as $module) {
    // Pedidos: con el interruptor de correo encendido, exige correo verificado para crear pedidos.
    Route::middleware($module === 'Pedidos' ? [\App\Modules\Usuarios\Http\Middleware\ExigirCorreoVerificadoParaPedir::class] : [])
        ->group(app_path("Modules/{$module}/routes.php"));
}
