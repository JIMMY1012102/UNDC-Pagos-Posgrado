import { chromium } from 'playwright';
import assert from 'node:assert/strict';
import {mkdirSync, readFileSync} from 'node:fs';

const origin = process.env.TEST_BASE_URL || 'http://127.0.0.1:8000';
const browser = await chromium.launch({ headless: true, executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH || undefined });
const routes = ['/tienda', '/tienda/catalogo', '/tienda/carrito', '/tienda/login'];
const contrastFindings = [], targetFindings = [];
let failures = 0;

async function openPage(viewport, route) {
  const page = await browser.newPage({ viewport, reducedMotion: 'reduce' });
  await page.route('**/api/v1/tienda/catalogo/oficinas', r => r.fulfill({ json: { success: true, data: [{id:7,name:'Oficina QA'},{id:8,name:'Tesorería QA'}] } }));
  await page.route('**/api/v1/tienda/catalogo?*', r => r.fulfill({ json: { success: true, data: [{id:12,name:'Trámite QA',category:'admision',category_name:'Admisión',reference_amount:'300.00'}] } }));
  const response = await page.goto(origin + route, { waitUntil: 'domcontentloaded' });
  assert.equal(response?.status(), 200, route + ' debe responder HTTP 200');
  await page.locator('body').waitFor();
  await page.evaluate(() => document.fonts.ready);
  return page;
}
async function checkLayout(page, label) {
  const result = await page.evaluate(() => ({ viewport:innerWidth, scroll:document.documentElement.scrollWidth }));
  assert.ok(result.scroll <= result.viewport + 2, label + ' no debe desbordarse: ' + JSON.stringify(result));
}
async function auditTargets(page, label) {
  const findings = await page.evaluate(() => [...document.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[role="button"],[role="link"]')]
    .filter(el => { const r=el.getBoundingClientRect(),s=getComputedStyle(el);return r.width>0&&r.height>0&&s.display!=='none'&&s.visibility!=='hidden'; })
    .map(el => { const r=el.getBoundingClientRect();return {name:(el.getAttribute('aria-label')||el.innerText||el.tagName).trim().replace(/\s+/g,' ').slice(0,60),selector:el.id?'#'+el.id:el.tagName.toLowerCase(),width:Math.round(r.width*10)/10,height:Math.round(r.height*10)/10}; }));
  const small = findings.filter(x => x.width < 24 || x.height < 24);
  if (small.length) targetFindings.push({page:label,controls:small});
  console.log('AUDIT target-size ' + label + ': ' + findings.length + ' targets; ' + small.length + ' below 24px (review spacing/exceptions)');
}
async function auditContrast(page, label) {
  const findings = await page.evaluate(() => {
    const rgb = v => { const m=v.match(/^rgba?\((.*)\)$/); if(!m)return null;return m[1].split(',').slice(0,3).map(x=>parseFloat(x.trim())/255); };
    const lum = c => c.map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4).reduce((s,v,i)=>s+v*[.2126,.7152,.0722][i],0);
    const selectors=['body','.portada-header','.portada-nav a','.portada-hero h1','.portada-hero h2','.portada-hero p','.catalog-results-heading','.catalog-product-name','.catalog-product-price','.market-login-heading h1','.undc-footer-info'];
    return selectors.flatMap(selector => { const el=document.querySelector(selector);if(!el)return[];const s=getComputedStyle(el),fg=rgb(s.color);let bg=null,n=el;
      while(n&&!bg){const v=getComputedStyle(n).backgroundColor;if(v!=='rgba(0, 0, 0, 0)'&&v!=='transparent')bg=rgb(v);n=n.parentElement;}
      if(!fg||!bg)return[];const large=parseFloat(s.fontSize)>=24||(parseFloat(s.fontSize)>=18.66&&Number(s.fontWeight)>=700);
      const a=lum(fg),b=lum(bg),ratio=(Math.max(a,b)+.05)/(Math.min(a,b)+.05),r=el.getBoundingClientRect();
      return [{selector,ratio:Math.round(ratio*100)/100,required:large?3:4.5,pass:ratio>=(large?3:4.5),visible:r.width>0&&r.height>0}]; });
  });
  const bad=findings.filter(x=>x.visible&&!x.pass);if(bad.length)contrastFindings.push({page:label,findings:bad});
  console.log('AUDIT contrast ' + label + ': ' + findings.map(x=>x.selector+'='+x.ratio+':1').join(', '));
}
async function auditTextSpacing(page,label) {
  await page.addStyleTag({content:'*,*::before,*::after{line-height:1.5!important;letter-spacing:.12em!important;word-spacing:.16em!important}p{margin-bottom:2em!important}'});
  await checkLayout(page,label+' WCAG 1.4.12');
  const clipped=await page.evaluate(()=>[...document.querySelectorAll('main h1,main h2,main h3,main p,main a,main button,header a,header button')]
    .filter(el=>{const r=el.getBoundingClientRect(),s=getComputedStyle(el);return r.width>0&&r.height>0&&s.display!=='none'&&s.visibility!=='hidden'&&el.scrollWidth>el.clientWidth+2&&s.overflow!=='visible';})
    .map(el=>({text:el.innerText.trim().slice(0,60),scroll:el.scrollWidth,client:el.clientWidth})));
  assert.deepEqual(clipped,[],label+' no debe recortar texto con espaciado WCAG: '+JSON.stringify(clipped));
  console.log('PASS text-spacing '+label);
}

