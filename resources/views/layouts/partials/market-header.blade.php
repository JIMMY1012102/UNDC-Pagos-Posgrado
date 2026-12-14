@php($marketCurrent = request()->routeIs('inicio') ? 'inicio' : (request()->is('tienda/catalogo*') ? 'catalogo' : ''))
<header class="portada-header" data-portada-header>
    <div class="portada-header-inner">
        <a class="portada-brand" href="{{ route('inicio') }}" aria-label="UNDC Market Posgrado, inicio">
            <img src="{{ asset('assets/portada/escudo-undc-104.webp') }}" width="52" height="52" alt="Escudo de la Universidad Nacional de Cañete">
            <span class="portada-brand-divider" aria-hidden="true"></span>
            <span class="portada-brand-name"><strong>UNDC Market</strong><span>Posgrado</span></span>
        </a>

        <nav class="portada-nav" aria-label="Navegación principal">
            <a href="{{ route('inicio') }}" @if($marketCurrent === 'inicio') aria-current="page" @endif><span aria-hidden="true">⌂</span>Inicio</a>
            <a href="{{ route('tienda.catalogo') }}" @if($marketCurrent === 'catalogo') aria-current="page" @endif><span aria-hidden="true">◉</span>Explorar trámites</a>
            @auth<a href="{{ route('tienda.pedidos') }}"><span aria-hidden="true">▥</span>Mis trámites</a>@endauth
        </nav>

        <div class="portada-actions">
            <form class="portada-header-search" role="search" action="{{ route('tienda.catalogo') }}" method="get"><label class="portada-visually-hidden" for="portadaHeaderSearch">Buscar trámites</label><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m21 21-4.3-4.3"></path></svg><input id="portadaHeaderSearch" type="search" name="q" value="{{ request('q') }}" placeholder="Buscar trámites…"></form>
            <button id="accessibilityHeaderButton" class="portada-a11y" type="button" data-accessibility-toggle aria-expanded="false" aria-controls="accessibilityPanel" aria-label="Abrir accesibilidad" title="Accesibilidad"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="4" r="2"/><path d="M4 8h16m-8 0v6m0 0-5 7m5-7 5 7"/></svg></button>
            <div class="portada-language" data-language-picker>
                <button class="language-button" type="button" aria-haspopup="listbox" aria-expanded="false" aria-label="Cambiar idioma">
                    <span class="language-flag peru-flag" aria-hidden="true"><i></i></span>
                    <span class="language-label">ES</span>
                    <span class="portada-language-code">ES</span>
                </button>
                <div class="language-menu" role="listbox" aria-label="Idioma" hidden>
                    <button type="button" role="option" data-language="es"><span class="language-flag peru-flag" aria-hidden="true"><i></i></span>Español</button>
                    <button type="button" role="option" data-language="en"><span class="language-flag usa-flag" aria-hidden="true"></span>English</button>
                    <button type="button" role="option" data-language="pt"><span class="language-flag brazil-flag" aria-hidden="true"></span>Português</button>
                </div>
            </div>
            @auth
            <details class="market-account-menu">
                <summary class="portada-login" title="{{ auth()->user()->name }}" aria-label="Menú de {{ auth()->user()->name }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                    <span data-no-translate>{{ \Illuminate\Support\Str::limit(auth()->user()->name, 18) }}</span>
                </summary>
                <div class="market-account-dropdown"><a href="{{ route('tienda.pedidos') }}">Mis pedidos</a><a href="/tienda/perfil">Mi perfil</a><form method="POST" action="{{ route('auth.logout') }}" data-logout-form>@csrf<button type="submit">Cerrar sesión</button></form></div>
            </details>
            @else
            <a class="portada-login" data-login-trigger href="{{ route('tienda.login') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                <span>Inicia sesión</span>
            </a>
            @endauth
            <a class="portada-cart" href="{{ route('tienda.carrito') }}" aria-label="Mi carrito, 0 trámites">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="20" r="1.5"></circle><circle cx="18" cy="20" r="1.5"></circle><path d="M2 3h3l2.7 12.4a2 2 0 0 0 2 1.6h8.6a2 2 0 0 0 2-1.6L22 7H6"></path></svg>
                <span class="portada-cart-label">Mi carrito</span>
                <span class="portada-cart-count" id="cartBadge" data-portada-cart-count aria-live="polite">0</span>
            </a>
            <button class="portada-menu-toggle" type="button" aria-expanded="false" aria-controls="portada-mobile-menu" aria-label="Abrir menú" data-portada-menu-toggle>
                <svg class="portada-menu-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                <svg class="portada-menu-close" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"></path></svg>
            </button>
        </div>
    </div>

    <div class="portada-mobile-menu" id="portada-mobile-menu" hidden>
        <form class="market-header-mobile-search" role="search" action="{{ route('tienda.catalogo') }}" method="get"><label class="portada-visually-hidden" for="portadaMobileSearch">Buscar trámites</label><input id="portadaMobileSearch" type="search" name="q" value="{{ request('q') }}" placeholder="Buscar trámites…"><button type="submit">Buscar</button></form>
        <nav aria-label="Navegación principal">
            <a href="{{ route('inicio') }}" @if($marketCurrent === 'inicio') aria-current="page" @endif>Inicio</a>
            <a href="{{ route('tienda.catalogo') }}" @if($marketCurrent === 'catalogo') aria-current="page" @endif>Explorar trámites</a>
            @auth<a href="{{ route('tienda.pedidos') }}">Mis pedidos</a>@endauth
        </nav>
        <div class="portada-mobile-actions">
            <button class="portada-a11y portada-a11y-row" type="button" data-accessibility-toggle aria-expanded="false" aria-controls="accessibilityPanel"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="4" r="2"/><path d="M4 8h16m-8 0v6m0 0-5 7m5-7 5 7"/></svg><span>Accesibilidad</span></button>
            <div class="portada-language" data-language-picker>
                <button class="language-button" type="button" aria-haspopup="listbox" aria-expanded="false" aria-label="Cambiar idioma">
                    <span class="language-flag peru-flag" aria-hidden="true"><i></i></span>
                    <span class="language-label">ES</span>
                    <span class="portada-language-code">ES</span>
                </button>
                <div class="language-menu" role="listbox" aria-label="Idioma" hidden>
                    <button type="button" role="option" data-language="es"><span class="language-flag peru-flag" aria-hidden="true"><i></i></span>Español</button>
                    <button type="button" role="option" data-language="en"><span class="language-flag usa-flag" aria-hidden="true"></span>English</button>
                    <button type="button" role="option" data-language="pt"><span class="language-flag brazil-flag" aria-hidden="true"></span>Português</button>
                </div>
            </div>
            @auth
            <details class="market-account-menu">
                <summary class="portada-login" title="{{ auth()->user()->name }}" aria-label="Menú de {{ auth()->user()->name }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                    <span data-no-translate>{{ \Illuminate\Support\Str::limit(auth()->user()->name, 18) }}</span>
                </summary>
                <div class="market-account-dropdown"><a href="{{ route('tienda.pedidos') }}">Mis pedidos</a><a href="/tienda/perfil">Mi perfil</a><form method="POST" action="{{ route('auth.logout') }}" data-logout-form>@csrf<button type="submit">Cerrar sesión</button></form></div>
            </details>
            @else
            <a class="portada-login" data-login-trigger href="{{ route('tienda.login') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                <span>Inicia sesión</span>
            </a>
            @endauth
        </div>
    </div>
</header>
