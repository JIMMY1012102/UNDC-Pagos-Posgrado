import { chromium } from 'playwright';

// DIAGNÓSTICO TEMPORAL (no afirma nada, siempre termina con código 0).
// Registra la geometría real del carrusel de /tienda para localizar el origen
// del desplazamiento de la diapositiva 2. Se retira cuando se corrija la causa.
const origin = process.env.TEST_BASE_URL || 'http://127.0.0.1:8000';
const browser = await chromium.launch({ headless: true, executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH || undefined });

const snapshot = () => {
  const box = el => { if (!el) return null; const r = el.getBoundingClientRect(); return { left: +r.left.toFixed(2), width: +r.width.toFixed(2), top: +r.top.toFixed(1) }; };
  const desc = el => el ? el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + (el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\s+/).join('.') : '') : null;
  const hero = document.querySelector('[data-export-carousel]');
  const track = document.querySelector('[data-export-track]');
  const slides = [...document.querySelectorAll('[data-export-slide]')];
  const active = document.querySelector('[data-export-slide].on');
  const cs = el => getComputedStyle(el);
  const chain = [];
  for (let el = track; el; el = el.parentElement) {
    const s = cs(el);
    chain.push({ el: desc(el), scrollLeft: el.scrollLeft, overflowX: s.overflowX, position: s.position, transform: s.transform, translate: s.translate, filter: s.filter, contain: s.contain, willChange: s.willChange });
  }
  const trackStyle = cs(track), slideStyle = cs(active);
  return {
    viewportWidth: innerWidth, scrollX, docScrollLeft: document.scrollingElement.scrollLeft,
    heroRect: box(hero), trackRect: box(track), firstSlideRect: box(slides[0]), activeSlideRect: box(active),
    activeLabel: active.getAttribute('aria-label'),
    heroScrollLeft: hero.scrollLeft, trackScrollLeft: track.scrollLeft,
    trackOffsetWidth: track.offsetWidth, trackScrollWidth: track.scrollWidth, trackClientWidth: track.clientWidth,
    trackComputedWidth: trackStyle.width, trackInlineTransform: track.style.transform, trackComputedTransform: trackStyle.transform,
    trackTransition: trackStyle.transition, trackDisplay: trackStyle.display, trackPosition: trackStyle.position,
    trackOffsetParent: desc(track.offsetParent), activeSlideOffsetLeft: active.offsetLeft, activeSlideOffsetParent: desc(active.offsetParent),
    slideFlexBasis: slideStyle.flexBasis, slideMargin: slideStyle.margin, slidePadding: slideStyle.padding,
    trackParentTransform: cs(track.parentElement).transform,
    activeElement: desc(document.activeElement),
    ancestors: chain.filter(c => c.scrollLeft || c.transform !== 'none' || c.translate !== 'none' || c.filter !== 'none' || c.contain !== 'none' || c.overflowX !== 'visible'),
    heroScrollWidth: hero.scrollWidth,
    nextButton: (() => {
      const b = document.querySelector('[data-export-next]'); const r = b.getBoundingClientRect();
      const cx = r.left + r.width / 2, cy = r.top + r.height / 2;
      const hit = document.elementFromPoint(cx, cy);
      const wrap = b.parentElement, ws = cs(wrap);
      return { rect: { left: +r.left.toFixed(1), top: +r.top.toFixed(1), w: +r.width.toFixed(1), h: +r.height.toFixed(1) },
        inViewport: r.left >= 0 && r.right <= innerWidth && r.top >= 0 && r.bottom <= innerHeight,
        insideHero: r.left >= hero.getBoundingClientRect().left && r.right <= hero.getBoundingClientRect().right,
        hitAtCenter: desc(hit), hitIsButton: !!hit && (hit === b || b.contains(hit)),
        wrap: desc(wrap), wrapPosition: ws.position, wrapZ: ws.zIndex, wrapPointerEvents: ws.pointerEvents,
        pointerEvents: cs(b).pointerEvents };
    })(),
    scrollLog: (window.__scrollLog || []).slice(-8),
  };
};

const settle = async page => {
  await page.locator('[data-export-track]').evaluate(async track => {
    await Promise.all(track.getAnimations().map(a => a.finished.catch(() => {})));
  });
  await page.evaluate(() => new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r))));
};

async function run(width, variant) {
  const page = await browser.newPage({ viewport: { width, height: 800 }, reducedMotion: 'reduce' });
  const errors = [];
  page.on('pageerror', e => errors.push(String(e.message).slice(0, 160)));
  await page.addInitScript(() => {
    window.__scrollLog = [];
    const log = (fn, el, stack) => window.__scrollLog.push({ fn, el: el && el.tagName ? el.tagName.toLowerCase() + (el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\s+/)[0] : '') : String(el), stack: String(stack).split('\n').slice(2, 5).map(s => s.trim()).join(' | ') });
    for (const fn of ['scrollIntoView', 'focus', 'scrollTo', 'scrollBy', 'scroll']) {
      const original = Element.prototype[fn];
      if (!original) continue;
      Element.prototype[fn] = function (...args) { log(fn, this, new Error().stack); return original.apply(this, args); };
    }
  });
  await page.route('**/api/v1/tienda/catalogo/oficinas', route => route.fulfill({ json: { success: true, data: [{ id: 7, name: 'Posgrado de prueba' }, { id: 8, name: 'Tesorería de prueba' }] } }));
  await page.route('**/api/v1/tienda/catalogo?*', route => route.fulfill({ json: { success: true, data: [{ id: 12, name: 'Trámite de prueba', category: 'admision', category_name: 'Admisión', reference_amount: '300.00' }] } }));
  await page.goto(origin + '/tienda', { waitUntil: 'networkidle' });
  await page.locator('[data-export-track]').waitFor();
  const out = (stage, data) => console.log('DIAG ' + JSON.stringify({ width, variant, stage, ...data }));
  out('1-inicial', await page.evaluate(snapshot));
  if (variant === 'playwright-click') await page.locator('[data-export-next]').click();
  else if (variant === 'pw-scroll-only') await page.locator('[data-export-next]').scrollIntoViewIfNeeded();
  else await page.evaluate(() => document.querySelector('[data-export-next]').click());
  if (variant !== 'pw-scroll-only') await page.waitForFunction(() => document.querySelector('[data-export-slide].on')?.getAttribute('aria-label') === '2 de 5');
  out('2-tras-siguiente-inmediato', await page.evaluate(snapshot));
  await settle(page);
  out('3-transicion-terminada', await page.evaluate(snapshot));
  if (errors.length) out('errores-de-pagina', { errors });
  await page.close();
}

for (const width of [1024, 1366, 1600, 1920]) {
  for (const variant of ['playwright-click', 'pw-scroll-only', 'dom-click']) {
    try { await run(width, variant); } catch (error) { console.log('DIAG ' + JSON.stringify({ width, variant, stage: 'excepcion', message: String(error.message).slice(0, 300) })); }
  }
}
await browser.close();
