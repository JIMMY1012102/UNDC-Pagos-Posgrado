@extends('layouts.market')
@section('title', 'Tesorería · consulta · UNDC MARKET')
@section('marketPage', 'orders')
@section('bodyClass', 'commerce-view market-orders-view')
@section('content')
<style>
.treasury{max-width:1100px;margin:24px auto;padding:24px;background:#fff;color:#062e22;border:1px solid #d3e5dc;border-radius:14px}
.treasury table{width:100%;border-collapse:collapse;margin:8px 0 24px}
.treasury th,.treasury td{padding:8px;border-bottom:1px solid #d3e5dc;text-align:left;overflow-wrap:anywhere}
.treasury caption{text-align:left;font-weight:700;font-size:18px;padding:8px 0}
</style>
<section class="treasury" aria-labelledby="treasuryTitle">
<h1 id="treasuryTitle">Consulta de Tesorería</h1>
<p>Vista de solo lectura. Muestra los últimos 50 registros de cada grupo.</p>

@foreach (['Pedidos pendientes de pago' => $pending, 'Pedidos pagados' => $paid] as $caption => $orders)
<table>
<caption>{{ $caption }} ({{ $orders->count() }})</caption>
<thead><tr><th scope="col">Código</th><th scope="col">Estado</th><th scope="col">Total</th><th scope="col">Vence</th><th scope="col">Pagado</th><th scope="col">Creado</th></tr></thead>
<tbody>
@forelse ($orders as $order)
<tr><td>{{ $order->codigo }}</td><td>{{ $order->estado }}</td><td>{{ $order->moneda }} {{ $order->monto_total }}</td><td>{{ $order->vence_en ?? '—' }}</td><td>{{ $order->pagado_en ?? '—' }}</td><td>{{ $order->created_at ?? '—' }}</td></tr>
@empty
<tr><td colspan="6">Sin registros.</td></tr>
@endforelse
</tbody>
</table>
@endforeach

<table>
<caption>Pagos acreditados ({{ $payments->count() }})</caption>
<thead><tr><th scope="col">Pedido</th><th scope="col">Proveedor</th><th scope="col">Referencia</th><th scope="col">Estado</th><th scope="col">Monto</th><th scope="col">Verificado</th><th scope="col">Aplicado</th></tr></thead>
<tbody>
@forelse ($payments as $payment)
<tr><td>{{ $payment->codigo }}</td><td>{{ $payment->proveedor }}</td><td>{{ $payment->referencia_transaccion_proveedor ?? '—' }}</td><td>{{ $payment->estado }}</td><td>{{ $payment->moneda }} {{ $payment->monto }}</td><td>{{ $payment->verificado_en ?? '—' }}</td><td>{{ $payment->aplicado_en }}</td></tr>
@empty
<tr><td colspan="7">Sin registros.</td></tr>
@endforelse
</tbody>
</table>
</section>
@endsection
