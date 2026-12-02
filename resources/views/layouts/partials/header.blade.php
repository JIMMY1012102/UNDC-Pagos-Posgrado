<header class="site-header">
<div class="top"><div class="top-inner">
<a href="/tienda" class="brand" aria-label="UNDC MARKET — Inicio"><img class="crest" src="{{ asset('logo-undc-128.png') }}" srcset="{{ asset('logo-undc-128.png') }} 1x, {{ asset('logo-undc-256.png') }} 2x" alt="Escudo de la Universidad Nacional de Cañete" width="64" height="64"><span class="brand-copy"><span class="brand-title"><b>UNDC</b> <em>MARKET</em></span></span><span class="payment-header-context">Posgrado</span></a>
@if(request()->routeIs('inicio') || request()->routeIs([']modules.catalogo.catalogo[']))
<nav class="market-reference-nav" aria-label="Navegación principal">
<a href="/tienda/catalogo">Explorar trámites</a>
<a href="#como-funciona">Cómo funciona</a>
<a href="/tienda/mis-pedidos">Mis pedidos</a>
<a href="#refStepsTitle">Ayuda</a>
</nav>
@endif
<div class="utility-controls" aria-label="Configuraciones">
<div class="language-picker" data-language-picker data-no-translate><button class="utility-control language-button" type="button" aria-haspopup="true" aria-expanded="false"><span class="language-flag peru-flag" aria-hidden="true"><i></i></span><span class="language-label">ESPAÑOL</span><svg class="chevron" aria-hidden="true" viewBox="0 0 24 24"><path d="m8 10 4 4 4-4"/></svg></button><div class="language-menu" hidden><button type="button" data-language="es"><span class="peru-flag" aria-hidden="true"><i></i></span>Español</button><button type="button" data-language="en"><span class="usa-flag" aria-hidden="true"><i></i></span>English</button></div></div>
</div>
<div class="nav-actions"><a class="payment-orders-link" href="/tienda/mis-pedidos">Mis pedidos</a><button id="cartButton" class="cart-button" type="button" aria-label="Abrir carrito"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M3 4h2l2.5 11h11l2-8H6"/></svg><span id="cartBadge">0</span></button><span class="action-divider" aria-hidden="true"></span>@auth
<details class="account-menu"><summary class="login-button"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span class="account-name" data-no-translate title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</span><svg class="account-chevron" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg></summary><form class="account-dropdown" method="POST" action="{{ route('auth.logout') }}" data-logout-form>@csrf<a class="account-orders-link" href="/tienda/mis-pedidos">Mis pedidos</a><button type="submit"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 4H4v16h5m6-12 4 4-4 4m-6-4h14"/></svg><span>Cerrar sesión</span></button></form></details>
@else
<a class="login-button" data-login-trigger href="/tienda/login"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Inicia sesión</span></a>
@endauth</div>
<div class="mobile-primary-actions"><button id="mobileCartButton" class="mobile-cart" type="button" aria-label="Abrir carrito"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M3 4h2l2.5 11h11l2-8H6"/></svg><span id="mobileCartBadge">0</span></button>@auth
<details class="account-menu"><summary class="login-button"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span class="account-name" data-no-translate title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</span><svg class="account-chevron" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg></summary><form class="account-dropdown" method="POST" action="{{ route('auth.logout') }}" data-logout-form>@csrf<a class="account-orders-link" href="/tienda/mis-pedidos">Mis pedidos</a><button type="submit"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 4H4v16h5m6-12 4 4-4 4m-6-4h14"/></svg><span>Cerrar sesión</span></button></form></details>
@else
<a class="mobile-login" data-login-trigger href="/tienda/login" aria-label="Inicia sesión"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></a>
@endauth</div>
<button id="headerMenuButton" class="menu-toggle" type="button" aria-controls="mobileDrawer" aria-haspopup="dialog" aria-expanded="false"><span></span><span></span><span></span><span class="sr-only">Abrir menú</span></button>
</div></div>
@unless(request()->routeIs('tienda.carrito'))
<div class="subheader" id="headerNavPanel"><nav class="nav posgrado-nav" aria-label="Navegación principal">
<div class="nav-links posgrado-links">@include('modules.catalogo.partials.category-navigation')</div>
<button class="catalog-search-toggle" id="catalogSearchToggle" type="button" aria-label="Abrir buscador" aria-expanded="false" aria-controls="headerSearch"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></button>
<form class="header-search" id="headerSearch" role="search" method="get" action="/tienda/catalogo" hidden><svg class="search-icon" aria-hidden="true" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg><input id="search" name="q" type="search" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="searchSuggestions" placeholder="Buscar conceptos..." aria-label="Buscar conceptos"><button type="submit" aria-label="Buscar"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></button><div id="searchSuggestions" class="search-suggestions" role="listbox" aria-label="Productos sugeridos" hidden></div></form>
<div class="mobile-settings" aria-label="Configuraciones secundarias"><div class="language-picker" data-language-picker data-no-translate><button class="language-button" type="button" aria-haspopup="true" aria-expanded="false"><span class="language-flag peru-flag" aria-hidden="true"><i></i></span><span class="language-label">ESPAÑOL</span></button><div class="language-menu" hidden><button type="button" data-language="es"><span class="peru-flag" aria-hidden="true"><i></i></span>Español</button><button type="button" data-language="en"><span class="usa-flag" aria-hidden="true"><i></i></span>English</button></div></div></div>
</nav></div>
@endunless
</header>

