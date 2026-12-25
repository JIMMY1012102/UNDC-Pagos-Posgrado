<?php

namespace App\Modules\Tesoreria\Http\Controllers;

use App\Modules\Tesoreria\Queries\CalcularTotalesTesoreria;
use App\Modules\Tesoreria\Queries\ListarPedidosYPagosTesoreria;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

/** Muestra el panel de Tesorería. */
class PanelTesoreriaController extends Controller
{
    public function __invoke(ListarPedidosYPagosTesoreria $query, CalcularTotalesTesoreria $metrics): Response
    {
        return response()
            ->view('modules.tesoreria.panel', [
                'pending' => $query->listarPedidosPorEstado('pending'),
                'paid' => $query->listarPedidosPorEstado('paid'),
                'payments' => $query->listarPagosAcreditados(),
                'metrics' => $metrics->calcularTotalesDePedidos(),
            ])
            ->header('Cache-Control', 'no-store, private');
    }
}
