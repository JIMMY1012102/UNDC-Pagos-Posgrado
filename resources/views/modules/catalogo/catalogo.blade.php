@extends('layouts.market')
@section('title', 'Catálogo de trámites · UNDC Market · Posgrado')
@section('marketPage', 'catalog')
@section('bodyClass', 'ux-catalog-page')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/undc-catalogo.css') }}?v={{ filemtime(public_path('css/undc-catalogo.css')) }}">
@endpush
@section('content')
<div class="ux-catalog-band" data-catalog-motion>
<div class="ux-catalog-head">
<div>
<h1>Catálogo de trámites</h1>
<p>Importes según el catálogo institucional de la Escuela de Posgrado.</p>
</div>
<form class="header-search ux-search" id="headerSearch" role="search" method="get" action="/tienda/catalogo">
<svg class="search-icon" aria-hidden="true" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
<input id="search" name="q" type="search" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="searchSuggestions" placeholder="Buscar por nombre o código" aria-label="Buscar por nombre o código">
<button type="submit">Buscar</button>
<div id="searchSuggestions" class="search-suggestions" role="listbox" aria-label="Trámites sugeridos" hidden></div>
</form>
</div>
<div class="store-layout">
@include('modules.catalogo.partials.catalog')
<aside class="store-cart" id="storeCartDrawer" aria-labelledby="storeCartTitle" aria-hidden="false">
<div class="store-cart-heading"><h2 id="storeCartTitle">Tu carrito</h2><div class="store-cart-heading-actions"><span id="storeCartCount" aria-live="polite">0</span><button id="storeCartHide" type="button" aria-label="Ocultar carrito" title="Ocultar carrito"><span aria-hidden="true">✕</span></button></div></div>
<div class="store-cart-total"><span id="storeCartSummaryText">0 conceptos</span><strong id="storeCartTotal" aria-live="polite">S/ 0.00</strong></div>
<button id="storeCartToggle" class="store-cart-toggle" type="button" aria-expanded="false" aria-controls="storeCartDetail">Ver detalle ▾</button>
<div id="storeCartDetail" class="store-cart-detail" hidden>
<p id="storeCartEmpty">Aún no agregaste trámites. Elige uno de la lista para ver el total aquí.</p>
<div id="storeCartLines"></div>
</div>
<button id="storeCartContinue" type="button" disabled><span class="store-cart-continue-long">Revisar carrito</span><span class="store-cart-continue-short">Ver carrito</span></button>
</aside>
</div>
<button id="storeCartTab" class="store-cart-tab" type="button" aria-controls="storeCartDrawer" aria-expanded="false" aria-label="Mostrar carrito">
<span class="store-cart-tab-arrow" aria-hidden="true">‹</span><span>Carrito</span><span id="storeCartTabCount" class="store-cart-tab-count" aria-live="polite">0</span>
</button>
<div id="storeCartFlyer" class="store-cart-flyer" aria-hidden="true"><img alt=""><span>+1</span></div>
</div>
@endsection
