document.getElementById('toggleLoginPassword').addEventListener('click', function () {
    const input = document.getElementById('marketLoginPassword');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    this.setAttribute('aria-pressed', String(show));
    this.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
});
