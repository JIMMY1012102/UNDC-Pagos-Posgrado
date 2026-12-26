<?php

namespace App\Modules\Tesoreria\Http\Controllers;

use App\Modules\Tesoreria\Queries\CalcularTotalesTesoreria;
use App\Modules\Tesoreria\Queries\ListarPedidosYPagosTesoreria;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

/** Muestra el panel de Tesorería. */
class PanelTesoreriaController extends Controller
{
    public function __invoke(ListarPedidosYPagosTesoreria $listarPedidosYPagosTesoreria, CalcularTotalesTesoreria $calcularTotalesTesoreria): Response
    {
        return response()
            ->view('modules.tesoreria.panel', [
                'pending' => $listarPedidosYPagosTesoreria->listarPedidosPorEstado('pending'),
                'paid' => $listarPedidosYPagosTesoreria->listarPedidosPorEstado('paid'),
                'payments' => $listarPedidosYPagosTesoreria->listarPagosAcreditados(),
                'metrics' => $calcularTotalesTesoreria->calcularTotalesDePedidos(),
            ])
            ->header('Cache-Control', 'no-store, private');
    }
}
