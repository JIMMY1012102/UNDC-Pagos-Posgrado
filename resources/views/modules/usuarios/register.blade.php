@extends('layouts.market')
@section('title', 'Crea tu cuenta · UNDC Market · Posgrado')
@section('marketPage', 'register')
@section('bodyClass', 'commerce-view market-login-view ux-access-page ux-register-page')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/undc-acceso.css') }}?v={{ filemtime(public_path('css/undc-acceso.css')) }}">
@endpush
@section('content')
<section class="screen visible ux-access" data-screen="register" aria-labelledby="marketLoginTitle">
<div class="ux-access-intro">
<p class="ux-access-eyebrow">Escuela de Posgrado</p>
<h2>Crea tu cuenta en tres pasos</h2>
<p>Registra tus datos una sola vez y úsalos en tus próximos pedidos.</p>
<ol>
<li>Identidad: tus nombres y documento.</li>
<li>Contacto: teléfono y dirección.</li>
<li>Acceso: tu contraseña.</li>
</ol>
</div>
<div class="ux-access-panel">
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
            <div class="register-step-actions"><button type="button" class="btn register-step-next" data-register-next>Continuar</button></div>
          </fieldset>
          <fieldset class="register-step" data-register-step="2" hidden>
            <h2>Contacto y ubicación</h2>
            <div class="form-grid" data-register-contact-grid></div>
            <div class="register-step-actions">
              <button type="button" class="back" data-register-back>Atrás</button>
              <button type="button" class="btn register-step-next" data-register-next>Continuar</button>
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
              <button type="button" class="back" data-register-back>Atrás</button>
              <button type="submit" class="btn market-login-submit">Crear cuenta</button>
            </div>
          </fieldset>
        </div>
      </form>
      <div class="market-login-register"><span>¿Ya tienes una cuenta?</span><a href="{{ route('tienda.login') }}">Inicia sesión</a></div>
    </div>
