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
                'pending' => $query->orders('pending'),
                'paid' => $query->orders('paid'),
                'payments' => $query->creditedPayments(),
                'metrics' => $metrics->summary(),
            ])
            ->header('Cache-Control', 'no-store, private');
    }
}
