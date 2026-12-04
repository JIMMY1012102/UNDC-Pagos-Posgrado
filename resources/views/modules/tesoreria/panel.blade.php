@extends('layouts.market')
@section('title', 'Tesorería · consulta · UNDC Market · Posgrado')
@section('marketPage', 'orders')
@section('bodyClass', 'commerce-view market-orders-view ux-orders-page')
@section('content')
<style>
.treasury{max-width:1100px;margin:24px auto;padding:24px;background:#fff;color:var(--ux-ink);border:1px solid var(--ux-line);border-radius:14px}
.treasury table{width:100%;border-collapse:collapse;margin:8px 0 24px}
.treasury th,.treasury td{padding:8px;border-bottom:1px solid var(--ux-line);text-align:left;overflow-wrap:anywhere}
.treasury caption{text-align:left;font-weight:700;font-size:18px;padding:8px 0}
.metrics-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:16px 0}
.metric-card{padding:14px;border:1px solid var(--ux-line);border-radius:10px;background:var(--ux-soft)}
.metric-card strong{display:block;font-size:26px}
.metric-card span{font-size:13px}
.metrics-charts{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px;margin-bottom:24px}
.bar-list{list-style:none;margin:0;padding:0}
.bar-list li{display:grid;grid-template-columns:minmax(0,1fr) 40px;gap:4px 8px;margin:6px 0;font-size:13px}
.bar-track{grid-column:1 / -1;height:10px;border-radius:5px;background:var(--ux-soft)}
.bar-fill{height:100%;border-radius:5px;background:var(--ux-green)}
.day-chart{width:100%;height:auto}
.day-chart rect{fill:var(--ux-green)}
.day-chart text{font-size:9px;fill:var(--ux-ink)}
</style>
<section class="treasury" aria-labelledby="treasuryTitle">
<h1 id="treasuryTitle">Consulta de Tesorería</h1>
<p>Vista de solo lectura. Muestra los últimos 50 registros de cada grupo.</p>

@php
    $statusLabels = ['pending' => 'Pendientes', 'paid' => 'Pagados', 'expired' => 'Vencidos', 'cancelled' => 'Anulados'];
    $maxConcept = max(1, ...array_column($metrics['top_concepts'], 'total'), ...[0]);
    $maxStatus = max(1, ...array_values($metrics['by_status']), ...[0]);
    $maxDay = max(1, ...array_values($metrics['by_day']));
    $barWidth = 100 / count($metrics['by_day']);
@endphp
<h2>Métricas</h2>
<div class="metrics-cards">
<div class="metric-card"><strong>{{ $metrics['orders'] }}</strong><span>Pedidos totales</span></div>
@foreach ($statusLabels as $key => $label)
<div class="metric-card"><strong>{{ $metrics['by_status'][$key] ?? 0 }}</strong><span>{{ $label }}</span></div>
@endforeach
<div class="metric-card"><strong>S/ {{ $metrics['paid_amount'] }}</strong><span>Importe pagado</span></div>
</div>

<div class="metrics-charts">
<figure>
<figcaption><strong>Conceptos más pedidos</strong> (unidades)</figcaption>
<ul class="bar-list" data-metric="top-concepts">
@forelse ($metrics['top_concepts'] as $concept)
<li><span>{{ $concept['code'] }} · {{ $concept['name'] }}</span><span>{{ $concept['total'] }}</span><span class="bar-track" aria-hidden="true"><span class="bar-fill" style="display:block;width:{{ round($concept['total'] * 100 / $maxConcept) }}%"></span></span></li>
@empty
<li>Sin pedidos.</li>
@endforelse
</ul>
</figure>
<figure>
<figcaption><strong>Pedidos por estado</strong></figcaption>
<ul class="bar-list" data-metric="by-status">
@forelse ($metrics['by_status'] as $status => $total)
<li><span>{{ $statusLabels[$status] ?? $status }}</span><span>{{ $total }}</span><span class="bar-track" aria-hidden="true"><span class="bar-fill" style="display:block;width:{{ round($total * 100 / $maxStatus) }}%"></span></span></li>
@empty
<li>Sin pedidos.</li>
@endforelse
</ul>
</figure>
<figure>
<figcaption><strong>Pedidos por día</strong> (últimos {{ count($metrics['by_day']) }} días)</figcaption>
<svg class="day-chart" viewBox="0 0 100 60" role="img" aria-label="Pedidos por día: @foreach ($metrics['by_day'] as $day => $total){{ $day }} {{ $total }}; @endforeach">
@foreach ($metrics['by_day'] as $day => $total)
@php $h = $total * 44 / $maxDay; $x = $loop->index * $barWidth; @endphp
<rect x="{{ $x + 0.6 }}" y="{{ 48 - $h }}" width="{{ $barWidth - 1.2 }}" height="{{ $h }}"><title>{{ $day }}: {{ $total }}</title></rect>
@if ($total > 0)<text x="{{ $x + $barWidth / 2 }}" y="{{ 46 - $h }}" text-anchor="middle">{{ $total }}</text>@endif
@if ($loop->first || $loop->last)<text x="{{ $x + $barWidth / 2 }}" y="57" text-anchor="middle">{{ substr($day, 5) }}</text>@endif
@endforeach
</svg>
</figure>
</div>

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