<dialog id="mobileDrawer" class="mobile-drawer" aria-labelledby="mobileDrawerTitle">
<div class="drawer-heading"><a href="/tienda" class="drawer-brand"><img src="{{ asset('logo-undc-128.png') }}" srcset="{{ asset('logo-undc-128.png') }} 1x, {{ asset('logo-undc-256.png') }} 2x" alt="Escudo UNDC" width="44" height="44"><strong id="mobileDrawerTitle">UNDC <em>MARKET</em></strong></a><button type="button" id="mobileDrawerClose" aria-label="Cerrar menú">×</button></div>
<nav class="drawer-links" aria-label="Navegación móvil">
@if(request()->routeIs('tienda.carrito'))
<a href="/tienda"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M19 12H5m6-6-6 6 6 6"/></svg><span>Seguir explorando</span><span class="drawer-arrow" aria-hidden="true">›</span></a>
@else
@include('modules.catalogo.partials.category-navigation')
@endif
</nav>
<div class="drawer-settings">
<div class="language-picker" data-language-picker data-no-translate><button type="button" class="language-button drawer-row" aria-haspopup="true" aria-expanded="false"><span class="language-flag peru-flag" aria-hidden="true"><i></i></span><span>Idioma</span><span class="language-label sr-only">ESPAÑOL</span><span class="drawer-arrow" aria-hidden="true">⌄</span></button><div class="language-menu" hidden><button type="button" data-language="es"><span class="peru-flag" aria-hidden="true"><i></i></span>Español</button><button type="button" data-language="en"><span class="usa-flag" aria-hidden="true"><i></i></span>English</button></div></div>
<button type="button" class="drawer-row" data-accessibility-toggle aria-expanded="false" aria-controls="accessibilityPanel"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="4" r="2"/><path d="M4 8h16m-8 0v6m0 0-5 7m5-7 5 7"/></svg><span>Accesibilidad</span><span class="drawer-arrow" aria-hidden="true">›</span></button>
@auth
<details class="account-menu account-menu-drawer"><summary class="drawer-row"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span class="account-name" data-no-translate title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</span><svg class="account-chevron" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg></summary><form class="account-dropdown" method="POST" action="{{ route('auth.logout') }}" data-logout-form>@csrf<a class="account-orders-link" href="/tienda/mis-pedidos">Mis pedidos</a><button type="submit"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 4H4v16h5m6-12 4 4-4 4m-6-4h14"/></svg><span>Cerrar sesión</span></button></form></details>
@else
<a class="drawer-row" data-login-trigger href="/tienda/login"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Iniciar sesión</span><span class="drawer-arrow" aria-hidden="true">›</span></a>
@endauth
<a class="drawer-row" href="/tienda/carrito"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M3 4h2l2.5 11h11l2-8H6"/></svg><strong>Carrito</strong><span class="drawer-cart-count" id="drawerCartBadge">0</span><span class="drawer-arrow" aria-hidden="true">›</span></a>
</div></dialog>

