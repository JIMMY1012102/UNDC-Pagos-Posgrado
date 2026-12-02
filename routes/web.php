<?php

use Illuminate\Support\Facades\Route;

// La portada pública adopta la nueva experiencia UNDC Market.
Route::view('/', 'paginas.inicio')->name('inicio');

// Interfaz de precompra: no crea pedidos ni procesa pagos.
Route::view('/tienda/accesibilidad', 'paginas.accesibilidad')
    ->name('tienda.accesibilidad');

Route::get('/tienda', function (\Illuminate\Http\Request $request) {
    if ($request->query('login') === '1') {
        return redirect()->route('tienda.login');
    }

    if ($request->hasAny(['q', 'category', 'view'])) {
        return redirect('/tienda/catalogo'.($request->getQueryString() ? '?'.$request->getQueryString() : ''));
    }

    return view('paginas.inicio');
})->name('tienda');

// Siete módulos web; Asistente se registra en routes/api.php bajo middleware API.
foreach (['Sispagos', 'Catalogo', 'Usuarios', 'Pedidos', 'Pagos', 'Tesoreria', 'Seguridad'] as $module) {
    require app_path("Modules/{$module}/routes.php");
}