// Capturas de página completa de cada vista en 3 tamaños (artefacto capturas-responsive).
// Mismos datos de prueba y mismas respuestas simuladas que tests/browser/storefront.mjs.
async function captureResponsive() {
  const dir = 'artifacts/capturas-responsive';
  mkdirSync(dir, { recursive: true });
  const sizes = [{ width: 375, height: 812 }, { width: 768, height: 1024 }, { width: 1366, height: 768 }];
  const profile = { first_names:'Ana', last_names:'Torres', document_type:'DNI', document_number:'12345678', contact_email:'ana@example.test' };
  const items = [
    { id:1, catalog_item_id:12, name:'DERECHO DE MATRICULA MAESTRIA', quantity:1, reference_amount:'300.00' },
    { id:2, catalog_item_id:13, name:'RECARGO POR MATRICULA EXTEMPORANEA DOCTORADO', quantity:1, reference_amount:'60.00' },
    { id:3, catalog_item_id:14, name:'RECARGO POR MATRICULA EXTEMPORANEA MAESTRIA', quantity:1, reference_amount:'60.00' },
  ];
  const reviewCart = { id:7, items_count:3, items };
  const order = { code:'UNDC-01ABCDEFGHIJKLMNOPQRSTUVWX', status:'pending', currency:'PEN', total_amount:'420.00', created_at:'2026-11-13 12:00:00', expires_at:'2026-11-14 12:00:00', paid_at:null, can_modify:true, buyer_name:'Ana Torres', buyer_email:'ana@example.test', payment_enabled:false,
    items: items.map(i => ({ concept_name:i.name, concept_code:'TEST', quantity:i.quantity, unit_amount:i.reference_amount, total_amount:i.reference_amount })),
    history:[{ to_status:'pending', reason:'Pedido generado con importes oficiales verificados.', occurred_at:'2026-11-13 12:00:00' }] };
  // Una sola oficina: el catálogo la autoselecciona y carga los trámites sin interacción.
  const catalogMocks = async page => {
    await page.route('**/api/v1/tienda/catalogo/oficinas', r => r.fulfill({ json:{ success:true, data:[{ id:7, name:'Posgrado de prueba' }] } }));
    await page.route('**/api/v1/tienda/catalogo?*', r => r.fulfill({ json:{ success:true, data:[
      { id:12, name:'Examen de prueba', category:'admision', category_name:'Admisión', reference_amount:'300.00' },
      { id:13, name:'Biblioteca de prueba', category:'servicios_administrativos', category_name:'Servicios administrativos', reference_amount:'10.00' }] } }));
  };
  const authMocks = async page => {
    await page.route('**/api/v1/acceso/estado', r => r.fulfill({ json:{ data:{ profile_complete:true } } }));
    await page.route('**/api/v1/acceso/perfil', r => r.fulfill({ json:{ data:profile } }));
    await page.route('**/api/v1/tienda/precompra/resumen', r => r.fulfill({ json:{ data:{ cart:reviewCart, profile, profile_complete:true, next_step:'review' } } }));
  };
  const orderMocks = async page => {
    await page.route('**/api/v1/tienda/pedidos/cotizar', r => r.fulfill({ json:{ data:{ items:items.map(i => ({ name:i.name, quantity:i.quantity, total_amount:i.reference_amount })), total_amount:'420.00' } } }));
    await page.route('**/api/v1/tienda/pedidos', r => r.fulfill({ json:{ data: r.request().method() === 'POST' ? order : { items:[order], page:1, has_more:false } } }));
    await page.route('**/api/v1/tienda/pedidos?*', r => r.fulfill({ json:{ data:{ items:[order], page:1, has_more:false } } }));
    await page.route('**/api/v1/tienda/pedidos/UNDC-*', r => r.fulfill({ json:{ data:order } }));
  };
  const shot = async (page, view, size) => {
    await page.evaluate(() => document.fonts.ready);
    await page.waitForTimeout(250);
    const overflow = await page.evaluate(() => ({ scrollWidth:document.documentElement.scrollWidth, innerWidth:innerWidth }));
    if (overflow.scrollWidth > overflow.innerWidth) console.warn('WARN desborde horizontal ' + view + '-' + size.width + ': scrollWidth=' + overflow.scrollWidth + ' > innerWidth=' + overflow.innerWidth);
    await page.screenshot({ path: dir + '/' + view + '-' + size.width + '.png', fullPage:true });
    console.log('CAPTURA ' + view + '-' + size.width + '.png');
  };
  const run = async (view, size, fn) => {
    const page = await browser.newPage({ viewport:size, reducedMotion:'reduce' });
    try { await fn(page); await shot(page, view, size); }
    catch (error) { console.warn('WARN captura fallida ' + view + '-' + size.width + ': ' + String(error.message).split('\n')[0]); }
    finally { await page.close(); }
  };
  for (const size of sizes) {
    await run('inicio', size, async page => { await catalogMocks(page); await page.goto(origin + '/tienda', { waitUntil:'networkidle' }); await page.locator('.portada-hero').waitFor(); });
    await run('catalogo', size, async page => { await catalogMocks(page); await page.goto(origin + '/tienda/catalogo', { waitUntil:'domcontentloaded' }); await page.locator('.catalog-product').first().waitFor(); });
    await run('catalogo-con-carrito', size, async page => {
      await catalogMocks(page);
      await page.addInitScript(() => sessionStorage.setItem('undc_cart_token', 'token-qa'));
      await page.route('**/api/v1/tienda/carritos/actual', r => r.fulfill({ json:{ data:{ id:7, items_count:1, items:[items[0]] } } }));
      await page.goto(origin + '/tienda/catalogo', { waitUntil:'domcontentloaded' });
      await page.locator('.catalog-product.is-in-cart').first().waitFor();
    });
    await run('carrito-vacio', size, async page => { await page.goto(origin + '/tienda/carrito', { waitUntil:'domcontentloaded' }); await page.locator('#sideContinue').waitFor({ state:'attached' }); });
    // Carrito, datos del comprador y revisión comparten sesión simulada y estado.
    const page = await browser.newPage({ viewport:size, reducedMotion:'reduce' });
    try {
      await authMocks(page);
      await page.route('**/api/v1/tienda/pedidos/cotizar', r => r.fulfill({ status:422, json:{ message:'Uno o más conceptos requieren una tarifa vigente aprobada o la tarifa encontrada no es válida. No se generó el pedido.' } }));
      await page.goto(origin + '/tienda/carrito', { waitUntil:'domcontentloaded' });
      await page.waitForFunction(() => document.getElementById('cartSummaryCount').textContent === '3');
      await shot(page, 'carrito-con-conceptos', size);
      await page.locator('#sideContinue').click();
      await page.locator('#paymentPreviewTitle').waitFor({ state:'visible' });
      await page.waitForFunction(() => document.getElementById('orderQuoteMessage').textContent.includes('No se generó'));
      await shot(page, 'carrito-revision', size);
      await page.locator('#editPaymentBuyer').click();
      await page.locator('#firstNames').waitFor({ state:'visible' });
      await shot(page, 'carrito-datos-comprador', size);
    } catch (error) { console.warn('WARN capturas de carrito fallidas ' + size.width + ': ' + String(error.message).split('\n')[0]); }
    finally { await page.close(); }
    await run('login', size, async page => { await page.goto(origin + '/tienda/login', { waitUntil:'domcontentloaded' }); await page.locator('#marketLoginTitle').waitFor(); });
    // Registro: tres pasos del formulario real, mismos datos que storefront.mjs.
    const reg = await browser.newPage({ viewport:size, reducedMotion:'reduce' });
    try {
      await reg.goto(origin + '/tienda/registro', { waitUntil:'domcontentloaded' });
      await reg.locator('[data-register-step="1"]').waitFor({ state:'visible' });
      await shot(reg, 'registro-paso1', size);
      await reg.locator('#account_first_names').fill('Usuario QA');
      await reg.locator('#account_last_names').fill('Prueba');
      await reg.locator('#account_document_number').fill('12345678');
      await reg.locator('[data-register-step="1"] [data-register-next]').click();
      await reg.locator('#account_email').waitFor({ state:'visible' });
      await shot(reg, 'registro-paso2', size);
      await reg.locator('#account_email').fill('qa@example.test');
      await reg.locator('[data-register-step="2"] [data-register-next]').click();
      await reg.locator('#account_password').waitFor({ state:'visible' });
      await shot(reg, 'registro-paso3', size);
    } catch (error) { console.warn('WARN capturas de registro fallidas ' + size.width + ': ' + String(error.message).split('\n')[0]); }
    finally { await reg.close(); }
    // Perfil: ruta con sesión; se reutiliza el layout del registro como en storefront.mjs.
    await run('perfil', size, async page => {
      await page.goto(origin + '/tienda/registro', { waitUntil:'domcontentloaded' });
      await page.locator('.account-data-card').waitFor();
      await page.evaluate(() => {
        const card = document.querySelector('.account-data-card');
        const heading = card.querySelector('.market-login-heading h1');
        heading.textContent = 'PERFIL DEL COMPRADOR';
        const form = card.querySelector('form');
        form.querySelectorAll('input[type="password"]').forEach(input => input.closest('.field')?.remove());
        const email = form.querySelector('#account_email'); email.readOnly = true; email.value = 'qa@example.test';
        form.querySelector('button[type="submit"]').textContent = 'Guardar perfil →';
      });
    });
    // Mis pedidos: ruta con sesión; se sirve el contenido real de orders.blade.php sobre el shell del carrito.
    const ord = await browser.newPage({ viewport:size, reducedMotion:'reduce' });
    try {
      await authMocks(ord); await orderMocks(ord);
      await ord.goto(origin + '/tienda/carrito', { waitUntil:'domcontentloaded' });
      const template = readFileSync(new URL('../../resources/views/modules/pedidos/orders.blade.php', import.meta.url), 'utf8');
      const content = template.split("@section('content')")[1].split('@endsection')[0].replace(/\{\{ asset\('([^']+)'\) \}\}/g, (_, f) => '/' + f).replace(/\?v=\{\{[^}]+\}\}/g, '');
      const shell = (await ord.content()).replace(/<main\b[^>]*>[\s\S]*?<\/main>/, '<main class="wrap" id="catalogo">' + content + '</main>').replace('data-market-page="cart"', 'data-market-page="orders"').replace(/<body class="[^"]*"/, '<body class="commerce-view market-cart-view market-orders-view ux-orders-page ux-page light-mode"');
      await ord.route('**/tienda/mis-pedidos*', r => r.fulfill({ contentType:'text/html', body:shell }));
      await ord.goto(origin + '/tienda/mis-pedidos', { waitUntil:'domcontentloaded' });
      await ord.locator('#ordersList .orders-table-row').waitFor();
      await shot(ord, 'mis-pedidos-lista', size);
      await ord.getByRole('link', { name:'Ver detalle', exact:true }).click();
      await ord.locator('#orderDetailPanel').waitFor({ state:'visible' });
      await shot(ord, 'mis-pedidos-detalle', size);
    } catch (error) { console.warn('WARN capturas de mis-pedidos fallidas ' + size.width + ': ' + String(error.message).split('\n')[0]); }
    finally { await ord.close(); }
  }
}

try {
  for (const v of [{width:390,height:844,name:'portrait-mobile'},{width:844,height:390,name:'landscape-mobile'},{width:640,height:900,name:'zoom-200-effective-640px'}]) {
    for (const route of ['/tienda','/tienda/catalogo']) {
      const page=await openPage(v,route),label=v.name+' '+route;
      await checkLayout(page,label);await auditTargets(page,label);
      if(route==='/tienda/catalogo')await auditTextSpacing(page,label);
      await page.close();
    }
  }
  const nav=[];
  for(const route of routes){
    const page=await openPage({width:1440,height:900},route);
    const links=await page.locator('.portada-header').evaluate(el=>[...el.querySelectorAll('a[href]')].filter(a=>{const r=a.getBoundingClientRect(),s=getComputedStyle(a);return r.width>0&&r.height>0&&s.display!=='none'&&s.visibility!=='hidden';}).map(a=>({href:a.getAttribute('href'),text:a.innerText.trim().replace(/\s+/g,' ')}))).catch(()=>[]);
    nav.push({route,links});await auditTargets(page,'desktop '+route);await auditContrast(page,route);await page.close();
  }
  // WCAG 2.2 SC 3.2.3 exige mantener el orden relativo de los mecanismos
  // de navegación repetidos. Un mismo destino puede aparecer más de una vez
  // (por ejemplo, marca y enlace "Inicio"); esa repetición no crea otro destino.
  const populated=nav.filter(x=>x.links.length);
  if(populated.length>1){
    const uniqueInOrder=links=>[...new Set(links.map(link=>link.href))];
    const hrefSets=populated.map(x=>new Set(uniqueInOrder(x.links)));
    const shared=uniqueInOrder(populated[0].links).filter(href=>hrefSets.every(set=>set.has(href)));
    const ordered=populated.map(x=>uniqueInOrder(x.links).filter(href=>shared.includes(href)));
    const expected=JSON.stringify(ordered[0]);
    for(let i=1;i<ordered.length;i++){
      assert.equal(JSON.stringify(ordered[i]),expected,
        'El orden relativo de navegación compartida cambia en '+populated[i].route+
        ': '+JSON.stringify({shared,expected:ordered[0],actual:ordered[i]}));
    }
  }
  console.log('AUDIT SUMMARY contrast='+JSON.stringify(contrastFindings));
  console.log('AUDIT SUMMARY target-size='+JSON.stringify(targetFindings));
  console.log('NOTE 1.4.4: 640 CSS px es una aproximación reproducible al zoom 200%; confirmar el zoom real manualmente.');
} catch(error){failures++;console.error('FAIL accessibility visual audit: '+error.stack);}
try{await captureResponsive();}catch(error){console.warn('WARN capturas responsive: '+error.message);}
finally{await browser.close();}
if(failures)process.exit(1);
