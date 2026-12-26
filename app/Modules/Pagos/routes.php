<?php

/*
 * ──────────────────────────────────────────────────────────────────────
 * Ventanillas del cobro en línea
 * Archivo: routes.php
 * ──────────────────────────────────────────────────────────────────────
 * Aquí se decide qué dirección web atiende cada parte del pago:
 * 1. El comprador pulsa «Pagar»           → se prepara el formulario de Culqi.
 * 2. Culqi avisa el resultado del cobro → se recibe y se confirma el pago.
 * 3. El comprador pide su constancia      → se muestra si el pedido ya está pagado.
 */

use App\Modules\Pagos\Http\Controllers\CrearCargoEnCulqiController;
use App\Modules\Pagos\Http\Controllers\PrepararFormularioPagoController;
use App\Modules\Pagos\Http\Controllers\VerConstanciaPagoController;
use App\Modules\Pagos\Http\Controllers\RecibirAvisosPasarelaController;
use Illuminate\Support\Facades\Route;

// 1. Botón «Pagar» de un pedido: entrega la «maquinita» (formulario) de Culqi. Aquí todavía no se cobra.
// El vigilante: solo con sesión iniciada (auth) y como máximo 10 intentos por minuto (throttle).
// {codigoPedido} es el código del pedido, por ejemplo UNDC-01J8K.
Route::post('/api/v1/tienda/pedidos/{codigoPedido}/pago', [PrepararFormularioPagoController::class, 'prepararFormulario'])
    ->middleware(['auth', 'throttle:10,1,pago'])
    ->name('api.tienda.pedidos.pago.store');

// 1b. Cobro con Culqi: el navegador entrega el token y el servidor crea el cargo.
// El monto sale de la base de datos, nunca del navegador.
Route::post('/api/v1/tienda/pedidos/{codigoPedido}/pago/culqi/cargo', [CrearCargoEnCulqiController::class, 'crearCargo'])
    ->middleware(['auth', 'throttle:10,1,pago'])
    ->name('api.tienda.pedidos.pago.culqi.cargo');

// 2. Buzón donde Culqi deja sus avisos de pago (servidor a servidor).
// No pide sesión porque quien llama es Culqi, no una persona;
// la seguridad está en la firma digital que se comprueba en el controlador.
// {nombrePasarela} es el nombre de la pasarela, hoy «culqi». Límite: 120 avisos por minuto.
Route::post('/api/v1/pagos/notificaciones/{nombrePasarela}', [RecibirAvisosPasarelaController::class, 'recibirAviso'])
    ->middleware('throttle:120,1,avisos-pago')
    ->name('api.pagos.notificaciones.store');

// 3. Constancia de pago de un pedido propio (solo con sesión iniciada).
Route::get('/tienda/mis-pedidos/{codigoPedido}/constancia', [VerConstanciaPagoController::class, 'mostrarConstancia'])
    ->middleware(['auth', 'throttle:30,1,constancia'])
    ->name('tienda.pedidos.constancia');
