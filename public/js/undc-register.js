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
  function mostrarFortalezaDeContrasena(){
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
  passwordField?.addEventListener('input',mostrarFortalezaDeContrasena);
  mostrarFortalezaDeContrasena();
  allFields.forEach(field=>{
    field.dataset.registerInitiallyRequired=field.required?'true':'false';
    field.addEventListener('input',()=>{
      if(field.id==='account_password')mostrarErrorDelCampo(byName('password_confirmation'));
      if(touchedFields.has(field))mostrarErrorDelCampo(field);
    });
    field.addEventListener('change',()=>{if(touchedFields.has(field))mostrarErrorDelCampo(field);});
    field.addEventListener('focus',()=>{field.dataset.registerFocused='true';});
    field.addEventListener('blur',()=>{
      if(field.dataset.registerFocused==='true')touchedFields.add(field);
      if(touchedFields.has(field))mostrarErrorDelCampo(field);
    });
  });
  function mostrarErrorDelCampo(field,force=false){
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
  function validarPasoDelRegistro(step){
    let firstInvalid=null;
    step.querySelectorAll('input,select,textarea').forEach(field=>{
      mostrarErrorDelCampo(field,true);
      if(!field.validity.valid&&!firstInvalid)firstInvalid=field;
    });
    if(firstInvalid)firstInvalid.focus({preventScroll:true});
    return !firstInvalid;
  }
  function mostrarSiHayMasCampos(){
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
    grid.addEventListener('scroll',mostrarSiHayMasCampos,{passive:true});
  });
  window.addEventListener('resize',mostrarSiHayMasCampos);
  function mostrarPasoDelRegistro(number,moveFocus=true){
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
    mostrarSiHayMasCampos();
    if(moveFocus){
      const first=steps[number-1].querySelector('input:not([type="hidden"]),select,textarea');
      first?.focus({preventScroll:true});
    }
  }
  form.querySelectorAll('[data-register-next]').forEach((button,index)=>{
    button.addEventListener('click',()=>{
      if(validarPasoDelRegistro(steps[index]))mostrarPasoDelRegistro(index+2);
    });
  });
  form.querySelectorAll('[data-register-back]').forEach(button=>{
    button.addEventListener('click',()=>{
      const current=steps.findIndex(step=>!step.hidden);
      mostrarPasoDelRegistro(Math.max(1,current));
    });
  });
  form.addEventListener('submit',event=>{
    for(let index=0;index<steps.length;index++){
      const step=steps[index];
      step.querySelectorAll('input,select,textarea').forEach(field=>{
        field.required=field.dataset.registerInitiallyRequired==='true';
      });
      if(!validarPasoDelRegistro(step)){
        event.preventDefault();
        mostrarPasoDelRegistro(index+1);
        validarPasoDelRegistro(step);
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
  mostrarPasoDelRegistro(initialStep,false);
})();
