@extends('layouts.market')
@section('title', 'Inicia sesión · UNDC MARKET')
@section('marketPage', 'login')
@section('bodyClass', 'commerce-view market-login-view')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/undc-cuenta.css') }}?v={{ filemtime(public_path('css/undc-cuenta.css')) }}">
<link rel="stylesheet" href="{{ asset('css/undc-login.css') }}?v={{ filemtime(public_path('css/undc-login.css')) }}">
@endpush

@section('content')
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@500;600;700;800&display=swap" rel="stylesheet">

<section class="screen visible emerald-login" data-screen="login" aria-labelledby="marketLoginTitle">
<div aria-hidden="true"><div class="aur a1"></div><div class="aur a2"></div><div class="aur a3"></div><div class="gridbg"></div></div>
<div class="emerald-layout">

<section class="emerald-intro" style="flex:1 1 540px;min-width:0;display:flex;flex-direction:column;gap:8px;align-self:stretch;justify-content:space-between">
<div class="in1" style="display:flex;align-items:center;gap:16px;padding-top:8px">
<img class="emerald-university-emblem" src="{{ asset('logo-undc-128.png') }}" srcset="{{ asset('logo-undc-128.png') }} 1x, {{ asset('logo-undc-256.png') }} 2x" alt="Emblema de la Universidad Nacional de Cañete" width="64" height="64">
<span><span class="sora" style="display:block;font-weight:800;font-size:30px;letter-spacing:.5px">UNDC <span style="color:#6ee7b7">MARKET</span></span><span style="display:block;margin-top:2px;color:#cfeee0;font-size:15px">Tienda virtual de pagos de la UNDC</span></span>
</div>

<div class="stage" style="position:relative;height:500px">
<div class="rig" style="position:absolute;inset:0;transform:rotateX(16deg) rotateY(-6deg)">
<div class="plate"></div>
<div class="pl2"></div><div class="pl2 pl3"></div>
<div class="orb" aria-hidden="true"><div class="orbit"><div class="spin"><span class="sat"></span><span class="sat sat2"></span></div></div></div>
<div class="penguin" data-login-penguin data-state="normal" aria-hidden="true">
<img class="penguin-image is-visible" data-penguin-state="normal" src="{{ asset('assets/login/pinguino-normal.webp') }}" width="525" height="595" fetchpriority="high" alt="Pingüino de UNDC Market">
<img class="penguin-image" data-penguin-state="eyes" src="{{ asset('assets/login/pinguino-ojos-cerrados.webp') }}" width="525" height="595" alt="">
<img class="penguin-image" data-penguin-state="sad" src="{{ asset('assets/login/pinguino-triste.webp') }}" width="525" height="595" alt="">
<img class="penguin-image" data-penguin-state="celebrating" src="{{ asset('assets/login/pinguino-celebrando.webp') }}" width="525" height="595" alt="">
</div>
<div class="float fa"><div style="display:flex;align-items:center;gap:12px"><span style="width:38px;height:38px;border-radius:12px;background:#b6f36b;color:#04281c;display:flex;align-items:center;justify-content:center"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="3"></rect><path d="M2 10h20"></path></svg></span><span style="font-weight:700;font-size:15px">Organiza tus trámites</span></div></div>
<div class="float fb"><div style="display:flex;align-items:center;gap:12px"><span style="width:38px;height:38px;border-radius:12px;background:#34d399;color:#04281c;display:flex;align-items:center;justify-content:center"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"></path><path d="M8.5 12l2.5 2.5 4.5-5"></path></svg></span><span style="font-weight:700;font-size:15px">Acceso a tu perfil</span></div></div>
<div class="float fc"><div style="display:flex;align-items:center;gap:12px"><span style="width:38px;height:38px;border-radius:12px;background:#d7ff9a;color:#04281c;display:flex;align-items:center;justify-content:center"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg></span><span style="font-weight:700;font-size:15px">Consulta en línea</span></div></div>
</div>
</div>

<h1 class="sora in2" style="margin:0;font-size:52px;line-height:1.06;font-weight:800;letter-spacing:-1.5px">Tus trámites,<br><span style="background:linear-gradient(90deg,#6ee7b7,#b6f36b);-webkit-background-clip:text;background-clip:text;color:transparent">a un solo clic.</span></h1>
</section>

<section class="emerald-panel">
<div class="emerald-toolbar"><a href="/tienda">← Regresar</a></div>
<div class="gb in3"><div class="market-login-card">
<div class="market-login-heading"><span class="market-login-symbol"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span><div><h1 id="marketLoginTitle" tabindex="-1">Bienvenido</h1><p>Inicia sesión para continuar con tus pedidos.</p></div></div>
@include('modules.usuarios.partials.errors')
<form id="marketLoginForm" class="market-login-password" method="post" action="{{ route('tienda.login.store') }}">
@csrf<label for="marketLoginEmail">Correo electrónico</label><div class="market-login-input"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/></svg><input id="marketLoginEmail" type="email" name="email" value="{{ old('email') }}" autocomplete="username" maxlength="254" required placeholder="Correo electrónico"></div>
<label for="marketLoginPassword">Contraseña</label><div class="market-login-input"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg><input id="marketLoginPassword" type="password" name="password" autocomplete="current-password" maxlength="128" required placeholder="Tu contraseña"><button class="eye" type="button" id="toggleLoginPassword" aria-controls="marketLoginPassword" aria-label="Mostrar contraseña" aria-pressed="false">◉</button></div>
<button type="submit" class="btn market-login-submit">Iniciar sesión</button>
</form>
<div class="market-login-divider"><span>o continúa con</span></div>
@php($marketGoogleReady = config('services.google.enabled') === true && filled(config('services.google.client_id')) && filled(config('services.google.client_secret')) && filled(config('services.google.redirect')) && request()->isSecure() && str_starts_with((string) config('services.google.redirect'), 'https://'))
@if($marketGoogleReady)
<a id="marketLoginGoogle" class="market-login-google" href="/auth/google/redirect"><svg class="market-google-icon" aria-hidden="true" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65Z"/><path fill="#FBBC05" d="M10.53 28.59A14.4 14.4 0 0 1 9.75 24c0-1.59.27-3.13.76-4.59l-7.98-6.19A23.9 23.9 0 0 0 0 24c0 3.87.92 7.52 2.56 10.78l7.97-6.19Z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.91-5.8l-7.73-6c-2.15 1.45-4.92 2.3-8.18 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z"/></svg>Continuar con Google</a>
@else
<button id="marketLoginGoogle" class="market-login-google" type="button" disabled><svg class="market-google-icon" aria-hidden="true" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65Z"/><path fill="#FBBC05" d="M10.53 28.59A14.4 14.4 0 0 1 9.75 24c0-1.59.27-3.13.76-4.59l-7.98-6.19A23.9 23.9 0 0 0 0 24c0 3.87.92 7.52 2.56 10.78l7.97-6.19Z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.91-5.8l-7.73-6c-2.15 1.45-4.92 2.3-8.18 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z"/></svg>Continuar con Google</button>

@endif
<div class="market-login-register"><span>¿Aún no tienes una cuenta?</span><a href="{{ route('tienda.registro') }}" >Regístrate</a></div>

</div></div></section></div></section>
<script src="{{ asset('js/undc-login.js') }}?v={{ filemtime(public_path('js/undc-login.js')) }}" defer></script>
<script src="{{ asset('js/undc-login-pinguino.js') }}?v={{ filemtime(public_path('js/undc-login-pinguino.js')) }}" defer></script>
@endsection
