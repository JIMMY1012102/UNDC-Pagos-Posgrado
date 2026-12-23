@extends('layouts.market')
@section('title', 'Verifica tu correo · UNDC MARKET')
@section('marketPage', 'login')
@section('bodyClass', 'commerce-view market-login-view')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/undc-cuenta.css') }}?v={{ filemtime(public_path('css/undc-cuenta.css')) }}">
<link rel="stylesheet" href="{{ asset('css/undc-login.css') }}?v={{ filemtime(public_path('css/undc-login.css')) }}">
@endpush

@section('content')
<section class="screen visible emerald-login" data-screen="verify-email" aria-labelledby="marketVerifyTitle">
<div class="emerald-layout">
<section class="emerald-panel">
<div class="emerald-toolbar"><a href="/tienda">← Regresar</a></div>
<div class="gb in3"><div class="market-login-card">
<div class="market-login-heading"><div><h1 id="marketVerifyTitle" tabindex="-1">Verifica tu correo</h1><p>Te enviamos un enlace a {{ auth()->user()->email }}. Ábrelo para poder crear pedidos.</p></div></div>
@if(session('status'))<div class="warning" role="status"><p>{{ session('status') }}</p></div>@endif
@include('modules.usuarios.partials.errors')
<form class="market-login-password" method="post" action="{{ route('tienda.verificacion.reenviar') }}">
@csrf
<button type="submit" class="btn market-login-submit">Reenviar enlace</button>
</form>
</div></div></section></div></section>
@endsection
