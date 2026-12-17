@extends('layouts.market')
@section('title', 'Mis pedidos · UNDC Market · Posgrado')
@section('marketPage', 'orders')
@section('bodyClass', 'commerce-view market-cart-view market-orders-view ux-orders-page')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/undc-pedidos.css') }}?v={{ filemtime(public_path('css/undc-pedidos.css')) }}">
@endpush
@section('content')

<div class="payment-preview orders-workspace">
<nav class="payment-breadcrumb" aria-label="Ruta de compra"><a href="/tienda/catalogo">Catálogo</a><span aria-hidden="true">/</span><a href="/tienda/carrito">Carrito</a><span aria-hidden="true">/</span><span aria-current="page">Mis pedidos</span></nav>
<section id="ordersListPanel" aria-labelledby="ordersTitle">
<header class="payment-preview-heading orders-heading"><div><h1 id="ordersTitle" tabindex="-1">Tus pedidos, en un solo lugar</h1><p>Consulta tus trámites, importes y el estado de cada pedido.</p></div><button type="button" class="payment-text-button" id="refreshOrders">↻ Actualizar estado</button></header>
<p id="ordersMessage" role="status" aria-live="polite"></p>
<div id="ordersList" class="orders-list"></div><button class="payment-text-button" id="moreOrders" type="button" hidden>Ver más pedidos</button>
</section>
<section id="orderDetailPanel" aria-labelledby="orderDialogTitle" hidden>
<header class="payment-preview-heading"><div class="order-ready-heading"><span class="order-ready-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></span><div><h1 id="orderDialogTitle" tabindex="-1">Tu pedido está listo</h1><p>Consulta el detalle y los siguientes pasos.</p></div></div><div class="order-progress-actions"><ol class="payment-progress" aria-label="Etapas de la compra"><li><span aria-hidden="true">✓</span>Carrito</li><li><span aria-hidden="true">✓</span>Revisión</li><li aria-current="step"><span>3</span>Pago</li></ol></div></header>
<p id="orderDetailMessage" role="status" aria-live="polite"></p><div id="orderDetail"></div>
</section>
<p class="payment-review-footer orders-footer">Generar un pedido no realiza un cobro ni inicia un trámite académico.</p>
</div>
<script src="{{ asset('js/undc-orders.js') }}?v={{ filemtime(public_path('js/undc-orders.js')) }}" defer></script>
<script src="{{ asset('js/undc-culqi.js') }}?v={{ filemtime(public_path('js/undc-culqi.js')) }}" defer></script>
@endsection
