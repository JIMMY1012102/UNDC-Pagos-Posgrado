@extends('layouts.market')
@section('title', 'Constancia de pago · UNDC MARKET')
@section('marketPage', 'orders')
@section('bodyClass', 'commerce-view market-cart-view market-orders-view')
@section('content')
<style>
.receipt{max-width:820px;margin:24px auto;padding:28px;background:#fff;color:#062e22;border:1px solid #d3e5dc;border-radius:14px}
.receipt-head{display:flex;align-items:center;gap:14px;border-bottom:2px solid #0a7a4f;padding-bottom:14px}
.receipt-head img{width:64px;height:64px}
.receipt h1{margin:18px 0 4px;font-size:26px}
.receipt-seal{display:inline-block;margin:10px 0;padding:6px 12px;border:2px solid #0a7a4f;border-radius:8px;color:#0a7a4f;font-weight:700}
.receipt dl{display:grid;grid-template-columns:minmax(0,200px) 1fr;gap:8px 16px;margin:16px 0}
.receipt dt{font-weight:700}.receipt dd{margin:0;overflow-wrap:anywhere}
.receipt table{width:100%;border-collapse:collapse;margin:16px 0}
.receipt th,.receipt td{padding:8px;border-bottom:1px solid #d3e5dc;text-align:left}
.receipt td.num,.receipt th.num{text-align:right}
.receipt-legend{font-size:13px;color:#3c524b}
.receipt-actions{display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-top:18px}
.receipt-actions button{min-height:44px;padding:0 18px;border:0;border-radius:10px;background:#0a4a31;color:#fff;font-weight:600;cursor:pointer}
@media print{header,nav,footer,.no-print{display:none !important}.receipt{border:0;margin:0}}
</style>
<section class="receipt" aria-labelledby="receiptTitle">
<div class="receipt-head"><img src="{{ asset('logo-undc-128.png') }}" alt="" width="64" height="64"><strong>Universidad Nacional de Cañete — Escuela de Posgrado</strong></div>
<h1 id="receiptTitle">Constancia de pago</h1>
<p><strong>CP-{{ $order->codigo }}</strong></p>
<p class="receipt-seal">Pago verificado y registrado · Tesorería UNDC</p>
<dl>
<dt>Comprador</dt><dd>{{ $order->comprador_nombres }} {{ $order->comprador_apellidos }}</dd>
<dt>Documento</dt><dd>{{ $order->comprador_tipo_documento }} {{ $order->comprador_numero_documento }}</dd>
<dt>Código de pedido</dt><dd>{{ $order->codigo }}</dd>
<dt>Fecha y hora de pago</dt><dd>{{ \Illuminate\Support\Carbon::parse($order->pagado_en, config('app.timezone'))->setTimezone('America/Lima')->format('d/m/Y H:i') }}</dd>
<dt>Referencia de la operación</dt><dd>{{ $transaction->referencia_transaccion_proveedor }}</dd>
<dt>Importe total</dt><dd>S/ {{ number_format((float) $order->monto_total, 2, '.', '') }}</dd>
</dl>
<table>
<thead><tr><th>Código</th><th>Concepto</th><th class="num">Cantidad</th><th class="num">Importe unitario</th><th class="num">Importe total</th></tr></thead>
<tbody>
@foreach($lines as $line)
<tr><td>{{ $line->codigo_concepto }}</td><td>{{ $line->concepto_nombre }}</td><td class="num">{{ $line->cantidad }}</td><td class="num">S/ {{ number_format((float) $line->monto_unitario, 2, '.', '') }}</td><td class="num">S/ {{ number_format((float) $line->monto_total, 2, '.', '') }}</td></tr>
@endforeach
</tbody>
</table>
<p class="receipt-legend">Constancia generada automáticamente al verificarse el pago con la pasarela autorizada. No reemplaza al comprobante de pago electrónico (boleta o factura) cuando corresponda.</p>
<div class="receipt-actions">
<button type="button" class="no-print" onclick="window.print()">Imprimir o guardar como PDF</button>
<a class="no-print" href="/tienda/mis-pedidos">← Volver a Mis pedidos</a>
</div>
</section>
@endsection
