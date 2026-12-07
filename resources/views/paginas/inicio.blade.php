@extends('layouts.market')

@section('title', 'UNDC Market · Posgrado')
@section('marketPage', 'catalog')
@section('bodyClass', 'market-reference-home')

@section('heroes')
<link rel="stylesheet" href="{{ asset('css/undc-portada.css') }}?v={{ filemtime(public_path('css/undc-portada.css')) }}">

<div class="portada-institution-bar">
    <div class="portada-institution-inner">
        <a href="{{ route('inicio') }}" aria-label="Universidad Nacional de Cañete, inicio"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="m2 11 14-7 14 7-14 7L2 11Zm5 4v8c5 4 13 4 18 0v-8l-9 5-9-5Z"/></svg><span>Universidad Nacional de Cañete</span></a>
        <nav aria-label="Enlaces institucionales"><a href="mailto:oficina.oti@undc.edu.pe"><span aria-hidden="true">◉</span> Soporte</a><i aria-hidden="true"></i><a href="https://web.undc.edu.pe/"> <span aria-hidden="true">ⓘ</span> Acerca de</a><i aria-hidden="true"></i><a href="mailto:tramite@undc.edu.pe"><span aria-hidden="true">▣</span> Contáctanos</a></nav>
    </div>
</div>

@php
    $portadaSlides = [
        [
            'image' => 'carrusel-1-campus',
            'alt' => 'Campus de la Universidad Nacional de Cañete',
            'position' => 'campus',
            'title' => 'Tus metas avanzan.',
            'second' => 'Tus trámites también.',
            'description' => 'Encuentra y paga tus trámites de posgrado en un solo lugar.',
            'action' => 'Explorar trámites',
            'href' => '#catalogo',
            'icon' => 'grid',
        ],
        [
            'image' => 'carrusel-2-estandarte-posgrado',
            'alt' => 'Equipo de la Escuela de Posgrado con el estandarte de la UNDC en el campus',
            'position' => 'estandarte',
            'title' => 'Catálogo oficial.',
            'second' => 'Lo publicado por Posgrado.',
            'description' => 'Consulta los conceptos que la Escuela de Posgrado tiene publicados, con su importe oficial.',
            'action' => 'Ver catálogo',
            'href' => route('tienda.catalogo'),
            'icon' => 'book',
        ],
        [
            'image' => 'carrusel-3-estudiantes-bandera',
            'alt' => 'Estudiantes caminando por el campus de la Universidad Nacional de Cañete junto a la bandera del Perú',
            'position' => 'estudiantes',
            'title' => 'Una cuenta.',
            'second' => 'Todos tus pedidos.',
            'description' => 'Crea tu cuenta, arma tu carrito y genera tu pedido para seguirlo en Mis pedidos.',
            'action' => 'Iniciar sesión',
            'href' => route('tienda.login'),
            'icon' => 'user',
        ],
        [
            'image' => 'carrusel-4-edificio-buses',
            'alt' => 'Edificio de la Universidad Nacional de Cañete con estudiantes y buses institucionales',
            'position' => 'edificio',
            'title' => 'Pago en línea.',
            'second' => 'Paga con Yape o Visa.',
            'description' => 'Paga en línea con un solo clic.',
            'action' => 'Consultar mis pedidos',
            'href' => route('tienda.pedidos'),
            'icon' => 'clock',
        ],
        [
            'image' => 'carrusel-5-grupo-jardines',
            'alt' => 'Estudiantes y docentes de posgrado reunidos en los jardines del campus de la UNDC',
            'position' => 'grupo',
            'title' => 'Cuatro pasos.',
            'second' => 'Un solo camino.',
            'description' => 'Elige tu trámite, entra con tu cuenta, genera tu pedido y págalo en línea. Con el pago verificado obtienes tu constancia de pago.',
            'action' => 'Ver catálogo',
            'href' => route('tienda.catalogo'),
            'icon' => 'list',
        ],
    ];

    $portadaCategorias = [
        'admision' => 'Admisión',
        'matricula_pensiones' => 'Matrícula y pensiones',
        'tramites_academicos' => 'Trámites académicos',
        'certificados_constancias' => 'Certificados y constancias',
        'tesis_grados' => 'Tesis y grados',
        'servicios_administrativos' => 'Servicios administrativos',
    ];
