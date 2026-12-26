(() => {
  const penguin = document.querySelector('[data-login-penguin]');
  const form = document.getElementById('marketLoginForm');
  const email = document.getElementById('marketLoginEmail');
  const password = document.getElementById('marketLoginPassword');
  const eye = document.getElementById('toggleLoginPassword');
  if (!penguin || !form || !email || !password || !eye) return;

  const states = [...penguin.querySelectorAll('[data-penguin-state]')];
  const reduced = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
    || document.body.matches('.reduce-motion, .reduced-motion, .accessibility-reduced-motion, .motion-reduced, [data-reduced-motion="true"]');
  let state = 'normal';
  let blinkTimer;
  let blinkInterval;
  let stateTimer;

  function cambiarCaraDelPinguino(next) {
    state = next;
    penguin.dataset.state = next;
    states.forEach(image => image.classList.toggle('is-visible', image.dataset.penguinState === next));
  }

  function estaEscribiendoContrasena() {
    return document.activeElement === password && eye.getAttribute('aria-pressed') !== 'true';
  }

  function reiniciarParpadeo() {
    clearInterval(blinkInterval);
    clearTimeout(blinkTimer);
    blinkInterval = setInterval(() => {
      if (state !== 'normal' || estaEscribiendoContrasena()) return;
      cambiarCaraDelPinguino('eyes');
      blinkTimer = setTimeout(() => {
        if (state === 'eyes') cambiarCaraDelPinguino('normal');
      }, 160);
    }, 3800);
  }

  email.addEventListener('focus', () => {
    clearTimeout(stateTimer);
    cambiarCaraDelPinguino('normal');
    email.dispatchEvent(new Event('input'));
  });
  email.addEventListener('input', () => {
    if (state !== 'normal') return;
    const angle = Math.min(email.value.length / 4, 4);
    penguin.style.rotate = `${angle}deg`;
  });
  email.addEventListener('blur', () => { penguin.style.rotate = ''; });

  password.addEventListener('focus', () => {
    clearTimeout(stateTimer);
    cambiarCaraDelPinguino(eye.getAttribute('aria-pressed') === 'true' ? 'normal' : 'eyes');
  });
  password.addEventListener('input', () => {
    if (document.activeElement === password) cambiarCaraDelPinguino(eye.getAttribute('aria-pressed') === 'true' ? 'normal' : 'eyes');
  });
  password.addEventListener('blur', () => {
    if (state === 'eyes') cambiarCaraDelPinguino('normal');
  });
  eye.addEventListener('click', () => {
    if (document.activeElement === password) cambiarCaraDelPinguino(password.type === 'password' ? 'eyes' : 'normal');
  });

  const alert = document.querySelector('.warning[role="alert"]');
  if (alert) {
    cambiarCaraDelPinguino('sad');
    stateTimer = setTimeout(() => {
      if (state === 'sad') cambiarCaraDelPinguino('normal');
    }, 2500);
  }

  reiniciarParpadeo();

  form.addEventListener('submit', async event => {
    if (form.dataset.enhancementFailed === 'true') return;
    if (form.dataset.submitting === 'true') return;
    event.preventDefault();
    form.dataset.submitting = 'true';
    const submit = form.querySelector('[type="submit"]');
    if (submit) submit.disabled = true;
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        redirect: 'follow',
        headers: { Accept: 'text/html' },
      });
      const finalUrl = new URL(response.url || form.action, window.location.href);
      const loginPath = new URL(form.action, window.location.href).pathname;

      if (finalUrl.pathname === loginPath) {
        const html = await response.text();
        const returned = new DOMParser().parseFromString(html, 'text/html');
        const returnedAlert = returned.querySelector('.warning[role="alert"]');
        const currentAlert = form.parentElement.querySelector('.warning[role="alert"]');
        if (returnedAlert) {
          if (currentAlert) currentAlert.replaceWith(returnedAlert);
          else form.before(returnedAlert);
          cambiarCaraDelPinguino('sad');
          clearTimeout(stateTimer);
          stateTimer = setTimeout(() => {
            if (state === 'sad') cambiarCaraDelPinguino('normal');
          }, 2500);
          returnedAlert.focus?.();
        } else {
          window.location.assign(finalUrl.href);
        }
        form.dataset.submitting = 'false';
        if (submit) submit.disabled = false;
        return;
      }

      cambiarCaraDelPinguino('celebrating');
      await new Promise(resolve => setTimeout(resolve, reduced() ? 0 : 1700));
      window.location.assign(finalUrl.href);
    } catch {
      form.dataset.submitting = 'false';
      form.dataset.enhancementFailed = 'true';
      if (submit) submit.disabled = false;
      // Leave the regular form available if the enhanced request cannot run.
      form.requestSubmit();
    }
  });
})();
