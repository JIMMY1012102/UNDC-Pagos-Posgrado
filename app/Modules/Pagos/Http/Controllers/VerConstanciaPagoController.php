<?php

namespace App\Modules\Pagos\Http\Controllers;

use App\Support\RegistrarAuditoria;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * ──────────────────────────────────────────────────────────────────────
 * Entrega de la constancia de pago
 * Archivo: VerConstanciaPagoController.php
 * ──────────────────────────────────────────────────────────────────────
 * Muestra la constancia de un pedido pagado. Antes de entregarla comprueba que:
 * 1. El pedido exista y sea del comprador que lo pide.
 * 2. Esté pagado de verdad (estado «paid» y fecha de pago).
 * 3. Exista el pago aplicado y la transacción que lo respalda.
 * Si algo falla, responde «no encontrado» (404) sin dar más pistas.
 */
class VerConstanciaPagoController extends Controller
{
    public function mostrarConstancia(Request $request, string $codigoPedido, RegistrarAuditoria $registrarAuditoria): Response
    {
        // 1. Buscar el pedido, solo entre los del comprador con sesión iniciada.
        $pedido = DB::table('tienda_pedidos')
            ->where('codigo', $codigoPedido)
            ->where('usuario_id', $request->user()->id)
            ->first();

        if (! $pedido || $pedido->estado !== 'paid' || $pedido->pagado_en === null) {
            abort(404);
        }

        // 2. Buscar el pago aplicado y la transacción que lo respalda.
        $pagoAplicado = DB::table('tienda_pagos_aplicados_pedidos')->where('pedido_id', $pedido->id)->first();
        $transaccion = $pagoAplicado
            ? DB::table('tienda_transacciones_pago')->where('id', $pagoAplicado->transaccion_pago_id)->first()
            : null;

        if (! $pagoAplicado || ! $transaccion) {
            abort(404);
        }

        // 3. Anotar en la auditoría que se entregó la constancia (una sola vez).
        $registrarAuditoria->anotarEventoUnaVez(RegistrarAuditoria::RECEIPT_ISSUED, 'pedido', (int) $pedido->id, (int) $request->user()->id);

        // 4. Mostrar la constancia con el detalle del pedido. «no-store» evita que el navegador la guarde.
        $filasPedido = DB::table('tienda_detalles_pedido')->where('pedido_id', $pedido->id)->orderBy('id')->get();

        return response()
            ->view('modules.pagos.constancia', compact('pedido', 'pagoAplicado', 'transaccion', 'filasPedido'))
            ->header('Cache-Control', 'no-store, private');
    }
}