@endphp

<header class="portada-header" data-portada-header>
    <div class="portada-header-inner">
        <a class="portada-brand" href="{{ route('inicio') }}" aria-label="UNDC Market Posgrado, inicio">
            <img src="{{ asset('assets/portada/escudo-undc-104.webp') }}" width="52" height="52" alt="Escudo de la Universidad Nacional de Cañete">
            <span class="portada-brand-divider" aria-hidden="true"></span>
            <span class="portada-brand-name"><strong>UNDC Market</strong><span>Posgrado</span></span>
        </a>

        <nav class="portada-nav" aria-label="Navegación principal">
            <a href="{{ route('inicio') }}" aria-current="page"><span aria-hidden="true">⌂</span>Inicio</a>
            <a href="{{ route('tienda.catalogo') }}"><span aria-hidden="true">◉</span>Explorar trámites</a>
            @auth<a href="{{ route('tienda.pedidos') }}"><span aria-hidden="true">▥</span>Mis trámites</a>@endauth
        </nav>

        <div class="portada-actions">
            <form class="portada-header-search" role="search" action="{{ route('tienda.catalogo') }}" method="get"><label class="portada-visually-hidden" for="portadaHeaderSearch">Buscar trámites</label><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m21 21-4.3-4.3"></path></svg><input id="portadaHeaderSearch" type="search" name="q" placeholder="Buscar trámites…"></form>
            <button id="accessibilityHeaderButton" class="portada-a11y" type="button" data-accessibility-toggle aria-expanded="false" aria-controls="accessibilityPanel" aria-label="Abrir accesibilidad" title="Accesibilidad"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="4" r="2"/><path d="M4 8h16m-8 0v6m0 0-5 7m5-7 5 7"/></svg></button>
            <div class="portada-language" data-language-picker>
                <button class="language-button" type="button" aria-haspopup="true" aria-expanded="false" aria-label="Cambiar idioma">
                    <span class="language-flag peru-flag" aria-hidden="true"><i></i></span>
                    <span class="language-label">ESPAÑOL</span>
                    <span class="portada-language-code" aria-hidden="true">ES</span>
                </button>
                <div class="language-menu" hidden>
                    <button type="button" data-language="es">Español</button>
                    <button type="button" data-language="en">English</button>
                </div>
            </div>
            @auth
            <a class="portada-login" href="/tienda/perfil" title="{{ auth()->user()->name }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                <span data-no-translate>{{ \Illuminate\Support\Str::limit(auth()->user()->name, 18) }}</span>
            </a>
            @else
            <a class="portada-login" href="{{ route('tienda.login') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                <span>Inicia sesión</span>
            </a>
            @endauth
            <a class="portada-cart" href="{{ route('tienda.carrito') }}" aria-label="Mi carrito">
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
        <nav aria-label="Navegación principal">
            <a href="{{ route('inicio') }}" aria-current="page">Inicio</a>
            <a href="{{ route('tienda.catalogo') }}">Explorar trámites</a>
            @auth<a href="{{ route('tienda.pedidos') }}">Mis pedidos</a>@endauth
        </nav>
        <div class="portada-mobile-actions">
            <button class="portada-a11y portada-a11y-row" type="button" data-accessibility-toggle aria-expanded="false" aria-controls="accessibilityPanel"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="4" r="2"/><path d="M4 8h16m-8 0v6m0 0-5 7m5-7 5 7"/></svg><span>Accesibilidad</span></button>
            <div class="portada-language" data-language-picker>
                <button class="language-button" type="button" aria-haspopup="true" aria-expanded="false" aria-label="Cambiar idioma">
                    <span class="language-flag peru-flag" aria-hidden="true"><i></i></span>
                    <span class="language-label">ESPAÑOL</span>
                    <span class="portada-language-code" aria-hidden="true">ES</span>
                </button>
                <div class="language-menu" hidden>
                    <button type="button" data-language="es">Español</button>
                    <button type="button" data-language="en">English</button>
                </div>
            </div>
            @auth
            <a class="portada-login" href="/tienda/perfil" title="{{ auth()->user()->name }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                <span data-no-translate>{{ \Illuminate\Support\Str::limit(auth()->user()->name, 18) }}</span>
            </a>
            @else
            <a class="portada-login" href="{{ route('tienda.login') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                <span>Inicia sesión</span>
            </a>
            @endauth
        </div>
    </div>
