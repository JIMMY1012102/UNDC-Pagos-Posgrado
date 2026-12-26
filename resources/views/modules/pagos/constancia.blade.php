@extends('layouts.market')
@section('title', 'Constancia de pago · UNDC Market · Posgrado')
@section('marketPage', 'orders')
@section('bodyClass', 'commerce-view market-orders-view ux-orders-page')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/undc-pedidos.css') }}?v={{ filemtime(public_path('css/undc-pedidos.css')) }}">
@endpush
@section('content')
<section class="receipt" aria-labelledby="receiptTitle">
<div class="receipt-head"><img src="{{ asset('assets/marca/escudo-undc-104.webp') }}" alt="" width="64" height="64"><strong>Universidad Nacional de Cañete — Escuela de Posgrado</strong></div>
<h1 id="receiptTitle">Constancia de pago</h1>
<p><strong>CP-{{ $pedido->codigo }}</strong></p>
<p class="receipt-seal">Pago verificado y registrado · Tesorería UNDC</p>
<dl>
<dt>Comprador</dt><dd>{{ $pedido->comprador_nombres }} {{ $pedido->comprador_apellidos }}</dd>
<dt>Documento</dt><dd>{{ $pedido->comprador_tipo_documento }} {{ $pedido->comprador_numero_documento }}</dd>
<dt>Código de pedido</dt><dd>{{ $pedido->codigo }}</dd>
<dt>Fecha y hora de pago</dt><dd>{{ \Illuminate\Support\Carbon::parse($pedido->pagado_en, config('app.timezone'))->setTimezone('America/Lima')->format('d/m/Y H:i') }}</dd>
<dt>Referencia de la operación</dt><dd>{{ $transaccion->referencia_transaccion_proveedor }}</dd>
<dt>Importe total</dt><dd>S/ {{ number_format((float) $pedido->monto_total, 2, '.', '') }}</dd>
</dl>
<table>
<thead><tr><th>Código</th><th>Concepto</th><th class="num">Cantidad</th><th class="num">Importe unitario</th><th class="num">Importe total</th></tr></thead>
<tbody>
@foreach($filasPedido as $filaPedido)
<tr><td>{{ $filaPedido->codigo_concepto }}</td><td>{{ $filaPedido->concepto_nombre }}</td><td class="num">{{ $filaPedido->cantidad }}</td><td class="num">S/ {{ number_format((float) $filaPedido->monto_unitario, 2, '.', '') }}</td><td class="num">S/ {{ number_format((float) $filaPedido->monto_total, 2, '.', '') }}</td></tr>
@endforeach
</tbody>
</table>
<p class="receipt-legend">Constancia generada automáticamente al verificarse el pago con la pasarela autorizada. No reemplaza al comprobante de pago electrónico (boleta o factura) cuando corresponda.</p>
<div class="receipt-actions">
<button type="button" class="ux-btn no-print" data-print>Imprimir o guardar como PDF</button>
<a class="ux-btn ux-btn-outline no-print" href="/tienda/mis-pedidos">Volver a Mis pedidos</a>
</div>
</section>
@endsection
