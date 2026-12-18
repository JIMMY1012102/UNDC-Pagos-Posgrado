@extends('layouts.market')
@section('title', 'Mi carrito · UNDC Market · Posgrado')
@section('marketPage', 'cart')
@section('bodyClass', 'commerce-view market-cart-view market-cart-stage ux-orders-page')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/undc-pedidos.css') }}?v={{ filemtime(public_path('css/undc-pedidos.css')) }}">
@endpush
@section('content')
<div class="page-grid cart-view"><div>
<section class="screen visible cart-modern payment-preview" data-screen="cart" aria-labelledby="cartPageTitle">
<nav class="payment-breadcrumb" aria-label="Ruta de compra"><a href="/tienda/catalogo">Catálogo</a><span aria-hidden="true">/</span><span aria-current="page">Carrito</span></nav>
<p id="cartOrderNotice" class="cart-order-notice" role="status" aria-live="polite" hidden></p>
<div class="payment-preview-heading cart-modern-heading"><div><h1 id="cartPageTitle">Revisa tu carrito</h1><p>Confirma los trámites que seleccionaste antes de continuar.</p></div>
<ol class="payment-progress cart-progress" aria-label="Etapas de la compra"><li aria-current="step"><span>1</span>Carrito</li><li><span>2</span>Revisión</li><li><span>3</span>Pago</li></ol></div>
<div class="payment-preview-grid">
<section class="payment-selection-card cart-review-panel" aria-label="Trámites del carrito">
<div class="payment-selection-heading cart-list-heading" id="cartListHeading" hidden><div class="cart-products-title"><h2>Tus trámites</h2><span id="cartTotalCount">0 trámites</span></div><button type="button" id="cartClearAll" class="cart-clear-all">Vaciar carrito</button></div>
<div id="cartEmptyState" class="cart-empty-state" hidden>
<svg class="cart-empty-art" viewBox="0 0 24 24" width="56" height="56" aria-hidden="true"><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M3 4h2l2.5 11h11l2-8H6"/></svg>
<h2>Tu carrito está vacío</h2>
<p>Aún no agregaste trámites. Elige uno en el catálogo para verlo aquí.</p>
<a class="ux-btn cart-explore-button" href="/tienda/catalogo">Explorar trámites <span aria-hidden="true">›</span></a>
</div>
<div id="cartRows"></div>
<a class="payment-add-concept" href="/tienda/catalogo"><span aria-hidden="true">+</span> Agregar otro trámite</a>
</section>
@include('modules.pedidos.partials.sidebar')
</div>
</section>
@include('modules.pedidos.partials.checkout')
@include('modules.pedidos.partials.payment-preview')
</div></div>
<script>document.addEventListener('DOMContentLoaded',()=>{const notice=document.getElementById('cartOrderNotice');const text=sessionStorage.getItem('undc_cart_notice');if(notice&&text){notice.textContent=text;notice.hidden=false;sessionStorage.removeItem('undc_cart_notice');}});</script>
@endsection
