@extends('layouts.market')

@section('title', 'UNDC Market · Posgrado')
@section('marketPage', 'catalog')
@section('bodyClass', 'market-reference-home')

@section('heroes')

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

@include('layouts.partials.market-header')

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
            <div class="portada-benefit"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M2 12 16 3l14 9H2Zm3 2h4v12H5zm9 0h4v12h-4zm9 0h4v12h-4zM2 28h28v3H2z"/></svg><span><strong>UNDC</strong><small>Comprometidos con tu formación</small></span></div>
        </section>
    </div>

    <section class="portada-catalogue" id="catalogo" aria-labelledby="pagos">
        <div class="portada-catalogue-inner">
            <div class="portada-catalogue-heading">
                <div>
                    <h2 id="pagos">Catálogo de <span>trámites</span></h2>
                    <p>Importes según el Catálogo institucional de la Escuela de Posgrado.</p>
                </div>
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

            <div class="portada-featured-heading">
                <h3 class="portada-featured-title">Trámites destacados</h3>
                <div class="portada-featured-controls" role="group" aria-label="Desplazar trámites destacados">
                    <button type="button" data-portada-featured-prev aria-label="Ver trámites anteriores">‹</button>
                    <button type="button" data-portada-featured-next aria-label="Ver más trámites">›</button>
                </div>
            </div>
            <p class="portada-catalog-status" data-portada-status role="status" aria-live="polite" hidden></p>
            <button class="portada-catalog-retry" type="button" data-portada-retry hidden>Reintentar</button>
            <ul class="portada-featured-grid" id="portadaFeaturedCards" data-portada-destacados aria-live="polite" tabindex="0" aria-label="Trámites destacados">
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



@endsection

@section('content')
@endsection
