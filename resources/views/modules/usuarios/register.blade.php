@extends('layouts.market')
@section('title', 'CREA TU CUENTA · UNDC MARKET')
@section('marketPage', 'register')
@section('bodyClass', 'commerce-view market-login-view')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/undc-cuenta.css') }}?v={{ filemtime(public_path('css/undc-cuenta.css')) }}">
<link rel="stylesheet" href="{{ asset('css/undc-registro.css') }}?v={{ filemtime(public_path('css/undc-registro.css')) }}">
@endpush

@section('content')
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@500;600;700;800&display=swap" rel="stylesheet">

<section class="screen visible emerald-login emerald-register" data-screen="register" aria-labelledby="marketLoginTitle">
<div aria-hidden="true"><div class="aur a1"></div><div class="aur a2"></div><div class="aur a3"></div><div class="gridbg"></div></div>
<div class="emerald-layout market-login-layout">

<section  class="emerald-intro" style="flex:1 1  540px;min-width:0;display:flex;flex-direction:column;gap:8px;align-self:stretch;justify-content:space-between">
<div class="in1" style="display:flex;align-items:center;gap:16px;padding-top:8px">
<img class="emerald-university-emblem" src="{{ asset('logo-undc-128.png') }}" srcset="{{ asset('logo-undc-128.png') }} 1x, {{ asset('logo-undc-256.png') }} 2x" alt="Emblema de la Universidad Nacional de Cañete" width="64" height="64">
<span><span class="sora" style="display:block;font-weight:800;font-size:30px;letter-spacing:.5px">UNDC <span style="color:#6ee7b7">MARKET</span></span><span style="display:block;margin-top:2px;color:#cfeee0;font-size:15px">Tienda virtual de pagos de la UNDC</span></span>
</div>

<div class="stage" style="position:relative;height:500px">
<div class="rig" style="position:absolute;inset:0;transform:rotateX(16deg) rotateY(-6deg)">
<div class="plate"></div>
<div class="pl2"></div><div class="pl2 pl3"></div>
<div class="orb" aria-hidden="true"><div class="orbit"><div class="spin"><span class="sat"></span><span class="sat sat2"></span></div></div></div>
<div class="botw" aria-hidden="true">
<svg width="0" height="0" style="position:absolute" focusable="false"><defs>
<radialGradient id="gShellR" cx=".3" cy=".22" r=".95"><stop offset="0" stop-color="#ffffff"></stop><stop offset=".5" stop-color="#e3f8ee"></stop><stop offset="1" stop-color="#9ccfb8"></stop></radialGradient>
<radialGradient id="gGreenR" cx=".32" cy=".28" r=".85"><stop offset="0" stop-color="#b8f5d8"></stop><stop offset=".55" stop-color="#10b981"></stop><stop offset="1" stop-color="#065f46"></stop></radialGradient>
<linearGradient id="gGreen" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#34d399"></stop><stop offset="1" stop-color="#0b7a4f"></stop></linearGradient>
<linearGradient id="gDark" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#12865a"></stop><stop offset="1" stop-color="#04281c"></stop></linearGradient>
<linearGradient id="gVisor" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0d5238"></stop><stop offset="1" stop-color="#021a12"></stop></linearGradient>
<radialGradient id="gLime" cx=".35" cy=".3" r=".85"><stop offset="0" stop-color="#f6ffd6"></stop><stop offset=".5" stop-color="#b6f36b"></stop><stop offset="1" stop-color="#58bf30"></stop></radialGradient>
<filter id="fGlow" x="-60%" y="-60%" width="220%" height="220%"><feGaussianBlur stdDeviation="7"></feGaussianBlur></filter>
</defs></svg>
<div class="bot">

<div class="ly lflame"><svg viewBox="0 0 400 480"><ellipse cx="200" cy="462" rx="92" ry="22" fill="url(#gLime)" filter="url(#fGlow)" opacity=".9"></ellipse><ellipse cx="200" cy="460" rx="48" ry="9" fill="#f6ffd6" opacity=".9"></ellipse></svg></div>

