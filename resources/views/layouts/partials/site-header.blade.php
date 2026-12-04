@php
    $uxCurrent = request()->routeIs('inicio') ? 'inicio' : (request()->is('tienda/catalogo') ? 'catalogo' : (request()->is('tienda/mis-pedidos*') ? 'pedidos' : ''));
    $uxLinks = [['inicio', '/', 'Inicio'], ['catalogo', '/tienda/catalogo', 'Explorar trámites']];
    if (auth()->check()) { $uxLinks[] = ['pedidos', '/tienda/mis-pedidos', 'Mis pedidos']; }
    $uxUserIcon = '<svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>';
@endphp
<header class="ux-header site-header" data-ux-header>
<div class="ux-header-inner">
<a href="/" class="ux-brand" aria-label="UNDC Market Posgrado — Inicio"><img src="{{ asset('assets/marca/escudo-undc-104.webp') }}" srcset="{{ asset('assets/marca/escudo-undc-104.webp') }} 1x, {{ asset('assets/marca/escudo-undc-208.webp') }} 2x" alt="Escudo de la Universidad Nacional de Cañete" width="52" height="52"><span class="ux-brand-divider" aria-hidden="true"></span><span class="ux-brand-name" data-no-translate><strong>UNDC Market</strong><small>Posgrado</small></span></a>
<nav class="ux-nav" aria-label="Navegación principal">
@foreach ($uxLinks as [$key, $href, $label])
<a href="{{ $href }}" @if($uxCurrent === $key) aria-current="page" @endif>{{ $label }}</a>
@endforeach
</nav>
<div class="ux-actions">
<button id="accessibilityHeaderButton" class="ux-a11y" type="button" data-accessibility-toggle aria-expanded="false" aria-controls="accessibilityPanel" aria-label="Abrir accesibilidad" title="Accesibilidad"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="4" r="2"/><path d="M4 8h16m-8 0v6m0 0-5 7m5-7 5 7"/></svg></button>
<div class="ux-lang" role="group" aria-label="Idioma" data-no-translate><button type="button" data-lang-option="es" aria-pressed="true" lang="es">ES</button><button type="button" data-lang-option="en" aria-pressed="false" lang="en">EN</button></div>
@auth
<details class="account-menu"><summary>{!! $uxUserIcon !!}<span class="account-name" data-no-translate title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</span></summary><form class="account-dropdown" method="POST" action="{{ route('auth.logout') }}" data-logout-form>@csrf<a href="/tienda/mis-pedidos">Mis pedidos</a><a href="/tienda/perfil">Mi perfil</a><button type="submit"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M9 4H4v16h5m6-12 4 4-4 4m-6-4h14"/></svg><span>Cerrar sesión</span></button></form></details>
@else
<a class="ux-login" data-login-trigger href="/tienda/login">{!! $uxUserIcon !!}<span>Inicia sesión</span></a>
@endauth
<button id="cartButton" class="ux-cart export-cart" type="button" aria-label="Mi carrito"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M3 4h2l2.5 11h11l2-8H6"/></svg><span class="ux-cart-label">Mi carrito</span><span id="cartBadge" class="ux-cart-count">0</span></button>
<button id="headerMenuButton" class="ux-menu-toggle" type="button" aria-controls="mobileDrawer" aria-expanded="false" aria-label="Abrir menú"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
</div>
</div>
</header>
<dialog id="mobileDrawer" class="ux-drawer" aria-labelledby="mobileDrawerTitle">
<div class="ux-drawer-head"><strong id="mobileDrawerTitle">Menú</strong><button type="button" id="mobileDrawerClose" class="ux-drawer-close" aria-label="Cerrar menú">×</button></div>
<nav aria-label="Navegación móvil">
@foreach ($uxLinks as [$key, $href, $label])
<a href="{{ $href }}" @if($uxCurrent === $key) aria-current="page" @endif>{{ $label }}</a>
@endforeach
</nav>
<div class="ux-lang" role="group" aria-label="Idioma" data-no-translate><button type="button" data-lang-option="es" aria-pressed="true" lang="es">ES</button><button type="button" data-lang-option="en" aria-pressed="false" lang="en">EN</button></div>
@auth
<details class="account-menu account-menu-drawer"><summary class="drawer-row">{!! $uxUserIcon !!}<span class="account-name" data-no-translate>{{ auth()->user()->name }}</span></summary><form class="account-dropdown" method="POST" action="{{ route('auth.logout') }}" data-logout-form>@csrf<a href="/tienda/mis-pedidos">Mis pedidos</a><a href="/tienda/perfil">Mi perfil</a><button type="submit"><span>Cerrar sesión</span></button></form></details>
@else
<a class="drawer-row" data-login-trigger href="/tienda/login">{!! $uxUserIcon !!}<span>Inicia sesión</span></a>
@endauth
<button type="button" class="drawer-row" data-accessibility-toggle aria-expanded="false" aria-controls="accessibilityPanel"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="4" r="2"/><path d="M4 8h16m-8 0v6m0 0-5 7m5-7 5 7"/></svg><span>Accesibilidad</span></button>
</dialog>
