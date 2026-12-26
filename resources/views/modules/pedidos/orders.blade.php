@extends('layouts.market')
@section('title', 'Mis pedidos · UNDC Market · Posgrado')
@section('marketPage', 'orders')
@section('bodyClass', 'commerce-view market-cart-view market-orders-view ux-orders-page')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/undc-pedidos.css') }}?v={{ filemtime(public_path('css/undc-pedidos.css')) }}">
<link rel="stylesheet" href="{{ asset('css/undc-confirmando-pago.css') }}?v={{ filemtime(public_path('css/undc-confirmando-pago.css')) }}">
@endpush
@section('content')

<div class="payment-preview orders-workspace">
<nav class="payment-breadcrumb" aria-label="Ruta de compra"><a href="/tienda/catalogo">Catálogo</a><span aria-hidden="true">/</span><a href="/tienda/carrito">Carrito</a><span aria-hidden="true">/</span><span aria-current="page">Mis pedidos</span></nav>
<section id="ordersListPanel" aria-labelledby="ordersTitle">
<header class="payment-preview-heading orders-heading"><div><h1 id="ordersTitle" tabindex="-1">Mis pedidos</h1><p>Consulta el estado, el importe y la constancia de cada pedido.</p></div><div class="orders-heading-actions"><span id="ordersUpdated" role="status">Consultando pedidos…</span><button type="button" class="orders-refresh" id="refreshOrders">↻ Actualizar estados</button></div></header>
<p id="ordersMessage" role="status" aria-live="polite"></p>
<div id="pendingNotice" class="orders-pending-notice" role="note" hidden></div>
<section class="orders-panel" aria-labelledby="ordersTableTitle"><h2 id="ordersTableTitle" class="sr-only">Lista de pedidos</h2>
<div class="orders-toolbar"><div class="orders-tabs" role="group" aria-label="Filtrar por estado">
<button type="button" data-order-filter="all" aria-pressed="true">Todos <span data-order-count="all">0</span></button><button type="button" data-order-filter="pending" aria-pressed="false">Pendientes <span data-order-count="pending">0</span></button><button type="button" data-order-filter="paid" aria-pressed="false">Pagados <span data-order-count="paid">0</span></button><button type="button" data-order-filter="expired" aria-pressed="false">Vencidos <span data-order-count="expired">0</span></button></div>
<label class="orders-search"><span class="sr-only">Buscar por código de pedido</span><input id="ordersSearch" type="search" placeholder="Buscar por código" autocomplete="off"></label></div>
<div class="orders-table-wrap"><table class="orders-table"><thead><tr><th scope="col">Pedido</th><th scope="col">Conceptos</th><th scope="col" class="is-number">Importe</th><th scope="col">Estado</th><th scope="col" class="is-actions">Acciones</th></tr></thead><tbody id="ordersList"></tbody></table></div>
<div class="orders-empty" id="ordersEmpty" hidden>No hay pedidos que coincidan con tu búsqueda.</div><footer class="orders-list-footer"><span id="ordersCount">Mostrando 0 pedidos</span><span>Los pedidos pagados conservan su constancia en esta lista.</span></footer></section>
<button class="payment-text-button" id="moreOrders" type="button" hidden>Ver más pedidos</button>
</section>
<section id="orderDetailPanel" aria-labelledby="orderDialogTitle" hidden>
<header class="payment-preview-heading"><div class="order-ready-heading"><span class="order-ready-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></span><div><h1 id="orderDialogTitle" tabindex="-1">Tu pedido está listo</h1><p>Consulta el detalle y los siguientes pasos.</p></div></div><div class="order-progress-actions">@include('partials.pasos-compra', ['actual' => 4])</div></header>
<p id="orderDetailMessage" role="status" aria-live="polite"></p><div id="orderDetail"></div>
</section>
<p class="payment-review-footer orders-footer">Generar un pedido no realiza un cobro ni inicia un trámite académico.</p>
</div>
{{-- Pantalla fija mientras se confirma el pago (js/undc-confirmando-pago.js). --}}
<div class="confirmando-pago" id="confirmandoPago" role="dialog" aria-modal="true" aria-labelledby="confirmandoPagoTitulo" aria-describedby="confirmandoPagoAviso" tabindex="-1" hidden>
<div class="confirmando-pago-contenido">
<div class="confirmando-pago-pinguino" aria-hidden="true"><span class="confirmando-pago-anillo"></span><div class="confirmando-pago-caras">
<img class="es-normal" src="{{ asset('assets/login/pinguino-normal.webp') }}" width="525" height="595" alt="">
<img class="es-parpadeo" src="{{ asset('assets/login/pinguino-ojos-cerrados.webp') }}" width="525" height="595" alt="">
<img class="es-celebrando" src="{{ asset('assets/login/pinguino-celebrando.webp') }}" width="525" height="595" alt="">
</div></div>
<h2 id="confirmandoPagoTitulo">Estamos confirmando tu pago</h2>
<p class="confirmando-pago-paso" id="confirmandoPagoPaso" role="status" aria-live="polite"></p>
<p class="confirmando-pago-aviso" id="confirmandoPagoAviso">Puede tardar unos segundos. No cierres esta página ni vuelvas a pagar.</p>
<p class="confirmando-pago-demora" id="confirmandoPagoDemora" role="status" hidden>Está tardando más de lo normal. Antes de volver a pagar, revisa si tu pedido ya figura como pagado.<br><a href="/tienda/mis-pedidos">Revisar mis pedidos</a></p>
</div>
</div>
<script src="{{ asset('js/undc-confirmando-pago.js') }}?v={{ filemtime(public_path('js/undc-confirmando-pago.js')) }}" defer></script>
<script src="{{ asset('js/undc-orders.js') }}?v={{ filemtime(public_path('js/undc-orders.js')) }}" defer></script>
<script src="{{ asset('js/undc-culqi.js') }}?v={{ filemtime(public_path('js/undc-culqi.js')) }}" defer></script>
@endsection
