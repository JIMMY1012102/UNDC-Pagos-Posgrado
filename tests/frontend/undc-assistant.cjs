const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '../..');
const read = (file) => fs.readFileSync(path.join(root, file), 'utf8');

test('T116: la mascota es el lanzador accesible ; portada con pingüino grande y sin asistente en login', () => {
    const css = read('public/css/undc-assistant.css');
    const portada = read('public/css/undc-portada.css');
    const view = read('resources/views/modules/asistente/partials/assistant.blade.php');
    const js = read('public/js/undc-assistant.js');
    assert.match(view, /<button class="undc-assistant-launcher"[^>]*aria-label="Abrir asistente de ayuda"[^>]*aria-expanded="false"/);
    assert.match(view, /assets\/portada\/otia-pinguino-160\.webp/);
    assert.match(view, /class="portada-otia-pinguino"[^>]*aria-hidden="true"/);
    assert.match(css, /width:80px!important;min-width:80px!important;height:86px!important[^}]*background:transparent!important/);
    assert.match(css, /@media\(max-width:600px\)\{\.undc-assistant-launcher\{width:56px!important/);
    assert.match(css, /body\.market-login-view \.undc-assistant\{display:none!important\}/);
    assert.match(css, /body\.market-reference-home \.undc-assistant-launcher::after\{content:"¿Necesitas ayuda\?/);
    assert.match(css, /body\.market-reference-home \.portada-otia-pinguino\{display:block\}/);
    assert.match(portada, /market-reference-home \.undc-assistant \.undc-assistant-launcher::after \{ content: none; \}/);
    assert.match(js, /launcher\.addEventListener\('click', \(\) => setOpen\(panel\.hidden\)\)/);
});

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
    assert.match(js, /const isRoot = node\.nivel === 0/);
    assert.match(js, /'undc-assistant-message undc-assistant-faq ' \+ \(isRoot \? 'is-topics' : 'is-recommendations'\)/);
    assert.match(js, /container\.querySelector\('\.undc-assistant-faq-breadcrumb'\)\?\.remove\(\)/);
    assert.match(js, /Recomendaciones para ti/);
    assert.match(js, /undc-assistant-recommendations-card/);
    assert.match(js, /undc-assistant-recommendation-chevron/);
    assert.match(css, /\.undc-assistant-recommendations-card\{display:flex;flex-direction:column/);
    assert.match(css, /\.undc-assistant-recommendations-card \.undc-assistant-faq-button:last-child\{border-bottom:0\}/);
    assert.match(css, /\.undc-assistant-recommendations-card \.undc-assistant-faq-button:focus-visible/);
    assert.match(js, /back\.dataset\.accion = 'volver'/);
    assert.match(js, /home\.dataset\.accion = 'inicio'/);
});

test('T111c: CSS del menú guiado en un solo bloque, sin scroll horizontal ni !important de más', () => {
    const css = read('public/css/undc-assistant.css');
    const faqRules = css.split('\n').filter((line) => /\.undc-assistant-faq|recommendations-card/.test(line) && !line.startsWith('@') && !line.startsWith('/*'));
    assert.equal(css.split('T111c: menú guiado').length, 2, 'un único bloque T111c');
    // Cada selector base se define una sola vez.
    for (const selector of ['.undc-assistant-faq-button{', '.undc-assistant-faq-options{', '.undc-assistant-faq-breadcrumb{', '.undc-assistant-faq-icon{', '.undc-assistant-faq-button.is-topic{']) {
        assert.equal(css.split('\n').filter((line) => line.startsWith(selector)).length, 1, selector);
    }
    const block = css.slice(css.indexOf('T111c: menú guiado'));
    assert.doesNotMatch(block, /overflow-x:\s*auto|overflow-y:\s*hidden|flex-direction:row|flex-wrap:nowrap/);
    assert.equal((block.match(/!important/g) || []).length, 4, '!important solo en movimiento reducido');
    assert.match(block, /\.undc-assistant-faq\[data-nivel="0"\]>\.undc-assistant-faq-options\{display:grid;grid-template-columns:repeat\(2,minmax\(0,1fr\)\)\}/);
    assert.match(block, /\.undc-assistant-faq-options\{display:flex;flex-direction:column/);
    assert.match(block, /\.undc-assistant-faq>\.is-navigation\{[^}]*min-height:44px[^}]*border-radius:999px/);
    assert.ok(faqRules.length > 10);
});
