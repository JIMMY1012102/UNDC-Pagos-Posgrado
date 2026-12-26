<?php

use App\Modules\Pedidos\Http\Controllers\AgregarYQuitarDelCarritoController;
use App\Modules\Pedidos\Http\Controllers\CrearYModificarPedidosController;
use App\Modules\Pedidos\Http\Controllers\ResumenAntesDePagarController;
use Illuminate\Support\Facades\Route;

// Carrito y pedidos: los cobros reales siguen deshabilitados.
Route::view('/tienda/carrito', 'modules.pedidos.cart')->name('tienda.carrito');

Route::middleware('throttle:60,1,carrito')
    ->prefix('api/v1/tienda')
    ->name('api.tienda.')
    ->group(function (): void {
        Route::post('/carritos', [AgregarYQuitarDelCarritoController::class, 'crearCarrito'])->name('carritos.create');
        Route::get('/carritos/actual', [AgregarYQuitarDelCarritoController::class, 'verCarrito'])->name('carritos.show');
        Route::post('/carritos/actual/items', [AgregarYQuitarDelCarritoController::class, 'agregarConcepto'])->name('carritos.add');
        Route::delete('/carritos/actual/items/{idFilaCarrito}', [AgregarYQuitarDelCarritoController::class, 'quitarConcepto'])
            ->whereNumber('idFilaCarrito')->name('carritos.remove');
    });

Route::middleware(['auth', 'throttle:30,1,precompra'])
    ->prefix('api/v1/tienda')
    ->name('api.tienda.')
    ->group(function (): void {
        Route::post('/precompra/vincular-carrito', [ResumenAntesDePagarController::class, 'vincularCarritoACuenta'])->name('precompra.claim');
        Route::get('/precompra/resumen', [ResumenAntesDePagarController::class, 'mostrarResumenAntesDePagar'])->name('precompra.summary');
    });

Route::middleware('auth')->get('/tienda/mis-pedidos', fn () => response()->view('modules.pedidos.orders')->header('Cache-Control', 'no-store'))->name('tienda.pedidos');
Route::middleware(['auth', 'throttle:30,1,pedidos'])->prefix('api/v1/tienda')->group(function (): void {
    Route::post('/pedidos/cotizar', [CrearYModificarPedidosController::class, 'cotizarCarrito']);
    Route::post('/pedidos', [CrearYModificarPedidosController::class, 'crearPedido']);
    Route::get('/pedidos', [CrearYModificarPedidosController::class, 'listarPedidos']);
    Route::post('/pedidos/{codigoPedido}/modificar', [CrearYModificarPedidosController::class, 'modificarPedido'])->where('codigoPedido', 'UNDC-[0-9A-Z]{26}');
    Route::get('/pedidos/{codigoPedido}', [CrearYModificarPedidosController::class, 'verPedido'])->where('codigoPedido', 'UNDC-[0-9A-Z]{26}');
});
