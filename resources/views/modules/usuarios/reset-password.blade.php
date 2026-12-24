@extends('layouts.market')
@section('title', 'Restablecer contraseña · UNDC MARKET')
@section('marketPage', 'login')
@section('bodyClass', 'commerce-view market-login-view')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/undc-cuenta.css') }}?v={{ filemtime(public_path('css/undc-cuenta.css')) }}">
<link rel="stylesheet" href="{{ asset('css/undc-login.css') }}?v={{ filemtime(public_path('css/undc-login.css')) }}">
@endpush

@section('content')
<section class="screen visible emerald-login" data-screen="reset-password" aria-labelledby="marketResetTitle">
<div class="emerald-layout">
<section class="emerald-panel">
<div class="emerald-toolbar"><a href="{{ route('tienda.login') }}">← Regresar</a></div>
<div class="gb in3"><div class="market-login-card">
<div class="market-login-heading"><div><h1 id="marketResetTitle" tabindex="-1">Nueva contraseña</h1><p>Elige una contraseña de al menos 12 caracteres.</p></div></div>
@include('modules.usuarios.partials.errors')
<form class="market-login-password" method="post" action="{{ route('password.update', ['token' => $token]) }}">
@csrf<input type="hidden" name="token" value="{{ $token }}">
<label for="marketResetEmail">Correo electrónico</label><div class="market-login-input"><input id="marketResetEmail" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="username" maxlength="254" required placeholder="Correo electrónico"></div>
<label for="marketResetPassword">Nueva contraseña</label><div class="market-login-input"><input id="marketResetPassword" type="password" name="password" autocomplete="new-password" maxlength="128" required placeholder="Nueva contraseña"></div>
<label for="marketResetPasswordConfirm">Repite la contraseña</label><div class="market-login-input"><input id="marketResetPasswordConfirm" type="password" name="password_confirmation" autocomplete="new-password" maxlength="128" required placeholder="Repite la contraseña"></div>
<button type="submit" class="btn market-login-submit">Guardar contraseña</button>
</form>
</div></div></section></div></section>
@endsection
