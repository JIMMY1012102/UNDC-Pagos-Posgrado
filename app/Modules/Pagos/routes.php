<?php

use App\Modules\Pagos\Http\Controllers\PaymentAttemptController;
use App\Modules\Pagos\Http\Controllers\PaymentReceiptController;
use App\Modules\Pagos\Http\Controllers\PaymentNotificationController;
use Illuminate\Support\Facades\Route;

Route::post('/api/v1/tienda/pedidos/{code}/pago', [PaymentAttemptController::class, 'store'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('api.tienda.pedidos.pago.store');

Route::post('/api/v1/pagos/notificaciones/{provider}', [PaymentNotificationController::class, 'store'])
    ->middleware('throttle:120,1')
    ->name('api.pagos.notificaciones.store');

Route::get('/tienda/mis-pedidos/{code}/constancia', [PaymentReceiptController::class, 'show'])
    ->middleware(['auth', 'throttle:30,1'])
    ->name('tienda.pedidos.constancia');
