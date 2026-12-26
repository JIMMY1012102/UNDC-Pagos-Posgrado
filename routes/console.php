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
    $faltantes = \App\Support\ComprobarTablasSispagos::listarTablasYColumnasFaltantes();

    if ($faltantes !== []) {
        foreach ($faltantes as $faltante) {
            $this->error($faltante);
        }
        return 1;
    }

    $this->info('Las seis tablas esperadas de SISPAGOS están presentes.');
    $this->warn('No verifica reglas de negocio, datos, ni la versión en producción.');
    return 0;
})->purpose('Comprobar compatibilidad estructural con la base compartida SISPAGOS sin modificarla');

Artisan::command('market:expire', function (CrearYModificarPedidos $crearYModificarPedidos, AgregarYQuitarDelCarrito $agregarYQuitarDelCarrito) {
    $totalPedidosVencidos = $crearYModificarPedidos->vencerPedidosCaducados();
    $totalCarritosVencidos = $agregarYQuitarDelCarrito->vencerCarritosCaducados();
    $this->info("Pedidos vencidos: {$totalPedidosVencidos}; carritos vencidos: {$totalCarritosVencidos}");
})->purpose('Vencer pedidos y retirar carritos caducados sin eliminar historial');

\Illuminate\Support\Facades\Schedule::command('market:expire')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('pagos:conciliar-intentos', function (\App\Modules\Pagos\Services\ReconsultarPagosSinResolver $reconsultarPagosSinResolver) {
    $conteo = $reconsultarPagosSinResolver->reconsultarPagos();
    $this->info("Verificados: {$conteo['verified']}, inciertos: {$conteo['uncertain']}, consultas fallidas: {$conteo['failed_queries']}");
})->purpose('Consulta a la pasarela los intentos de pago sin cerrar');

\Illuminate\Support\Facades\Schedule::command('pagos:conciliar-intentos')->everyTenMinutes()->withoutOverlapping();
