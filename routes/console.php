<?php

use App\Modules\Pedidos\Services\AgregarYQuitarDelCarrito;
use App\Modules\Pedidos\Services\CrearYModificarPedidos;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Lectura únicamente: detectar incompatibilidades antes de activar la tienda.
Artisan::command('treasury:schema-check', function () {
    $missing = \App\Support\ComprobarTablasSispagos::listarTablasYColumnasFaltantes();

    if ($missing !== []) {
        foreach ($missing as $problem) {
            $this->error($problem);
        }
        return 1;
    }

    $this->info('Las seis tablas esperadas de SISPAGOS están presentes.');
    $this->warn('No verifica reglas de negocio, datos, ni la versión en producción.');
    return 0;
})->purpose('Comprobar compatibilidad estructural con la base compartida SISPAGOS sin modificarla');

Artisan::command('market:expire', function (CrearYModificarPedidos $orders, AgregarYQuitarDelCarrito $carts) {
    $orders = $orders->vencerPedidosCaducados();
    $carts = $carts->vencerCarritosCaducados();
    $this->info("Pedidos vencidos: {$orders}; carritos vencidos: {$carts}");
})->purpose('Vencer pedidos y retirar carritos caducados sin eliminar historial');

\Illuminate\Support\Facades\Schedule::command('market:expire')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('pagos:conciliar-intentos', function (\App\Modules\Pagos\Services\ReconsultarPagosSinResolver $reconciler) {
    $counts = $reconciler->reconsultarPagos();
    $this->info("Verificados: {$counts['verified']}, inciertos: {$counts['uncertain']}, consultas fallidas: {$counts['failed_queries']}");
})->purpose('Consulta a la pasarela los intentos de pago sin cerrar');

\Illuminate\Support\Facades\Schedule::command('pagos:conciliar-intentos')->everyTenMinutes()->withoutOverlapping();
