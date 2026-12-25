<?php

// Rutas del módulo Catálogo.
// Una ruta es como el letrero de una ventanilla: cuando el navegador pide una dirección,
// aquí se decide quién la atiende.

use App\Modules\Catalogo\Http\Controllers\VerCatalogoController;
use Illuminate\Support\Facades\Route;

// Lista de oficinas que tienen catálogo.
// - Dirección: GET /api/v1/tienda/catalogo/oficinas (GET significa «solo quiero leer»).
// - La atiende el método offices() de VerCatalogoController y responde datos en JSON.
// - throttle:60,1 es un límite: máximo 60 pedidos por minuto por visitante,
//   para que nadie sature el sistema.
// - name() le pone un apodo a la ruta, para llamarla desde el código
//   sin escribir la dirección completa.
Route::get('/api/v1/tienda/catalogo/oficinas', [VerCatalogoController::class, 'listarOficinas'])
    ->middleware('throttle:60,1,catalogo')->name('api.tienda.catalogo.oficinas');

// Lista de conceptos (lo que se puede pagar) de una oficina.
// - Dirección: GET /api/v1/tienda/catalogo?office_id=7 (7 es un ejemplo de oficina).
// - Como aquí no se indica un método, Laravel usa __invoke() de VerCatalogoController.
// - middleware(): el mismo límite de 60 pedidos por minuto.
// - prefix(): antepone 'api/v1/tienda' a la dirección.
// - name() aparece dos veces y los textos se unen: el apodo final es 'api.tienda.catalogo.index'.
// Se conservan el apodo y la dirección que ya existían, porque el navegador los usa:
// si se cambian, las pantallas actuales podrían dejar de funcionar.
Route::middleware('throttle:60,1,catalogo')
    ->prefix('api/v1/tienda')
    ->name('api.tienda.')
    ->get('/catalogo', VerCatalogoController::class)
    ->name('catalogo.index');

// Página del catálogo que ve el público.
// - Dirección: /tienda/catalogo
// - Route::view muestra directamente una pantalla, sin pasar por un controlador.
// - La pantalla está en resources/views/modules/catalogo/catalogo.blade.php.
// El catálogo tiene su propia página; la portada de la tienda es la página de inicio para explorar.
Route::view('/tienda/catalogo', 'modules.catalogo.catalogo')->name('tienda.catalogo');
