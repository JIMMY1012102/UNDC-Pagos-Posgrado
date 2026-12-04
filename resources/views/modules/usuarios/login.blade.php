@extends('layouts.market')
@section('title', 'Inicia sesión · UNDC Market · Posgrado')
@section('marketPage', 'login')
@section('bodyClass', 'commerce-view market-login-view ux-access-page')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/undc-acceso.css') }}?v={{ filemtime(public_path('css/undc-acceso.css')) }}">
@endpush
@section('content')
<section class="screen visible ux-access" data-screen="login" aria-labelledby="marketLoginTitle">
<div class="ux-access-intro">
<p class="ux-access-eyebrow">Escuela de Posgrado</p>
<h2>Tu cuenta de UNDC Market</h2>
<p>Con tu cuenta puedes generar pedidos y seguirlos en un solo lugar.</p>
<ul>
<li>Genera el pedido de tus trámites.</li>
<li>Consulta su estado en Mis pedidos.</li>
<li>Descarga tu constancia cuando el pago se verifique.</li>
</ul>
</div>
<div class="ux-access-panel">
<div class="market-login-card">
<div class="market-login-heading"><span class="market-login-symbol"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span><div><h1 id="marketLoginTitle" tabindex="-1">Inicia sesión</h1><p>Ingresa con tu correo y contraseña para continuar.</p></div></div>
@include('modules.usuarios.partials.errors')
<form class="market-login-password" method="post" action="{{ route('tienda.login.store') }}">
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

</div>
</div>
</section>
<script>
document.getElementById('toggleLoginPassword').addEventListener('click', function () {
    const input = document.getElementById('marketLoginPassword');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    this.setAttribute('aria-pressed', String(show));
    this.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
});
</script>
@endsection