<div class="ly lbody"><svg viewBox="0 0 400 480">
<path d="M138 262 C138 240 262 240 262 262 C284 300 294 350 282 392 C272 430 238 446 200 446 C162 446 128 430 118 392 C106 350 116 300 138 262 Z" fill="url(#gShellR)" stroke="#ffffff" stroke-opacity=".85" stroke-width="2"></path>
<ellipse cx="200" cy="430" rx="64" ry="14" fill="#7fbfa3" opacity=".45"></ellipse>
<path d="M126 402 C152 424 248 424 274 402" fill="none" stroke="url(#gGreen)" stroke-width="8" stroke-linecap="round"></path>
<rect x="154" y="296" width="92" height="92" rx="32" fill="url(#gDark)" stroke="#17a56d" stroke-width="2.5"></rect>
<circle cx="200" cy="342" r="30" fill="url(#gLime)" filter="url(#fGlow)" opacity=".75"></circle>
<circle cx="200" cy="342" r="28" fill="url(#gLime)"></circle>
<ellipse cx="190" cy="330" rx="12" ry="7" fill="#ffffff" opacity=".55"></ellipse>
<text x="200" y="353" text-anchor="middle" font-family="Sora,sans-serif" font-weight="800" font-size="32" fill="#04281c">U</text>
<rect class="brs" x="178" y="374" width="12" height="5" rx="2.5" fill="#b6f36b"></rect><rect class="brs" style="animation-delay:.25s" x="194" y="374" width="12" height="5" rx="2.5" fill="#b6f36b"></rect><rect class="brs" style="animation-delay:.5s" x="210" y="374" width="12" height="5" rx="2.5" fill="#b6f36b"></rect>
<path d="M136 284 C128 322 130 362 142 392" fill="none" stroke="#ffffff" stroke-opacity=".75" stroke-width="7" stroke-linecap="round"></path>
</svg></div>

<div class="ly larm"><svg viewBox="0 0 400 480"><g transform="rotate(14 118 300)">
<rect x="101" y="294" width="34" height="86" rx="17" fill="url(#gShellR)" stroke="#ffffff" stroke-opacity=".85" stroke-width="2"></rect>
<circle cx="118" cy="300" r="21" fill="url(#gGreen)" stroke="#b6f36b" stroke-width="3"></circle>
<circle cx="118" cy="394" r="24" fill="url(#gGreenR)" stroke="#b6f36b" stroke-width="3"></circle>
<ellipse cx="110" cy="384" rx="8" ry="5" fill="#ffffff" opacity=".6"></ellipse>
</g></svg></div>

<div class="ly lhead"><svg viewBox="0 0 400 480">
<circle cx="74" cy="170" r="34" fill="url(#gDark)"></circle><circle cx="74" cy="170" r="24" fill="url(#gGreenR)" stroke="#b6f36b" stroke-width="4"></circle><circle cx="68" cy="163" r="6" fill="#ffffff" opacity=".7"></circle>
<circle cx="326" cy="170" r="34" fill="url(#gDark)"></circle><circle cx="326" cy="170" r="24" fill="url(#gGreenR)" stroke="#b6f36b" stroke-width="4"></circle><circle cx="320" cy="163" r="6" fill="#ffffff" opacity=".7"></circle>
<ellipse cx="200" cy="262" rx="60" ry="13" fill="url(#gDark)"></ellipse>
<rect x="80" y="66" width="240" height="196" rx="86" fill="url(#gShellR)" stroke="#ffffff" stroke-opacity=".9" stroke-width="2.5"></rect>
<rect x="87" y="73" width="226" height="182" rx="80" fill="none" stroke="#04281c" stroke-opacity=".07" stroke-width="3"></rect>
<ellipse cx="142" cy="96" rx="48" ry="14" fill="#ffffff" opacity=".7" transform="rotate(-18 142 96)"></ellipse>
<rect x="106" y="102" width="188" height="128" rx="54" fill="url(#gVisor)" stroke="#17a56d" stroke-width="3.5"></rect>
<rect x="112" y="108" width="176" height="116" rx="48" fill="none" stroke="#b6f36b" stroke-opacity=".28" stroke-width="2"></rect>
<path d="M128 130 C152 112 226 106 272 116 C244 126 176 134 128 156 Z" fill="#ffffff" opacity=".13"></path>
</svg></div>

