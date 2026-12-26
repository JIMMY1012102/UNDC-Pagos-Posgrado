// Pago simulado de punta a punta en el navegador: formulario, banco (3DS), confirmación y rechazo.
// Culqi y nuestra API se imitan: no se cobra nada ni se usan llaves.
import assert from 'node:assert/strict';
import { readFileSync, mkdirSync } from 'node:fs';
import { chromium } from 'playwright';

const origin = process.env.TEST_BASE_URL || 'http://127.0.0.1:8000';
const capturas = process.env.CAPTURAS_PAGO;
const codigo = 'UNDC-01TESTTESTTESTTESTTESTTEST';
const browser = await chromium.launch({ executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH });
const culqi = `window.CulqiCheckout=class{constructor(k,c){window.pagoDePrueba=this;}open(){}close(){}};`;
const banco = `window.Culqi3DS={reset(){},async generateDevice(){return 'd'},async initAuthentication(){window.bancoAbierto=true;}};`;
const plantilla = readFileSync(new URL('../../resources/views/modules/pedidos/orders.blade.php', import.meta.url), 'utf8');
const quitarVersion = t => t.replace(/\{\{--[\s\S]*?--\}\}/g, '').replace(/\{\{ asset\('([^']+)'\) \}\}/g, (_, f) => '/' + f).replace(/\?v=\{\{[^}]+\}\}/g, '').replace(/@include\([^\n]*?\]\)/g, '');
const contenido = quitarVersion(plantilla.split("@section('content')")[1].split('@endsection')[0]);
const estilos = quitarVersion(plantilla.split("@push('styles')")[1].split('@endpush')[0]);

async function abrirPedido(viewport, respuestasDelCobro) {
  const page = await browser.newPage({ viewport });
  const errores = []; page.on('pageerror', e => errores.push(e.message));
  let estado = 'pending';
  await page.goto(origin + '/tienda/carrito', { waitUntil: 'domcontentloaded' });
  const html = (await page.content()).replace(/<main\b[^>]*>[\s\S]*?<\/main>/, () => '<main class="wrap ux-main" id="contenido">' + contenido + '</main>')
    .replace('</head>', () => estilos + '</head>').replace('data-market-page="cart"', 'data-market-page="orders"').replace(/<body class="[^"]*"/, '<body class="ux-page light-mode commerce-view market-orders-view ux-orders-page"');
  await page.route('**/tienda/mis-pedidos*', r => r.fulfill({ contentType: 'text/html', body: html }));
  const pedido = () => ({ code: codigo, status: estado, currency: 'PEN', total_amount: '91.00', created_at: '2026-12-26 01:51:45', expires_at: '2026-12-27 01:51:45', paid_at: estado === 'paid' ? '2026-12-26 01:52:04' : null,
    buyer_name: 'Persona Demo', buyer_email: 'demo@example.test', payment_provider: 'culqi', payment_enabled: true, can_modify: false, items: [{ concept_name: 'Certificado de estudios', quantity: 1, total_amount: '91.00' }], history: [] });
  await page.route('**/api/v1/tienda/pedidos?*', r => r.fulfill({ json: { data: { items: [pedido()], page: 1, has_more: false } } }));
  await page.route('**/api/v1/tienda/pedidos/UNDC-*', r => r.fulfill({ json: { data: pedido() } }));
  await page.route('**/pedidos/*/pago', r => r.fulfill({ json: { data: { attempt_id: 1, checkout: { public_key: 'pk_test_x', checkout_script: '/prueba-culqi.js', three_ds_script: '/prueba-banco.js', title: 'UNDC', currency: 'PEN', amount: 9100, client: { email: 'demo@example.test' }, payment_methods: { tarjeta: true }, charge_url: '/api/prueba-cargo' } } } }));
  await page.route('**/prueba-culqi.js', r => r.fulfill({ contentType: 'text/javascript', body: culqi }));
  await page.route('**/prueba-banco.js', r => r.fulfill({ contentType: 'text/javascript', body: banco }));
  await page.route('**/api/prueba-cargo', async r => { const x = respuestasDelCobro.shift(); await new Promise(ok => setTimeout(ok, 300)); if (x.status === 200) estado = 'paid'; await r.fulfill({ status: x.status, json: x.json }); });
  await page.goto(origin + '/tienda/mis-pedidos?pedido=' + codigo, { waitUntil: 'load' });
  await page.locator('.pending-pay-button').click();
  await page.waitForFunction(() => window.pagoDePrueba);
  return { page, errores, enviarTarjeta: () => page.evaluate(() => { window.pagoDePrueba.token = { id: 'tkn_test_x' }; window.pagoDePrueba.culqi(); }) };
}
const pantalla = page => page.locator('#confirmandoPago');

for (const [nombre, viewport] of [['escritorio', { width: 1366, height: 768 }], ['celular', { width: 375, height: 667 }]]) {
  const { page, errores, enviarTarjeta } = await abrirPedido(viewport, [{ status: 202, json: { data: { action: '3ds' } } }, { status: 200, json: { data: { status: 'authorized' } } }]);
  assert.equal(await pantalla(page).isVisible(), false, 'Mientras se llena el formulario no debe taparlo');
  // Vigila que, una vez mostrada, la pantalla no desaparezca hasta el resultado.
  await page.evaluate(() => { window.parpadeos = 0; new MutationObserver(() => { if (document.getElementById('confirmandoPago').hidden && !document.querySelector('.paid-order-hero')) window.parpadeos++; }).observe(document.getElementById('confirmandoPago'), { attributes: true, attributeFilter: ['hidden'] }); });
  await enviarTarjeta();
  await pantalla(page).waitFor({ state: 'visible' });
  await page.waitForFunction(() => window.bancoAbierto);
  assert.match(await page.locator('#confirmandoPagoPaso').innerText(), /banco está verificando/);
  assert.ok(await page.evaluate(() => Number(getComputedStyle(document.getElementById('confirmandoPago')).zIndex) < 9999), 'La ventana del banco debe quedar encima');
  assert.equal(await page.evaluate(() => document.querySelector('body > main').inert), true);
  assert.equal(await page.evaluate(() => document.getElementById('confirmandoPago').scrollWidth <= innerWidth), true, 'No debe desbordar');
  assert.equal(await page.evaluate(() => [...document.querySelectorAll('.confirmando-pago-caras img')].every(i => i.complete && i.naturalWidth > 0)), true, 'El pingüino debe cargar');
  if (capturas) { mkdirSync(capturas, { recursive: true }); await page.waitForTimeout(400); await page.screenshot({ path: `${capturas}/${nombre}-esperando.png` }); }
  await page.evaluate(() => window.postMessage({ parameters3DS: { eci: '05' } }, location.origin));
  await page.locator('#confirmandoPago[data-estado="aprobado"]').waitFor();
  if (capturas) await page.screenshot({ path: `${capturas}/${nombre}-aprobado.png` });
  await page.locator('.paid-order-hero').waitFor({ state: 'visible' });
  await pantalla(page).waitFor({ state: 'hidden' });
  assert.equal(await page.evaluate(() => window.parpadeos), 0, 'La pantalla no debe ir y venir');
  assert.equal(await page.evaluate(() => document.querySelector('body > main').inert), false);
  assert.deepEqual(errores, []);
  await page.close(); console.log(`PASS pago con banco: una sola pantalla hasta aprobado (${nombre})`);
}
{
  const { page, errores, enviarTarjeta } = await abrirPedido({ width: 1366, height: 768 }, [{ status: 402, json: { message: 'Tu tarjeta no tiene fondos.', reason: 'card_declined' } }]);
  await enviarTarjeta(); await pantalla(page).waitFor({ state: 'visible' }); await pantalla(page).waitFor({ state: 'hidden' });
  assert.match(await page.locator('#orderDetailMessage').innerText(), /no tiene fondos/);
  assert.equal(await page.locator('.pending-pay-button').isEnabled(), true, 'Tras un rechazo se puede reintentar');
  assert.deepEqual(errores, []); await page.close(); console.log('PASS pago rechazado: se cierra, muestra el motivo y deja reintentar');
}
await browser.close();
