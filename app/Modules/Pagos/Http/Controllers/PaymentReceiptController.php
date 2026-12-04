<?php

namespace App\Modules\Pagos\Http\Controllers;

use App\Modules\Tesoreria\Services\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class PaymentReceiptController extends Controller
{
    public function show(Request $request, string $code, AuditLog $audit): Response
    {
        $order = DB::table('tienda_pedidos')
            ->where('codigo', $code)
            ->where('usuario_id', $request->user()->id)
            ->first();

        if (! $order || $order->estado !== 'paid' || $order->pagado_en === null) {
            abort(404);
        }

        $applied = DB::table('tienda_pagos_aplicados_pedidos')->where('pedido_id', $order->id)->first();
        $transaction = $applied
            ? DB::table('tienda_transacciones_pago')->where('id', $applied->transaccion_pago_id)->first()
            : null;

        if (! $applied || ! $transaction) {
            abort(404);
        }

        $audit->recordOnce(AuditLog::RECEIPT_ISSUED, 'pedido', (int) $order->id, (int) $request->user()->id);

        $lines = DB::table('tienda_detalles_pedido')->where('pedido_id', $order->id)->orderBy('id')->get();

        return response()
            ->view('modules.pagos.constancia', compact('order', 'applied', 'transaction', 'lines'))
            ->header('Cache-Control', 'no-store, private');
    }
}