<div class="ly" style="transform:translateZ(36px) translate(0px,0px)"><svg viewBox="0 0 400 480">
<g class="eyeg"><ellipse cx="162" cy="156" rx="18" ry="23" fill="#b6f36b" filter="url(#fGlow)"></ellipse><ellipse cx="162" cy="156" rx="17" ry="22" fill="url(#gLime)"></ellipse><circle cx="156" cy="147" r="5.5" fill="#ffffff" opacity=".9"></circle></g>
<g class="eyeg"><ellipse cx="238" cy="156" rx="18" ry="23" fill="#b6f36b" filter="url(#fGlow)"></ellipse><ellipse cx="238" cy="156" rx="17" ry="22" fill="url(#gLime)"></ellipse><circle cx="232" cy="147" r="5.5" fill="#ffffff" opacity=".9"></circle></g>
<path d="M182 194 Q200 212 218 194" fill="none" stroke="#b6f36b" stroke-width="7" stroke-linecap="round" filter="url(#fGlow)" opacity=".8"></path>
<path d="M182 194 Q200 212 218 194" fill="none" stroke="#d7ff9a" stroke-width="4.5" stroke-linecap="round"></path>
<ellipse cx="132" cy="190" rx="11" ry="6" fill="#b6f36b" opacity=".28"></ellipse><ellipse cx="268" cy="190" rx="11" ry="6" fill="#b6f36b" opacity=".28"></ellipse>
</svg></div>

<div class="ly lcap"><svg viewBox="0 0 400 480">
<path d="M142 66 L142 94 C152 112 248 112 258 94 L258 66 Z" fill="#06301f"></path>
<polygon points="82,48 200,82 200,94 82,60" fill="#06301f"></polygon>
<polygon points="200,82 318,48 318,60 200,94" fill="#0a4d33"></polygon>
<polygon points="200,12 318,48 200,82 82,48" fill="url(#gDark)" stroke="#b6f36b" stroke-width="2.5" stroke-linejoin="round"></polygon>
<polygon points="200,20 290,48 200,74 110,48" fill="none" stroke="#b6f36b" stroke-opacity=".25" stroke-width="1.5"></polygon>
<ellipse cx="200" cy="48" rx="10" ry="6" fill="url(#gLime)"></ellipse>
<path d="M200 48 Q268 42 312 52" fill="none" stroke="#b6f36b" stroke-width="3" stroke-linecap="round"></path>
<g class="tass"><line x1="312" y1="52" x2="312" y2="98" stroke="#b6f36b" stroke-width="3" stroke-linecap="round"></line><rect x="303" y="96" width="18" height="38" rx="6" fill="url(#gLime)"></rect></g>
</svg></div>

<div class="ly larmr"><svg viewBox="0 0 400 480">
<rect x="265" y="294" width="34" height="86" rx="17" fill="url(#gShellR)" stroke="#ffffff" stroke-opacity=".85" stroke-width="2"></rect>
<circle cx="282" cy="300" r="21" fill="url(#gGreen)" stroke="#b6f36b" stroke-width="3"></circle>
<circle cx="282" cy="394" r="24" fill="url(#gGreenR)" stroke="#b6f36b" stroke-width="3"></circle>
<ellipse cx="274" cy="384" rx="8" ry="5" fill="#ffffff" opacity=".6"></ellipse>
</svg></div>

</div></div>
<div class="float fa"><div style="display:flex;align-items:center;gap:12px"><span style="width:38px;height:38px;border-radius:12px;background:#b6f36b;color:#04281c;display:flex;align-items:center;justify-content:center"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="3"></rect><path d="M2 10h20"></path></svg></span><span style="font-weight:700;font-size:15px">Organiza tus trámites</span></div></div>
<div class="float fb"><div style="display:flex;align-items:center;gap:12px"><span style="width:38px;height:38px;border-radius:12px;background:#34d399;color:#04281c;display:flex;align-items:center;justify-content:center"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"></path><path d="M8.5 12l2.5 2.5 4.5-5"></path></svg></span><span style="font-weight:700;font-size:15px">Acceso a tu perfil</span></div></div>
<div class="float fc"><div style="display:flex;align-items:center;gap:12px"><span style="width:38px;height:38px;border-radius:12px;background:#d7ff9a;color:#04281c;display:flex;align-items:center;justify-content:center"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg></span><span style="font-weight:700;font-size:15px">Consulta en línea</span></div></div>
</div>
</div>

<h1 class="sora in2" style="margin:0;font-size:52px;line-height:1.06;font-weight:800;letter-spacing:-1.5px">Tus trámites,<br><span style="background:linear-gradient(90deg,#6ee7b7,#b6f36b);-webkit-background-clip:text;background-clip:text;color:transparent">a un solo clic.</span></h1>
</section>


