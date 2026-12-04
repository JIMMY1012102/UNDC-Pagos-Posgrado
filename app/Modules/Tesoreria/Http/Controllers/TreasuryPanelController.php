<?php

namespace App\Modules\Tesoreria\Http\Controllers;

use App\Modules\Tesoreria\Queries\TreasuryMetricsQuery;
use App\Modules\Tesoreria\Queries\TreasuryOverviewQuery;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

class TreasuryPanelController extends Controller
{
    public function __invoke(TreasuryOverviewQuery $query, TreasuryMetricsQuery $metrics): Response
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
