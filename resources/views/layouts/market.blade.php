@php($isReferenceMarketHome = str_contains(trim($__env->yieldContent('bodyClass')), 'market-reference-home'))
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="Tienda virtual de trámites de la Escuela de Posgrado — Universidad Nacional de Cañete">
<style>:root{--container-max:1440px}@media(min-width:1920px){:root{--container-max:1680px}}</style>
<title>@yield('title', 'UNDC Market · Posgrado')</title>
<link rel="icon" type="image/png" sizes="64x64" href="{{ asset('logo-undc-64.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
@if($isReferenceMarketHome)
<link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@else
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@endif
<link rel="stylesheet" href="{{ asset('css/undc-tienda.css') }}?v={{ filemtime(public_path('css/undc-tienda.css')) }}">
<link rel="stylesheet" href="{{ asset('css/undc-orders.css') }}?v={{ filemtime(public_path('css/undc-orders.css')) }}">
<link rel="stylesheet" href="{{ asset('css/undc-assistant.css') }}?v={{ filemtime(public_path('css/undc-assistant.css')) }}">
<link rel="stylesheet" href="{{ asset('css/undc-base.css') }}?v={{ filemtime(public_path('css/undc-base.css')) }}">
<link rel="stylesheet" href="{{ asset('css/undc-portada.css') }}?v={{ filemtime(public_path('css/undc-portada.css')) }}">
@stack('styles')
</head>
<body class="{{ $isReferenceMarketHome ? '' : 'ux-page light-mode' }} @yield('bodyClass')" data-market-page="@yield('marketPage', 'catalog')">
<a class="ux-skip" href="#contenido">Saltar al contenido</a>
@unless($hideSiteChrome ?? false)
@include('layouts.partials.market-header')
@endunless
@include('layouts.partials.accessibility')
@include('modules.asistente.partials.assistant')
@yield('heroes')
@unless($isReferenceMarketHome)
<main class="wrap ux-main" id="contenido" tabindex="-1">@yield('content')</main>
@unless($hideSiteChrome ?? false)
@include('layouts.partials.site-footer', ['compact' => request()->routeIs('tienda.login', 'tienda.registro')])
@endunless
@else
@include('layouts.partials.legal-footer', ['compact' => false])
@endunless
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script src="{{ asset('js/undc-tienda.js') }}?v={{ filemtime(public_path('js/undc-tienda.js')) }}" defer></script>
<script src="{{ asset('js/undc-assistant.js') }}?v={{ filemtime(public_path('js/undc-assistant.js')) }}" defer></script>
<script src="{{ asset('js/undc-base.js') }}?v={{ filemtime(public_path('js/undc-base.js')) }}" defer></script>
<script src="{{ asset('js/undc-portada.js') }}?v={{ filemtime(public_path('js/undc-portada.js')) }}" defer></script>
</body></html>
