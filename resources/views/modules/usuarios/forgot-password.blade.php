@extends('layouts.market')
@section('title', 'Olvidé mi contraseña · UNDC MARKET')
@section('marketPage', 'login')
@section('bodyClass', 'commerce-view market-login-view')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/undc-cuenta.css') }}?v={{ filemtime(public_path('css/undc-cuenta.css')) }}">
<link rel="stylesheet" href="{{ asset('css/undc-login.css') }}?v={{ filemtime(public_path('css/undc-login.css')) }}">
@endpush

@section('content')
<section class="screen visible emerald-login" data-screen="forgot-password" aria-labelledby="marketForgotTitle">
<div class="emerald-layout">
<section class="emerald-panel">
<div class="emerald-toolbar"><a href="{{ route('tienda.login') }}">← Regresar</a></div>
<div class="gb in3"><div class="market-login-card">
<div class="market-login-heading"><div><h1 id="marketForgotTitle" tabindex="-1">Olvidé mi contraseña</h1><p>Escribe tu correo y te enviaremos un enlace para crear una nueva.</p></div></div>
@if(session('status'))<div class="warning" role="status"><p>{{ session('status') }}</p></div>@endif
@include('modules.usuarios.partials.errors')
<form class="market-login-password" method="post" action="{{ route('password.email') }}">
@csrf<label for="marketForgotEmail">Correo electrónico</label><div class="market-login-input"><input id="marketForgotEmail" type="email" name="email" value="{{ old('email') }}" autocomplete="username" maxlength="254" required placeholder="Correo electrónico"></div>
<button type="submit" class="btn market-login-submit">Enviar enlace</button>
</form>
</div></div></section></div></section>
@endsection