</div>
</section>
<script>
document.querySelectorAll('[data-toggle-password]').forEach(function(button){
  button.addEventListener('click',function(){
    const input=document.getElementById(this.dataset.togglePassword);
    const show=input.type==='password';
    input.type=show?'text':'password';
    this.setAttribute('aria-pressed',String(show));
    this.setAttribute('aria-label',show?'Ocultar contraseña':'Mostrar contraseña');
  });
});
(function(){
  const form=document.querySelector('[data-register-form]');
  if(!form)return;
  form.noValidate=true;
  const card=form.closest('.account-data-card');
  const steps=[...form.querySelectorAll('[data-register-step]')];
  const progress=form.querySelector('[data-register-progress-label]');
  const segments=form.querySelectorAll('[data-register-progress-segment]');
  const contactGrid=form.querySelector('[data-register-contact-grid]');
  const addressNames=['line_1','line_2','city','state','country'];
  const byName=name=>form.querySelector('[name="'+name+'"]');
  const phoneCountry=byName('phone_country_code');
  const phone=byName('phone');
  if(phoneCountry&&!phoneCountry.value.trim())phoneCountry.value='+51';
  if(phoneCountry&&phone){
    const phoneRow=document.createElement('div');
    phoneRow.className='register-phone-row';
    phoneRow.append(phoneCountry.closest('.field'),phone.closest('.field'));
    contactGrid.append(phoneRow);
  }
  const email=byName('email');
  if(email)contactGrid.append(email.closest('.field'));
  addressNames.forEach(name=>{
    const field=byName(name)?.closest('.field');
    if(field)contactGrid.append(field);
  });
  const allFields=[...form.querySelectorAll('input,select,textarea')];
  const touchedFields=new WeakSet();
  const passwordField=byName('password');
  const strength=card.querySelector('[data-password-strength]');
  const strengthLabel=card.querySelector('[data-password-strength-label]');
  function updatePasswordStrength(){
    if(!passwordField||!strength||!strengthLabel)return;
    const value=passwordField.value;
    let score=0;
    if(value.length>=12)score++;
    if(/[a-z]/.test(value)&&/[A-Z]/.test(value))score++;
    if(/\d/.test(value))score++;
    if(/[^A-Za-z0-9]/.test(value))score++;
    strength.dataset.level=String(score);
    strengthLabel.textContent=value.length===0?'Fortaleza de contraseña':['Por mejorar','Básica','Intermedia','Buena','Fuerte'][score];
  }
  passwordField?.addEventListener('input',updatePasswordStrength);
  updatePasswordStrength();
  allFields.forEach(field=>{
    field.dataset.registerInitiallyRequired=field.required?'true':'false';
    field.addEventListener('input',()=>{
      if(field.id==='account_password')updateFieldError(byName('password_confirmation'));
      if(touchedFields.has(field))updateFieldError(field);
    });
    field.addEventListener('change',()=>{if(touchedFields.has(field))updateFieldError(field);});
    field.addEventListener('focus',()=>{field.dataset.registerFocused='true';});
    field.addEventListener('blur',()=>{
      if(field.dataset.registerFocused==='true')touchedFields.add(field);
      if(touchedFields.has(field))updateFieldError(field);
    });
  });
  function updateFieldError(field,force=false){
    if(!field||(!force&&!touchedFields.has(field)))return;
    if(field.id==='account_password_confirmation'){
      const password=byName('password')?.value||'';
      field.setCustomValidity(field.value&&field.value!==password?'Las contraseñas no coinciden.':'');
    }
    const wrapper=field.closest('.field');
    if(!wrapper)return;
    let error=wrapper.querySelector('.field-error');
    const message=field.validity.valid?'':(
      field.validity.valueMissing?'Este campo es obligatorio.':
      field.validity.typeMismatch?'Ingresa un correo electrónico válido.':
      field.validity.tooShort?'Debe tener al menos '+field.minLength+' caracteres.':
      field.validationMessage||'Revisa este campo.'
    );
    if(message){
      if(!error){error=document.createElement('span');error.className='field-error';error.id=field.id+'-error';error.setAttribute('aria-live','polite');wrapper.append(error);}
      error.textContent=message;
      field.setAttribute('aria-invalid','true');
      field.setAttribute('aria-describedby',error.id);
    }else{
      error?.remove();
      field.removeAttribute('aria-invalid');
      field.removeAttribute('aria-describedby');
    }
  }
  function validateStep(step){
    let firstInvalid=null;
    step.querySelectorAll('input,select,textarea').forEach(field=>{
      updateFieldError(field,true);
      if(!field.validity.valid&&!firstInvalid)firstInvalid=field;
    });
    if(firstInvalid)firstInvalid.focus({preventScroll:true});
    return !firstInvalid;
  }
  function updateScrollGradient(){
    const activeStep=steps.find(step=>!step.hidden);
    card.querySelectorAll('.register-step .form-grid').forEach(grid=>{
      const isDesktop=window.innerWidth>=768;
      const isDesktopStepThree=isDesktop&&activeStep?.dataset.registerStep==='3'&&grid.closest('.register-step')===activeStep;
      const hasOverflow=!isDesktopStepThree&&grid.scrollHeight>grid.clientHeight+1;
      const atEnd=grid.scrollTop+grid.clientHeight>=grid.scrollHeight-1;
      grid.classList.toggle('has-scroll-gradient',hasOverflow&&!atEnd);
    });
  }
  card.querySelectorAll('.register-step .form-grid').forEach(grid=>{
    grid.addEventListener('scroll',updateScrollGradient,{passive:true});
  });
  window.addEventListener('resize',updateScrollGradient);
  function showStep(number,moveFocus=true){
    steps.forEach((step,index)=>{
      const active=index===number-1;
      step.hidden=!active;
      step.setAttribute('aria-hidden',String(!active));
      step.querySelectorAll('input,select,textarea').forEach(field=>{
        field.required=active&&field.dataset.registerInitiallyRequired==='true';
      });
    });
    progress.textContent='Paso '+number+' de 3';
    progress.setAttribute('aria-label','Paso '+number+' de 3');
    segments.forEach((segment,index)=>{
      const state=index<number-1?'complete':index===number-1?'current':'pending';
      segment.dataset.state=state;
      if(state==='current')segment.setAttribute('aria-current','step');
      else segment.removeAttribute('aria-current');
      segment.setAttribute('aria-label',['Identidad','Contacto','Acceso'][index]+(state==='complete'?', completado':state==='current'?', paso actual':', pendiente'));
    });
    updateScrollGradient();
    if(moveFocus){
      const first=steps[number-1].querySelector('input:not([type="hidden"]),select,textarea');
      first?.focus({preventScroll:true});
    }
  }
  form.querySelectorAll('[data-register-next]').forEach((button,index)=>{
    button.addEventListener('click',()=>{
      if(validateStep(steps[index]))showStep(index+2);
    });
  });
  form.querySelectorAll('[data-register-back]').forEach(button=>{
    button.addEventListener('click',()=>{
      const current=steps.findIndex(step=>!step.hidden);
      showStep(Math.max(1,current));
    });
  });
  form.addEventListener('submit',event=>{
    for(let index=0;index<steps.length;index++){
      const step=steps[index];
      step.querySelectorAll('input,select,textarea').forEach(field=>{
        field.required=field.dataset.registerInitiallyRequired==='true';
      });
      if(!validateStep(step)){
        event.preventDefault();
        showStep(index+1);
        validateStep(step);
        return;
      }
    }
  });
  const errorKeys=JSON.parse(form.dataset.errorFields||'[]');
  const errorMessages=JSON.parse(form.dataset.errorMessages||'{}');
  const groups=[
    ['first_names','last_names','document_type','document_number'],
    ['phone_country_code','phone','email','contact_email','line_1','line_2','city','state','country'],
    ['password','password_confirmation']
  ];
  const firstError=errorKeys[0];
  const firstErrorStep=groups.findIndex(group=>group.includes(firstError));
  const initialStep=firstErrorStep<0?1:firstErrorStep+1;
  errorKeys.forEach(key=>{
    const field=byName(key);
    const message=errorMessages[key]?.[0];
    if(field&&message){
      const wrapper=field.closest('.field');
      if(wrapper){
        let error=wrapper.querySelector('.field-error');
        if(!error){error=document.createElement('span');error.className='field-error';error.id=field.id+'-error';wrapper.append(error);}
        error.textContent=message;
        field.setAttribute('aria-invalid','true');
        field.setAttribute('aria-describedby',error.id);
      }
    }
  });
  showStep(initialStep,false);
})();
</script>
@endsection