</header>

<main id="contenido" class="portada-main" tabindex="-1">
    <div class="portada-hero-wrap">
        <section class="portada-hero" aria-roledescription="carrusel" aria-label="Destacados de la Escuela de Posgrado" tabindex="0" data-portada-carousel>
            <div class="portada-slides" data-portada-slides>
                @foreach ($portadaSlides as $index => $slide)
                    <article class="portada-slide{{ $index === 0 ? ' is-active' : '' }}" data-portada-slide aria-roledescription="diapositiva" aria-label="{{ $index + 1 }} de 5" aria-hidden="{{ $index !== 0 ? 'true' : 'false' }}">
                        <picture class="portada-slide-picture portada-picture-{{ $slide['position'] }}">
                            <source media="(max-width: 900px)" srcset="{{ asset('assets/portada/'.$slide['image'].'-movil.webp') }}">
                            <img src="{{ asset('assets/portada/'.$slide['image'].'.webp') }}" alt="{{ $slide['alt'] }}" @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif>
                        </picture>
                        <div class="portada-veil{{ $index === 4 ? ' is-strong' : '' }}" aria-hidden="true"></div>
                        <div class="portada-glow" aria-hidden="true"></div>
                        <div class="portada-slide-copy">
                            <p class="portada-kicker"><span aria-hidden="true"></span>Escuela de Posgrado</p>
                            @if ($index === 0)
                                <h1 class="portada-slide-title">{{ $slide['title'] }}<br><span>{{ $slide['second'] }}</span></h1>
                            @else
                                <h2 class="portada-slide-title">{{ $slide['title'] }}<br><span>{{ $slide['second'] }}</span></h2>
                            @endif
                            <div class="portada-description">
                                <span class="portada-description-icon" aria-hidden="true">
                                    @if ($slide['icon'] === 'grid')
                                        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="3" width="7" height="7" rx="1.5"></rect><rect x="3" y="14" width="7" height="7" rx="1.5"></rect><rect x="14" y="14" width="7" height="7" rx="1.5"></rect></svg>
                                    @elseif ($slide['icon'] === 'book')
                                        <svg viewBox="0 0 24 24"><path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2z"></path><path d="M22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z"></path></svg>
                                    @elseif ($slide['icon'] === 'user')
                                        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                                    @elseif ($slide['icon'] === 'clock')
                                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>
                                    @else
                                        <svg viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11"></path><path d="M4 6h.01M4 12h.01M4 18h.01"></path></svg>
                                    @endif
                                </span>
                                <p>{{ $slide['description'] }}</p>
                            </div>
                            @if ($index < 4)
                                <a class="portada-slide-action" href="{{ $slide['href'] }}">{{ $slide['action'] }}<span aria-hidden="true">›</span></a>
                            @else
                                <ol class="portada-steps" aria-label="Pasos para completar un trámite">
                                    <li><span>1</span>Elige tus productos</li><li><span>2</span>Identifícate</li><li><span>3</span>Genera tu pedido</li><li><span>4</span>Paga</li>
                                </ol>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="portada-carousel-controls" role="group" aria-label="Controles del carrusel">
                <button class="portada-carousel-button portada-pause" type="button" aria-label="Pausar carrusel" data-portada-pause>
                    <svg class="portada-pause-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5v14M15 5v14"></path></svg>
                    <svg class="portada-play-icon" viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m7 4 13 8-13 8z"></path></svg>
                </button>
                <button class="portada-carousel-button" type="button" aria-label="Diapositiva anterior" data-portada-prev>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                </button>
                <div class="portada-indicators" role="group" aria-label="Elegir diapositiva">
                    @foreach ($portadaSlides as $index => $slide)
                        <button type="button" aria-label="Ir a la diapositiva {{ $index + 1 }}" @if ($index === 0) aria-current="true" @endif data-portada-indicator>
                            <span class="portada-progress-track"><span class="portada-progress-fill"></span></span>
                        </button>
                    @endforeach
                </div>
                <button class="portada-carousel-button" type="button" aria-label="Diapositiva siguiente" data-portada-next>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                </button>
                <span class="portada-carousel-count" data-portada-count>1 de 5</span>
            </div>
        </section>
        <section class="portada-benefits" aria-label="Beneficios de UNDC Market">
            <div class="portada-benefit"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="m16 2 12 5v8c0 8-5 13-12 16C9 28 4 23 4 15V7l12-5Zm-2 18 10-10-2-2-8 8-4-4-2 2 6 6Z"/></svg><span><strong>Seguro y confiable</strong><small>Tus datos protegidos</small></span></div>
            <div class="portada-benefit"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M18 1 5 18h9l-1 13 14-19h-9V1Z"/></svg><span><strong>Rápido y fácil</strong><small>Realiza tus trámites en minutos</small></span></div>
            <div class="portada-benefit"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M5 16a11 11 0 0 1 22 0v8h-6v-9h5a10 10 0 0 0-20 0h5v9H5v-8Zm9 11h6v3h-6z"/></svg><span><strong>Soporte 24/7</strong><small>Estamos para ayudarte</small></span></div>
            <div class="portada-benefit"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M2 12 16 3l14 9H2Zm3 2h4v12H5zm9 0h4v12h-4zm9 0h4v12h-4zM2 28h28v3H2z"/></svg><span><strong>UNDC</strong><small>Comprometidos con tu formación</small></span></div>
        </section>
    </div>

    <section class="portada-catalogue" id="catalogo" aria-labelledby="pagos">
        <div class="portada-catalogue-inner">
            <div class="portada-catalogue-heading">
                <div>
                    <h2 id="pagos">Catálogo de trámites</h2>
                    <p>Importes según el catálogo institucional de la Escuela de Posgrado.</p>
                </div>
                <form class="portada-search" id="heroSearch" role="search" action="{{ route('tienda.catalogo') }}" method="get">
                    <label class="portada-visually-hidden" for="heroSearchInput">Buscar en el catálogo por nombre o código</label>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m21 21-4.3-4.3"></path></svg>
                    <input id="heroSearchInput" type="search" name="q" placeholder="Buscar por nombre o código" aria-controls="heroSearchSuggestions" autocomplete="off">
                    <div id="heroSearchSuggestions" class="portada-search-suggestions" role="listbox" aria-label="Sugerencias de búsqueda" hidden></div>
                    <button type="submit">Buscar</button>
                </form>
            </div>

            <nav class="portada-categories" aria-label="Categorías del catálogo">
                @foreach ($portadaCategorias as $slug => $category)
                    <a class="portada-category" href="{{ route('tienda.catalogo', ['category' => $slug]) }}" data-portada-categoria="{{ $slug }}">
                        <span class="portada-category-icon" aria-hidden="true">
                            @if ($slug === 'admision')
                                <svg viewBox="0 0 24 24"><path d="m2 9 10-5 10 5-10 5z"></path><path d="M6 11v5c3 2 9 2 12 0v-5"></path></svg>
                            @elseif ($slug === 'matricula_pensiones')
                                <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18M9 15l2 2 4-4"></path></svg>
                            @elseif ($slug === 'tramites_academicos')
                                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 13h8M8 17h5"></path></svg>
                            @elseif ($slug === 'certificados_constancias')
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="6"></circle><path d="m8 13-1 9 5-3 5 3-1-9"></path></svg>
                            @elseif ($slug === 'tesis_grados')
                                <svg viewBox="0 0 24 24"><path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2z"></path><path d="M22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z"></path></svg>
                            @else
                                <svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V10M19 21V10M9 21v-7M15 21v-7M2 10l10-6 10 6"></path></svg>
                            @endif
                        </span>
                        <span>{{ $category }}</span>
                        <span class="portada-category-count" data-portada-contador hidden></span>
                    </a>
                @endforeach
            </nav>

            <h3 class="portada-featured-title">Trámites destacados</h3>
            <p class="portada-catalog-status" data-portada-status role="status" aria-live="polite" hidden></p>
            <button class="portada-catalog-retry" type="button" data-portada-retry hidden>Reintentar</button>
            <ul class="portada-featured-grid" data-portada-destacados aria-live="polite">
                @foreach (['servicios-administrativos', 'certificados-y-constancias', 'certificados-y-constancias', 'matricula-y-pensiones'] as $illustration)
                    <li class="portada-featured-card" data-portada-item>
                        <div class="portada-featured-art" aria-hidden="true">
                            <img src="{{ asset('assets/portada/'.$illustration.'.svg') }}" alt="" width="140" height="112">
                        </div>
                        <div class="portada-featured-placeholder">
                            <span class="portada-placeholder-line"></span>
                            <span class="portada-placeholder-line"></span>
                            <span class="portada-placeholder-status">Consultando el catálogo oficial</span>
                        </div>
                    </li>
                @endforeach
            </ul>
            <p class="portada-visually-hidden" data-portada-live role="status" aria-live="polite"></p>

            <a class="portada-view-all" href="{{ route('tienda.catalogo') }}">Ver todos los trámites<span aria-hidden="true">→</span></a>
        </div>
    </section>
