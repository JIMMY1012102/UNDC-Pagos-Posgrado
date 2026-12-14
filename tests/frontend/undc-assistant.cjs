const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '../..');
const read = (file) => fs.readFileSync(path.join(root, file), 'utf8');

test('OTIA reproduce la superficie y los temas de la referencia', () => {
    const css = read('public/css/undc-assistant.css');
    const view = read('resources/views/modules/asistente/partials/assistant.blade.php');
    for (const token of ['--bg:#07130d', '--glass:rgba(255,255,255,.06)', '--a1:rgba(111,220,180,.28)', '--a2:rgba(242,193,78,.16)', 'width:400px;height:680px', 'border-radius:32px', '0 30px 70px -20px', 'otia-drift 12s', 'otia-spin 5s']) assert.ok(css.includes(token), `${token} debe conservar la referencia`);
    assert.match(css, /@media\(max-width:760px\)\{\.undc-assistant-window\{position:fixed!important;inset:0/);
    assert.ok(css.includes('@media(prefers-reduced-motion:reduce)'));
    assert.ok(css.includes('.undc-assistant-avatar-ring{animation:none!important}'));
    assert.match(view, /assets\/asistente\/otia-avatar\.webp/);
    assert.match(view, /data-assistant-reset/);
    assert.match(view, /data-assistant-autoread/);
});

test('OTIA mantiene el idioma español y alterna/recuerda el tema', () => {
    const js = read('public/js/undc-assistant.js');
    assert.match(js, /localStorage\.getItem\('undc-assistant-theme'\)/);
    assert.match(js, /localStorage\.setItem\('undc-assistant-theme'/);
    assert.match(js, /Cambiar tema claro u oscuro/);
    assert.doesNotMatch(js, /What can we solve|O que vamos resolver/);
    assert.match(js, /pendingRequest\.abort\(\)/);
});

test('reiniciar el chat conserva el contenedor de bienvenida al reemplazar grupos', () => {
    const js = read('public/js/undc-assistant.js');
    assert.match(js, /messages\.querySelectorAll\('\.undc-assistant-message\.undc-assistant-faq'\)\.forEach\(\(old\) => old\.remove\(\)\)/);
    assert.match(js, /const welcomeFaq = root\.querySelector\('\[data-assistant-faq\]'\)/);
    assert.match(js, /const showWelcomeFaq = \(\) => \{[\s\S]*?renderMenu\(welcomeFaq, node, false\)/);
});

test('las recomendaciones de conversación se muestran en tarjeta vertical y conservan navegación', () => {
    const css = read('public/css/undc-assistant.css');
    const js = read('public/js/undc-assistant.js');
    assert.match(js, /container\.className = 'undc-assistant-message undc-assistant-faq is-recommendations'/);
    assert.match(js, /container\.querySelector\('\.undc-assistant-faq-breadcrumb'\)\?\.remove\(\)/);
    assert.match(js, /Recomendaciones para ti/);
    assert.match(js, /undc-assistant-recommendation-chevron/);
    assert.match(css, /\.undc-assistant-message\.undc-assistant-faq\.is-recommendations\{display:flex;flex-direction:column/);
    assert.match(css, /\.undc-assistant-faq-options \.undc-assistant-faq-button:last-child\{border-bottom:0\}/);
    assert.match(css, /\.undc-assistant-message\.undc-assistant-faq\.is-recommendations \.undc-assistant-faq-button:focus-visible/);
    assert.match(js, /back\.dataset\.accion = 'volver'/);
    assert.match(js, /home\.dataset\.accion = 'inicio'/);
});
