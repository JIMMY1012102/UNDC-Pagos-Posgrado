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
<button type="button" class="ux-btn no-print" data-print>Imprimir o guardar como PDF</button>
<a class="ux-btn ux-btn-outline no-print" href="/tienda/mis-pedidos">Volver a Mis pedidos</a>
</div>
</section>
@endsection