</main>

<footer class="portada-footer">
    <div class="portada-footer-grid">
        <div class="portada-footer-brand">
            <a href="{{ route('inicio') }}" aria-label="UNDC Market Posgrado, inicio">
                <img src="{{ asset('assets/portada/escudo-undc-104.webp') }}" width="44" height="44" alt="Escudo de la Universidad Nacional de Cañete">
                <span><strong>UNDC Market</strong><small>Escuela de Posgrado</small></span>
            </a>
            <p>Tienda virtual de trámites de la Escuela de Posgrado de la Universidad Nacional de Cañete.</p>
        </div>
        <nav class="portada-footer-links" aria-label="Información">
            <h2>Información</h2>
            <a href="mailto:oficina.oti@undc.edu.pe">Centro de ayuda</a>
            <a href="https://www.transparencia.gob.pe/enlaces/pte_transparencia_enlaces.aspx?id_entidad=15357" target="_blank" rel="noopener noreferrer">Transparencia Estándar</a>
            <a href="https://web.undc.edu.pe/transparencia-universitaria/" target="_blank" rel="noopener noreferrer">Transparencia Universitaria</a>
            <a href="https://web.undc.edu.pe/terminos-y-condiciones/" target="_blank" rel="noopener noreferrer">Términos y condiciones</a>
            <a href="https://web.undc.edu.pe/pdatospersonales/" target="_blank" rel="noopener noreferrer">Política de privacidad</a>
            <a href="https://reclamos.servicios.gob.pe/?institution_id=234" target="_blank" rel="noopener noreferrer">Libro de Reclamaciones</a>
        </nav>
        <address class="portada-footer-contact">
            <h2>Universidad Nacional de Cañete</h2>
            <span>RUC 20491363402</span>
            <span>Jr. San Agustín 124, San Vicente de Cañete</span>
            <a href="tel:+51993573589">(+51) 993 573 589</a>
            <a href="mailto:tramite@undc.edu.pe">tramite@undc.edu.pe</a>
        </address>
    </div>
    <div class="portada-footer-bottom">Universidad Nacional de Cañete · Escuela de Posgrado</div>
</footer>

<script src="{{ asset('js/undc-portada.js') }}?v={{ filemtime(public_path('js/undc-portada.js')) }}" defer></script>
@endsection

@section('content')
@endsection
