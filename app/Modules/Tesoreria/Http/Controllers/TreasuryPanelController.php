<?php

namespace App\Modules\Tesoreria\Http\Controllers;

use App\Modules\Tesoreria\Queries\TreasuryOverviewQuery;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

class TreasuryPanelController extends Controller
{
    public function __invoke(TreasuryOverviewQuery $query): Response
    {
        return response()
            ->view('modules.tesoreria.panel', [
                'pending' => $query->orders('pending'),
                'paid' => $query->orders('paid'),
                'payments' => $query->creditedPayments(),
            ])
            ->header('Cache-Control', 'no-store, private');
    }
}
