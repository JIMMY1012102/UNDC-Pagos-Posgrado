@extends('layouts.market')
@section('title', 'Perfil del comprador · UNDC Market · Posgrado')
@section('marketPage', 'profile')
@section('bodyClass', 'commerce-view market-login-view ux-access-page ux-profile-page')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/undc-acceso.css') }}?v={{ filemtime(public_path('css/undc-acceso.css')) }}">
@endpush
@section('content')
<section class="screen visible ux-profile" data-screen="login" aria-labelledby="marketLoginTitle">
<div class="market-login-card account-data-card">
<div class="ux-profile-top">
<div><h1 id="marketLoginTitle" tabindex="-1">Perfil del comprador</h1><p>Completa o corrige los datos que se usan en tus pedidos.</p></div>
<form method="POST" action="{{ route('auth.logout') }}" data-logout-form>
@csrf
<input type="hidden" name="return_to" value="login">
<button class="back" type="submit">Regresar</button>
</form>
</div>
@include('modules.usuarios.partials.errors')
<form method="post" action="{{ route('tienda.perfil.store') }}">
@csrf
<div class="form-grid">
@include('modules.usuarios.partials.profile-fields')
<div class="field"><label for="account_email">Correo de tu cuenta</label><input id="account_email" type="email" value="{{ auth()->user()->email }}" readonly></div>
</div>
<button type="submit" class="btn block ux-profile-submit">Guardar perfil</button>
</form>
</div>
</section>
@endsection