<section class="emerald-panel emerald-register-panel">
  <div class="emerald-toolbar"><a href="{{ route('tienda.login') }}">← Regresar</a></div>
  <div class="gb in3">
    <div class="market-login-card account-data-card">
      <div class="market-login-heading">
        <span class="market-login-symbol"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
        <div><h1 id="marketLoginTitle" tabindex="-1">Crea tu cuenta</h1></div>
      </div>
      @include('modules.usuarios.partials.errors')
      <form method="post" action="{{ route('tienda.registro.store') }}" data-register-form data-error-fields='@json($errors->keys())' data-error-messages='@json($errors->messages())'>
        @csrf
        <div class="register-progress" data-register-progress role="group" aria-label="Progreso del registro" aria-live="polite">
          <span class="register-progress-count" data-register-progress-label aria-label="Paso 1 de 3">Paso 1 de 3</span>
          <ol class="register-progress-segments" aria-label="Etapas del registro">
            <li data-register-progress-segment="1" data-state="current" aria-current="step"><span class="register-progress-track"></span><span class="register-progress-name">Identidad</span></li>
            <li data-register-progress-segment="2" data-state="pending"><span class="register-progress-track"></span><span class="register-progress-name">Contacto</span></li>
            <li data-register-progress-segment="3" data-state="pending"><span class="register-progress-track"></span><span class="register-progress-name">Acceso</span></li>
          </ol>
        </div>
        <div class="emerald-register-fields">
          <fieldset class="register-step" data-register-step="1">
            <h2>Identidad</h2>
            <div class="form-grid">
              <div class="register-profile-fields" data-register-profile-fields>@include('modules.usuarios.partials.profile-fields')</div>
              <div class="field"><label for="account_email">Correo electrónico</label><input id="account_email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="254" required></div>
            </div>
            <p class="register-step-help">Usa los datos tal como figuran en tu documento.</p>
            <div class="register-step-actions"><button type="button" class="btn register-step-next" data-register-next>Continuar →</button></div>
          </fieldset>
          <fieldset class="register-step" data-register-step="2" hidden>
            <h2>Contacto y ubicación</h2>
            <div class="form-grid" data-register-contact-grid></div>
            <div class="register-step-actions">
              <button type="button" class="back" data-register-back>← Atrás</button>
              <button type="button" class="btn register-step-next" data-register-next>Continuar →</button>
            </div>
          </fieldset>
          <fieldset class="register-step" data-register-step="3" hidden>
            <h2>Acceso</h2>
            <div class="form-grid">
              <div class="field">
                <label for="account_password">Contraseña</label>
                <div class="register-password-control">
                  <input id="account_password" name="password" type="password" minlength="12" maxlength="128" autocomplete="new-password" required>
                  <button class="eye" type="button" data-toggle-password="account_password" aria-controls="account_password" aria-label="Mostrar contraseña" aria-pressed="false"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button>
                </div>
                <small class="password-help">Mínimo 12 caracteres</small>
                <div class="password-strength" data-password-strength aria-live="polite">
                  <span class="password-strength-bars" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                  <span data-password-strength-label>Fortaleza de contraseña</span>
                </div>
              </div>
              <div class="field">
                <label for="account_password_confirmation">Confirmar contraseña</label>
                <div class="register-password-control">
                  <input id="account_password_confirmation" name="password_confirmation" type="password" minlength="12" maxlength="128" autocomplete="new-password" required>
                  <button class="eye" type="button" data-toggle-password="account_password_confirmation" aria-controls="account_password_confirmation" aria-label="Mostrar contraseña" aria-pressed="false"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button>
                </div>
              </div>
            </div>
            <div class="register-step-actions">
              <button type="button" class="back" data-register-back>← Atrás</button>
              <button type="submit" class="btn market-login-submit">Crear cuenta</button>
            </div>
          </fieldset>
        </div>
      </form>
      <div class="market-login-register"><span>¿Ya tienes una cuenta?</span><a href="{{ route('tienda.login') }}">Inicia sesión</a></div>
    </div>
  </div>
</section></div></section><script src="{{ asset('js/undc-register.js') }}?v={{ filemtime(public_path('js/undc-register.js')) }}" defer></script>
@endsection
