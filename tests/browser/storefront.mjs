import { chromium } from 'playwright';
import assert from 'node:assert/strict';
import {readFileSync, mkdirSync} from 'node:fs';

// Browser smoke test of the current three-page frontend.
// Backend + MariaDB journey is independently tested in PHP CI.
const origin = process.env.TEST_BASE_URL || 'http://127.0.0.1:8000';
const browser = await chromium.launch({ headless: true, executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH || undefined });
let failures = 0;

// En pantallas chicas el botón de accesibilidad está dentro del menú ☰.
async function openAccessibilityPanel(page) {
  const headerButton = page.locator('#accessibilityHeaderButton');
  if (await headerButton.isVisible()) {
    await headerButton.click();
  } else {
    await page.locator('[data-portada-menu-toggle]').click();
    await page.locator('.portada-a11y-row').click();
  }
  await page.locator('#accessibilityPanel').waitFor({ state: 'visible' });
}

// El fondo del carrito lleva un adorno recortado que infla scrollWidth sin que la página se mueva.
// Se comprueba lo que nota la persona: que la rueda no la desplace a los lados y que nada quede fuera.
async function hasHorizontalOverflow(page) {
  const { width, height } = page.viewportSize();
  await page.mouse.move(width / 2, height / 2);
  await page.mouse.wheel(400, 0);
  await page.waitForTimeout(300);
  return page.evaluate(() => {
    const limit = document.documentElement.clientWidth;
    const outside = [...document.querySelectorAll('main h1,main h2,main p,main a,main button,main input')].some(el => {
      const rect = el.getBoundingClientRect();
      return rect.width > 0 && rect.height > 0 && getComputedStyle(el).visibility !== 'hidden'
        && !el.closest('.orders-table-wrap') && (rect.right > limit + 2 || rect.left < -2);
    });
    return scrollX > 2 || outside;
  });
}

async function scenario(viewport, name) {
  const page = await browser.newPage({ viewport, reducedMotion: 'reduce' });
  const exceptions = [];
  page.on('pageerror', (error) => exceptions.push(error.message));

  const mobile = viewport.width <= 940;
  async function selectCategory(category) {
    await page.locator(`#storeCategoryChips [data-category-nav="${category}"]`).click();
  }

  try {
    // Deterministic publications keep navigation checks independent of DB setup.
    await page.route('**/api/v1/tienda/catalogo/oficinas', route => route.fulfill({ json: {
      success: true, data: [{ id: 7, name: 'Posgrado de prueba' }],
    } }));
    await page.route('**/api/v1/tienda/catalogo?*', route => route.fulfill({ json: {
      success: true, data: [
        { id: 12, code: '6.15', name: 'Examen de prueba', category: 'admision', category_name: 'Admisión', reference_amount: '300.00', checkout_enabled: true, description: 'Descripción completa del examen de prueba.', image_url: '/assets/catalogo/fotografias/carne-biblioteca-posgrado.webp' },
        { id: 13, code: '6.2', name: 'Biblioteca de prueba', category: 'servicios_administrativos', category_name: 'Servicios administrativos', reference_amount: '10.00' },
        { id: 14, code: '6.16', name: 'Otro examen de prueba con un nombre más largo', category: 'admision', category_name: 'Admisión', reference_amount: '30.00', description: 'Descripción breve para comprobar la alineación inferior.' },
      ],
    } }));
    const catalog = await page.goto(origin + '/tienda/catalogo', { waitUntil: 'domcontentloaded' });
    assert.equal(catalog?.status(), 200, 'El catálogo debe responder HTTP 200');
    await page.locator('#catalogResultsTitle').waitFor();
    assert.equal(await page.locator('#tusneTitle').count(), 0, 'El título Nuestros trámites se eliminó del catálogo');
    assert.equal(await page.locator('#tusneCatalog').getAttribute('aria-labelledby'), 'catalogResultsTitle');
    assert.equal(await page.locator('link[href*="css/undc-tienda.css"]').count(), 1);
    assert.equal(await page.locator('script[src*="js/undc-tienda.js"]').count(), 1);

    const skipLink = page.locator('body > .ux-skip');
    assert.equal(await skipLink.count(), 1, 'El enlace para saltar al contenido debe preceder a los controles flotantes');
    const firstFocusable = await page.locator('body').evaluate(el => {
      const candidates = [...el.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])')];
      return candidates.find(node => node.getClientRects().length && getComputedStyle(node).visibility !== 'hidden')?.className || '';
    });
    assert.match(String(firstFocusable), /ux-skip/, 'El primer control por teclado debe ser Saltar al contenido');
    assert.equal(await page.locator('.catalog-support[aria-hidden="true"]').count(), 0,
      'Los controles auxiliares no pueden quedar enfocados dentro de aria-hidden');
    const floatingA11y = page.locator('#accessibilityHeaderButton');
    if (!mobile) {
      const a11yBox = await floatingA11y.boundingBox();
      assert.ok(a11yBox.y < 100, 'Accesibilidad debe estar en la cabecera');
    }
    assert.equal(await page.locator('.utility-controls [data-accessibility-toggle]').count(), 0);
    await openAccessibilityPanel(page);
    assert.equal(await page.locator('#accessibilityPanel').isVisible(), true);
    await page.keyboard.press('Escape');
    assert.equal(await page.locator('#accessibilityPanel').isVisible(), false);
    const focusTarget = mobile ? page.locator('[data-portada-menu-toggle]') : floatingA11y;
    assert.equal(await focusTarget.evaluate(el => el === document.activeElement), true,
      'Al cerrar el panel el foco vuelve a un control visible de la cabecera');

    assert.equal(await page.locator('#marketHome, #hero').count(), 0, 'Inicio y catálogo son pantallas separadas');
    await page.waitForFunction(() => document.querySelector('#tusneResults').textContent.includes('Examen de prueba'));
    await page.waitForFunction(() => document.querySelectorAll('#storeCategoryChips [data-category-nav]').length >= 3,
      'La navegación debe construirse con las categorías devueltas por el API');
    assert.deepEqual(
      await page.locator('#storeCategoryChips [data-category-nav]').evaluateAll(links => links.map(link => link.dataset.categoryNav)),
      ['all', 'admision', 'servicios_administrativos'],
      'La navegación debe exponer únicamente las categorías reales del catálogo de prueba'
    );
    await selectCategory('servicios_administrativos');
    assert.match(await page.locator('#tusneResults').innerText(), /Biblioteca de prueba/);
    await page.waitForFunction(() => {
      // Al elegir una categoría quedan a la vista sus botones y el título, bajo la cabecera fija.
      const header = document.querySelector('.portada-header').getBoundingClientRect();
      const chips = document.querySelector('#storeCategoryChips').getBoundingClientRect();
      const results = document.querySelector('.catalog-results-heading').getBoundingClientRect();
      return Math.abs(chips.top - header.bottom - 12) < 3 && results.top >= chips.bottom && results.bottom < innerHeight;
    });

    assert.doesNotMatch(await page.locator('#tusneResults').innerText(), /Examen de prueba/);
    assert.equal(await page.locator('#storeCategoryChips [data-category-nav="tesis_grados"]').count(), 0,
      'No se deben inventar categorías ausentes del catálogo');
    await selectCategory('all');
    // «Todos» sube con desplazamiento suave: se espera a que termine antes de medir las tarjetas.
    await page.waitForFunction(() => scrollY === 0);
    assert.match(await page.locator('#tusneResults').innerText(), /Examen de prueba/);
    assert.equal(await page.locator('#catalogFilters, [data-category-filter]').count(), 0, 'Solo debe existir el menú superior de categorías');
    const product = page.locator('.catalog-product').first();
    assert.equal(await product.locator('img').count(), 1);
    assert.equal(await product.locator('.catalog-product-image img').getAttribute('src'), '/assets/catalogo/fotografias/carne-biblioteca-posgrado.webp',
      'La tarjeta muestra la foto publicada del trámite');
    assert.doesNotMatch(await product.locator('.catalog-product-image img').getAttribute('src'), /\/storage\/catalogo\//);
    assert.equal(await product.locator('.catalog-product-name').innerText(), 'Examen de prueba');
    assert.equal(await product.locator('.catalog-product-description').innerText(), 'Información oficial del proceso de admisión.');
    assert.equal(await product.locator('.catalog-product-more').innerText(), 'Ver más →');
    assert.equal(await product.locator('.catalog-product-link').getAttribute('aria-label'), 'Ver más sobre Examen de prueba');
    assert.equal(await product.locator('.catalog-product-link button').count(), 0, 'El control de detalle no contiene botones anidados');
    assert.equal(await product.locator('.store-card-category, .store-card-code').count(), 0,
      'La tarjeta compacta omite categoría y código');
    assert.equal((await product.locator('.catalog-product-price').innerText()).replace(/\s+/g,' '), 'S/ 300.00');
    assert.equal(await product.locator('.category-tag, .concept-description, .concept-actions, [data-catalog-cart]').count(), 0);
    // Todas las medidas se toman en el mismo instante y con el puntero fuera de las tarjetas (tienen efecto al pasar encima).
    await page.mouse.move(0, 0);
    await page.waitForFunction(() => document.getAnimations().every(a => a.playState !== 'running' || a.effect.getTiming().iterations === Infinity));
    const { imageBox, titleBox, priceBox, cardBox, peerBox, bottomBox, peerBottomBox } = await page.evaluate(() => {
      const [card, peer] = document.querySelector('.category-result-group').querySelectorAll('.catalog-product');
      const box = el => { const { x, y, width, height } = el.getBoundingClientRect(); return { x, y, width, height }; };
      return {
        imageBox: box(card.querySelector('.catalog-product-image')), titleBox: box(card.querySelector('.catalog-product-name')),
        priceBox: box(card.querySelector('.catalog-product-price')), cardBox: box(card), peerBox: box(peer),
        bottomBox: box(card.querySelector('.store-card-bottom')), peerBottomBox: box(peer.querySelector('.store-card-bottom')),
      };
    });
    assert.ok(imageBox.y + imageBox.height <= titleBox.y, 'La imagen debe ir encima del nombre');
    assert.ok(titleBox.y - (imageBox.y + imageBox.height) >= 15, 'Debe haber unos 16 px entre la foto y el nombre');
    assert.ok(titleBox.y + titleBox.height <= priceBox.y, 'El precio debe ir debajo del nombre');
    if (viewport.width > 560) {
      assert.ok(Math.abs(cardBox.height - peerBox.height) < 1, 'Las tarjetas de la fila deben tener igual altura');
      assert.ok(Math.abs(bottomBox.y - peerBottomBox.y) < 1, 'Precio y botón deben quedar alineados al pie');
    }
    await product.locator('.catalog-product-more').click();
    assert.equal(await page.locator('#conceptDialog').isVisible(), true);
    assert.equal(await page.locator('#conceptDialogClose').getAttribute('aria-label'), 'Cerrar');
    assert.equal(await page.locator('#conceptDialogContent [data-catalog-cart]').count(), 1);
    assert.match(await page.locator('#conceptDialogContent').innerText(), /Disponible para pago en línea/);
    assert.match(await page.locator('#conceptDialogContent').innerText(), /Descripción completa del examen de prueba/);
    assert.doesNotMatch(await page.locator('#conceptDialogContent').innerText(), /Información oficial del proceso/);
    assert.match(await page.locator('#conceptDialogContent').innerText(), /Precio/i);
    assert.doesNotMatch(await page.locator('#conceptDialogContent').innerText(), /Importe referencial|No habilitado para pago|Esta tarifa referencial/);
    await page.locator('.dialog-product-image img').evaluate(img => img.decode());
    const dialogBoxForClose = await page.locator('#conceptDialog').boundingBox();
    const detailImage = await page.locator('.dialog-product-image').boundingBox();
    const detailImageMetrics = await page.locator('.dialog-product-image img').evaluate(img => ({
      width: img.getBoundingClientRect().width,
      height: img.getBoundingClientRect().height,
      naturalWidth: img.naturalWidth,
      naturalHeight: img.naturalHeight,
    }));
    assert.ok(Math.abs(detailImage.width / detailImage.height - 2) < .02,
      'La foto de detalle conserva la proporción completa 2:1');
    assert.ok(Math.abs(detailImageMetrics.naturalWidth / detailImageMetrics.naturalHeight - 2) < .02,
      'La foto real del carné tiene proporción 2:1');
    assert.deepEqual([detailImageMetrics.naturalWidth, detailImageMetrics.naturalHeight], [1774, 887],
      'La foto real del carné conserva sus dimensiones originales');
    assert.ok(Math.abs(detailImageMetrics.height - detailImage.height) < 1,
      'La foto completa ocupa el marco sin recorte vertical');
    assert.ok(detailImage.y >= dialogBoxForClose.y && detailImage.y + detailImage.height <= dialogBoxForClose.y + dialogBoxForClose.height,
      'La foto completa queda visible al abrir el detalle');
    const closeButton = page.locator('#conceptDialogClose');
    const closeBox = await closeButton.boundingBox();
    assert.equal(await closeButton.evaluate(el => getComputedStyle(el).position), 'sticky');
    assert.equal(closeBox.width, 40, 'La X mide 40 px');
    assert.ok(closeBox.x >= dialogBoxForClose.x && closeBox.x + closeBox.width <= dialogBoxForClose.x + dialogBoxForClose.width,
      'El cierre circular queda dentro de la tarjeta');
    assert.equal(await page.evaluate(() => getComputedStyle(document.documentElement).overflow), 'hidden', 'El fondo queda bloqueado');
    assert.equal(await page.locator('#conceptDialog').evaluate(el => el.scrollTop), 0, 'El detalle abre desde arriba');
    const scrollBehavior = await page.locator('#conceptDialog').evaluate(el => ({
      overflowY: getComputedStyle(el).overflowY,
      maxHeight: getComputedStyle(el).maxHeight,
      scrollHeight: el.scrollHeight,
      clientHeight: el.clientHeight,
    }));
    assert.equal(scrollBehavior.overflowY, 'auto', 'La tarjeta permite desplazamiento interno');
    assert.ok(scrollBehavior.maxHeight.includes('px'), 'La tarjeta queda limitada al alto de la ventana');
    if (scrollBehavior.scrollHeight > scrollBehavior.clientHeight) {
      await page.locator('#conceptDialog').evaluate(el => { el.scrollTop = el.scrollHeight; });
      const stickyCloseBox = await closeButton.boundingBox();
      const scrolledDialogBox = await page.locator('#conceptDialog').boundingBox();
      assert.ok(stickyCloseBox.y >= scrolledDialogBox.y && stickyCloseBox.y < scrolledDialogBox.y + 24,
        'La X permanece fija arriba al desplazar la tarjeta');
    }
    const backdrop = await page.locator('#conceptDialog').evaluate(el => getComputedStyle(el, '::backdrop'));
    assert.equal(backdrop.backdropFilter, 'blur(8px)');
    assert.match(backdrop.backgroundColor, /15, 23, 20/);
    if (viewport.width < 640) {
      const dialogBox = await page.locator('#conceptDialog').boundingBox();
      assert.ok(dialogBox.width < viewport.width && dialogBox.height < viewport.height,
        'En celular el detalle conserva márgenes dentro de la ventana');
      assert.equal(await page.locator('#conceptDialogClose').isVisible(), true, 'La X permanece visible en celular');
    }
    await page.keyboard.press('Escape');
    assert.equal(await page.locator('#conceptDialog').isVisible(), false);
    // Al cerrar se restaura el desplazamiento del fondo (el evento «close» llega un instante después).
    await page.waitForFunction(() => getComputedStyle(document.documentElement).overflow !== 'hidden');
    assert.equal(await product.locator('.catalog-product-link').evaluate(el => el === document.activeElement), true,
      'Al cerrar se devuelve el foco a la tarjeta que abrió el detalle');
    await page.locator('#search').fill('Biblioteca');
    assert.match(await page.locator('#tusneResults').innerText(), /Biblioteca de prueba/);
    assert.doesNotMatch(await page.locator('#tusneResults').innerText(), /Examen de prueba/);
    await page.locator('#search').press('Escape');
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth + 2), false,
      'El catálogo no debe desbordarse horizontalmente');

    const cart = await page.goto(origin + '/tienda/carrito', { waitUntil: 'domcontentloaded' });
    assert.equal(cart?.status(), 200, 'El carrito debe responder HTTP 200');
    await page.locator('#sideContinue').waitFor({ state: 'attached' });
    assert.match(await page.locator('.cart-modern-heading h1').innerText(), /Revisa tu carrito/);
    assert.equal(await page.locator('#sideContinue').isDisabled(), true,
      'No puede continuarse con un carrito vacío');

    // Review uses intercepted API data; no institutional data or real order is created.
    const profile={first_names:'Ana',last_names:'Torres',document_type:'DNI',document_number:'12345678',contact_email:'ana@example.test'};
    const reviewCart={id:7,items_count:3,items:[
      {id:1,catalog_item_id:12,name:'DERECHO DE MATRICULA MAESTRIA',quantity:1,reference_amount:'300.00'},
      {id:2,catalog_item_id:13,name:'RECARGO POR MATRICULA EXTEMPORANEA DOCTORADO',quantity:1,reference_amount:'60.00'},
      {id:3,catalog_item_id:14,name:'RECARGO POR MATRICULA EXTEMPORANEA MAESTRIA',quantity:1,reference_amount:'60.00'},
    ]};
    await page.route('**/api/v1/acceso/estado',route=>route.fulfill({json:{data:{profile_complete:true}}}));
    await page.route('**/api/v1/acceso/perfil',route=>route.fulfill({json:{data:profile}}));
    await page.route('**/api/v1/tienda/precompra/resumen',route=>route.fulfill({json:{data:{cart:reviewCart,profile,profile_complete:true,next_step:'review'}}}));
    await page.route('**/api/v1/tienda/pedidos/cotizar',route=>route.fulfill({status:422,json:{message:'Uno o más conceptos requieren una tarifa vigente aprobada o la tarifa encontrada no es válida. No se generó el pedido.'}}));
    await page.goto(origin+'/tienda/carrito',{waitUntil:'domcontentloaded'});
    await page.waitForFunction(()=>document.getElementById('cartSummaryCount').textContent==='3');
    // El total cuenta hasta su valor final (animación de ~0,7 s): se espera a que llegue.
    await page.waitForFunction(()=>/420[,.]00/.test(document.getElementById('cartSummaryEstimate').textContent));
    assert.match(await page.locator('#cartSummaryEstimate').innerText(),/420[,.]00/);
    assert.equal(await page.locator('#cartRows .cart-service-row').count(),3);
    assert.equal(await page.locator('#cartRows .cart-service-icon').first().innerText(),'01');
    assert.equal(await hasHorizontalOverflow(page),false,'El carrito no debe desbordarse horizontalmente');
    await page.locator('#sideContinue').scrollIntoViewIfNeeded();
    assert.equal(await page.locator('#sideContinue').isVisible(),true,'Las acciones del carrito deben ser accesibles con scroll');
    await page.locator('#sideContinue').click();
    await page.locator('#paymentPreviewTitle').waitFor({state:'visible'});
    assert.equal(await page.locator('[data-screen="review"]').count(),0,'No debe existir una pantalla antigua intermedia de revisión');
    await page.waitForFunction(()=>document.getElementById('orderQuoteMessage').textContent.includes('No se generó'));
    assert.equal(await page.locator('#paymentBuyerName').innerText(),'Ana Torres');
    assert.equal(await page.locator('#paymentBuyerDocument').innerText(),'DNI •••• 5678');
    assert.match(await page.locator('#paymentPreviewTotal').innerText(),/420[,.]00/);
    assert.equal(await page.locator('#paymentPreviewItems .payment-preview-line').count(),3);
    assert.equal(await page.locator('#generateOrder').isDisabled(),true);
    assert.equal(await page.locator('.market-social-rail').count(),0);
    assert.equal(await hasHorizontalOverflow(page),false,'La revisión no debe desbordarse horizontalmente');
    await page.locator('[data-screen="payment"] .payment-review-footer').scrollIntoViewIfNeeded();
    assert.equal(await page.locator('[data-screen="payment"] .payment-review-footer').isVisible(),true);
    await page.locator('#editPaymentBuyer').click();
    assert.equal(await page.locator('#firstNames').inputValue(),'Ana');
    assert.equal(await page.locator('#docNumber').inputValue(),'12345678');
    // Authenticated page shell and API responses are intercepted for browser-only QA.
    await page.locator('[data-screen="identity"] [data-go="cart"]').click();
    await page.unroute('**/api/v1/tienda/pedidos/cotizar');
    const order={code:'UNDC-01ABCDEFGHIJKLMNOPQRSTUVWX',status:'pending',currency:'PEN',total_amount:'420.00',created_at:'2026-11-13 12:00:00',expires_at:'2026-11-14 12:00:00',paid_at:null,can_modify:true,buyer_name:'Ana Torres',buyer_email:'ana@example.test',payment_enabled:false,items:reviewCart.items.map(item=>({concept_name:item.name,concept_code:'TEST',quantity:item.quantity,unit_amount:item.reference_amount,total_amount:item.reference_amount})),history:[{to_status:'pending',reason:'Pedido generado con importes oficiales verificados.',occurred_at:'2026-11-13 12:00:00'}]};
    await page.route('**/api/v1/tienda/pedidos/cotizar',route=>route.fulfill({json:{data:{items:reviewCart.items.map(item=>({name:item.name,quantity:item.quantity,total_amount:item.reference_amount})),total_amount:'420.00'}}}));
    await page.route('**/api/v1/tienda/pedidos',route=>route.fulfill({json:{data:route.request().method()==='POST'?order:{items:[order],page:1,has_more:false}}}));
    await page.route('**/api/v1/tienda/pedidos?*',route=>route.fulfill({json:{data:{items:[order],page:1,has_more:false}}}));
    await page.route('**/api/v1/tienda/pedidos/UNDC-*',route=>route.fulfill({json:{data:order}}));
    const template=readFileSync(new URL('../../resources/views/modules/pedidos/orders.blade.php',import.meta.url),'utf8');
    const content=template.split("@section('content')")[1].split('@endsection')[0].replace(/\{\{ asset\('([^']+)'\) \}\}/g,(_,file)=>'/'+file).replace(/\?v=\{\{[^}]+\}\}/g,'');
    const shell=(await page.content()).replace(/<main\b[^>]*>[\s\S]*?<\/main>/,'<main class="wrap" id="catalogo">'+content+'</main>').replace('data-market-page="cart"','data-market-page="orders"').replace(/<body class="[^"]*"/,'<body class="commerce-view market-cart-view market-orders-view ux-orders-page ux-page light-mode"');
    await page.route('**/tienda/mis-pedidos*',route=>route.fulfill({contentType:'text/html',body:shell}));
    await page.locator('#sideContinue').click();
    await page.waitForFunction(()=>!document.getElementById('generateOrder').disabled);
    assert.equal(await page.locator('#orderQuoteMessage').evaluate(el=>el.classList.contains('is-approved')),true,'La tarifa debe quedar aprobada');
    assert.equal(await page.locator('#orderQuoteMessage').innerText(),'');
    await page.locator('#generateOrder').click();
    await page.locator('#orderDetailPanel').waitFor({state:'visible'});
    assert.match(await page.locator('#orderDetail').innerText(),/420[,.]00/);
    assert.equal(await page.locator('.pending-concepts .pending-concept-row').count(),3);
    assert.match(await page.locator('#orderDetail').innerText(),/Solo falta pagarlo/);
    await page.locator('.pending-pay-button').click();
    assert.match(await page.locator('#orderDetailMessage').innerText(),/no está disponible en este momento/,
      'Con el pago deshabilitado se avisa y no se abre el formulario');
    assert.equal(await page.getByRole('button',{name:'Modificar pedido',exact:true}).isVisible(),true);
    assert.equal(await hasHorizontalOverflow(page),false,'El detalle del pedido no debe desbordarse horizontalmente');
    await page.goto(origin+'/tienda/mis-pedidos',{waitUntil:'domcontentloaded'});
    await page.locator('#ordersList .orders-table-row').waitFor();
    assert.equal(await page.locator('#ordersListPanel').isVisible(),true);
    assert.equal(await page.locator('#ordersList .orders-table-row').count(),1);
    await page.getByRole('link',{name:'Ver detalle',exact:true}).click();
    await page.route('**/api/v1/tienda/pedidos/UNDC-*/modificar',route=>route.fulfill({json:{data:{cart_id:77}}}));
    await page.getByRole('button',{name:'Modificar pedido',exact:true}).click();
    await page.waitForURL('**/tienda/carrito');
    await page.unroute('**/api/v1/tienda/pedidos/UNDC-*/modificar');
    await page.unroute('**/tienda/mis-pedidos*');
    await page.unroute('**/api/v1/tienda/pedidos');
    await page.unroute('**/api/v1/tienda/pedidos/UNDC-*');
    await page.unroute('**/api/v1/tienda/pedidos?*');
    await page.unroute('**/api/v1/acceso/estado');
    await page.unroute('**/api/v1/acceso/perfil');
    await page.unroute('**/api/v1/tienda/precompra/resumen');
    await page.unroute('**/api/v1/tienda/pedidos/cotizar');

    const login = await page.goto(origin + '/tienda/login', { waitUntil: 'domcontentloaded' });
    assert.equal(login?.status(), 200, 'El login debe responder HTTP 200');
    await page.locator('#marketLoginTitle').waitFor();
    assert.match(await page.locator('#marketLoginTitle').innerText(), /Bienvenido/);
    assert.equal(await page.locator('input[name="email"]').count(), 1);
    assert.equal(await page.locator('input[name="password"]').count(), 1);
    assert.equal(await page.locator('#marketLoginGoogle').isDisabled(), true,
      'Google OAuth debe permanecer deshabilitado sin credenciales OTI');

    assert.deepEqual(exceptions, [], 'La interfaz no debe lanzar errores JavaScript');
    const overflow = await page.evaluate(
      () => document.documentElement.scrollWidth > window.innerWidth + 2
    );
    assert.equal(overflow, false, 'No debe existir desbordamiento horizontal');

    console.log('PASS browser ' + name + ': catálogo, carrito sin cobro, login y responsive');
  } catch (error) {
    failures++;
    console.error('FAIL browser ' + name + ': ' + error.stack);
    await page.screenshot({ path: '/tmp/undc-browser-' + name + '.png', fullPage: true }).catch(() => {});
  } finally {
    await page.close();
  }
}

// Responsive checks follow the current split home/catalogue experience.
// The journey home intentionally has no legacy accessibility floating panel.
async function responsiveHome(viewport) {
  const page = await browser.newPage({ viewport, reducedMotion: 'reduce' });
  const exceptions = [];
  page.on('pageerror', error => exceptions.push(error.message));
  await page.addInitScript(() => {
    window.__largestContentfulPaint = 0;
    try {
      new PerformanceObserver(list => {
        const entries = list.getEntries();
        if (entries.length) window.__largestContentfulPaint = entries[entries.length - 1].startTime;
      }).observe({ type: 'largest-contentful-paint', buffered: true });
    } catch (_) {}
  });
  try {
    const cartToken = 'a'.repeat(64);
    let cart = { id: 7, items_count: 0, items: [] };
    // El buscador de la cabecera también pide las oficinas: fallan todas hasta pulsar «Reintentar».
    let officesDown = true;
    let addPayload = null;
    await page.route('**/api/v1/acceso/estado', route => route.fulfill({
      status: 401,
      json: { success: false, message: 'No autenticado.' },
    }));
    await page.route('**/api/v1/tienda/catalogo**', route => {
      const url = new URL(route.request().url());
      if (url.pathname.endsWith('/oficinas')) {
        if (officesDown) {
          return route.fulfill({ status: 503, json: { message: 'Servicio temporalmente no disponible.' } });
        }
        return route.fulfill({ json: {
          success: true,
          data: [{ id: 7, name: 'Posgrado' }, { id: 8, name: 'Admisión' }],
        } });
      }
      const items = url.searchParams.get('office_id') === '7'
        ? [
          { id: 12, name: 'Trámite de admisión', code: 'A-12', category: 'admision', category_name: 'Admisión', reference_amount: '300.00', orderable: true },
          { id: 13, name: 'Carné de biblioteca', category: 'servicios_administrativos', category_name: 'Servicios administrativos', reference_amount: '10.00', orderable: true },
        ]
        : [
          { id: 14, name: 'Certificado de estudios', code: 'C-14', category: 'certificados_constancias', category_name: 'Certificados y constancias', reference_amount: '91.00', orderable: true },
          { id: 15, name: 'Derecho de matrícula', category: 'matricula_pensiones', category_name: 'Matrícula y pensiones', reference_amount: '300.00', orderable: true },
        ];
      return route.fulfill({ json: { success: true, data: items } });
    });
    await page.route('**/api/v1/tienda/carritos', route => route.fulfill({
      status: 201,
      json: { success: true, data: { token: cartToken, cart } },
    }));
    await page.route('**/api/v1/tienda/carritos/actual', route => {
      const token = route.request().headers().authorization;
      if (token !== 'Bearer ' + cartToken) {
        return route.fulfill({ status: 401, json: { success: false, message: 'Se requiere un token válido de carrito.' } });
      }
      return route.fulfill({ json: { success: true, data: cart } });
    });
    await page.route('**/api/v1/tienda/carritos/actual/items', route => {
      addPayload = route.request().postDataJSON();
      cart = {
        id: 7,
        items_count: 1,
        items: [{ id: 1, catalog_item_id: addPayload.catalog_item_id, name: 'Trámite de admisión', quantity: 1, reference_amount: '300.00' }],
      };
      return route.fulfill({ json: { success: true, data: cart } });
    });
    await page.goto(origin + '/tienda', { waitUntil: 'networkidle' });
    await page.locator('[data-portada-carousel]').waitFor();
    assert.equal(await page.locator('[data-portada-status]').innerText(), 'No pudimos cargar el catálogo. Inténtalo nuevamente.');
    assert.equal(await page.locator('[data-portada-retry]').isVisible(), true);
    officesDown = false;
    await page.locator('[data-portada-retry]').click();
    await page.waitForFunction(() => document.querySelectorAll('[data-portada-add]').length === 4);
    assert.equal(await page.locator('[data-portada-status]').isVisible(), false);
    assert.equal(await page.locator('[data-portada-categoria="admision"] [data-portada-contador]').innerText(), '1');
    assert.equal(await page.locator('[data-portada-categoria="admision"]').getAttribute('href'), '/tienda/catalogo?category=admision');
    assert.equal(await page.locator('[data-portada-categoria="tesis_grados"]').isVisible(), false);
    assert.equal(await page.locator('[data-portada-item]').first().innerText().then(text => text.includes('Trámite de admisión')), true);
    assert.equal(await page.locator('[data-portada-item]').first().innerText().then(text => text.includes('Cód. A-12')), true);
    assert.equal(await page.locator('[data-portada-item]').first().innerText().then(text => text.includes('S/ 300.00')), true);
    assert.equal(await page.locator('.portada-header-search input').getAttribute('name'), 'q');
    assert.equal(await page.locator('.portada-header-search').getAttribute('method'), 'get');
    assert.equal(await page.locator('[data-language-picker]').count(), 0);
    assert.equal(await page.evaluate(() => document.documentElement.lang), 'es');
    await page.locator('[data-portada-add]').first().click();
    await page.waitForFunction(() => document.querySelector('[data-portada-cart-count]').textContent === '1');
    assert.deepEqual(addPayload, { catalog_item_id: 12, quantity: 1 });
    assert.equal(await page.locator('[data-portada-add]').first().getAttribute('aria-pressed'), 'true');
    assert.equal(await page.locator('[data-portada-live]').innerText(), '¡Trámite agregado al carrito!');
    assert.equal(await page.locator('[data-portada-slide]').count(), 3);
    assert.equal(await page.locator('[data-portada-categoria]').count(), 6);
    assert.equal(await page.locator('[data-portada-item]').count(), 4);
    assert.equal(await page.locator('[data-portada-slide]').nth(0).locator('img').getAttribute('fetchpriority'), 'high');
    assert.equal(await page.locator('[data-portada-slide]').nth(1).locator('img').getAttribute('loading'), 'lazy');
    await page.locator('[data-portada-next]').click();
    await page.waitForFunction(() => document.querySelector('[data-portada-slide].is-active')?.getAttribute('aria-label') === '2 de 3');
    assert.equal(await page.locator('[data-portada-slide][aria-hidden="false"]').count(), 1);
    await page.locator('[data-portada-indicator]').nth(2).click();
    await page.waitForFunction(() => document.querySelector('[data-portada-slide].is-active')?.getAttribute('aria-label') === '3 de 3');
    await page.locator('[data-portada-prev]').click();
    await page.waitForFunction(() => document.querySelector('[data-portada-slide].is-active')?.getAttribute('aria-label') === '2 de 3');
    // Con «reducir movimiento» el carrusel empieza en pausa; el botón lo reanuda y lo vuelve a pausar.
    assert.equal(await page.locator('[data-portada-slides]').getAttribute('aria-live'), 'polite');
    assert.equal(await page.locator('[data-portada-pause]').getAttribute('aria-label'), 'Reanudar carrusel');
    await page.locator('[data-portada-pause]').click();
    assert.equal(await page.locator('[data-portada-slides]').getAttribute('aria-live'), null);
    assert.equal(await page.locator('[data-portada-pause]').getAttribute('aria-label'), 'Pausar carrusel');
    await page.locator('[data-portada-pause]').click();
    assert.equal(await page.locator('[data-portada-slides]').getAttribute('aria-live'), 'polite');
    await page.locator('[data-portada-indicator]').first().click();
    await page.evaluate(() => document.fonts.ready);
    await page.waitForTimeout(300);
    const lcp = await page.evaluate(() => window.__largestContentfulPaint);
    assert.ok(lcp > 0, 'La portada debe exponer una medición LCP en el navegador');
    console.log('METRIC home LCP ' + viewport.width + 'px: ' + Math.round(lcp) + 'ms');
    await page.evaluate(() => scrollTo(0, 0));
    assert.equal(await page.locator('body > .ux-skip').count(), 1, 'El enlace de salto debe preceder a los controles flotantes');
    const firstFocusable = await page.locator('body').evaluate(el => {
      const candidates = [...el.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])')];
      return candidates.find(node => node.getClientRects().length && getComputedStyle(node).visibility !== 'hidden')?.className || '';
    });
    assert.equal(firstFocusable, 'ux-skip', 'El primer control de portada debe ser un enlace de salto');
    assert.equal(await page.locator('.undc-footer-info a[href="https://reclamos.servicios.gob.pe/?institution_id=234"]').count(), 1,
      'El enlace debe abrir el Libro de Reclamaciones de la UNDC');
    await openAccessibilityPanel(page);
    assert.equal(await page.locator('#accessibilityPanel').isVisible(), true,
      'La portada debe ofrecer el panel de accesibilidad');
    await page.keyboard.press('Escape');
    assert.equal(await page.locator('#accessibilityPanel').isVisible(), false,
      'El panel de accesibilidad debe poder cerrarse con Escape');
    if (viewport.width <= 760) {
      await page.locator('[data-portada-menu-toggle]').click();
      assert.equal(await page.locator('[data-portada-menu-toggle]').getAttribute('aria-expanded'), 'true');
      await page.keyboard.press('Escape');
      assert.equal(await page.locator('[data-portada-menu-toggle]').getAttribute('aria-expanded'), 'false');
    }
    const bounds = await page.evaluate(() => {
      const selectors = ['.portada-header', '.portada-hero', '.portada-catalogue'];
      return Object.fromEntries(selectors.map(selector => {
        const element = document.querySelector(selector);
        const rect = element.getBoundingClientRect();
        return [selector, { x: rect.x, right: rect.right, y: rect.y, bottom: rect.bottom, width: rect.width, height: rect.height }];
      }));
    });
    for (const [selector, rect] of Object.entries(bounds)) {
      assert.ok(rect.width > 0 && rect.height > 0, selector + ' debe tener dimensiones visibles');
      assert.ok(rect.x >= -1 && rect.right <= viewport.width + 1,
        selector + ' debe permanecer dentro del viewport: ' + JSON.stringify(rect));
    }
    assert.equal(await page.locator('a[href*="/tienda/catalogo"]').count() > 0, true,
      'La portada debe ofrecer acceso al catálogo independiente');
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth + 2), false,
      'La portada no debe desbordarse horizontalmente');
    assert.deepEqual(exceptions, [], 'La portada no debe lanzar errores JavaScript');
    console.log('PASS home responsive ' + viewport.width + 'px: hero, búsqueda, navegación y sin overflow');
  } catch (error) {
    failures++;
    console.error('FAIL home responsive ' + viewport.width + 'px: ' + error.stack);
  } finally {
    await page.close();
  }
}

// Theme switches are available on the catalogue shell, not on the immersive home.
async function responsiveThemeCatalog(viewport) {
  const page = await browser.newPage({ viewport, reducedMotion: 'reduce' });
  const exceptions = [];
  page.on('pageerror', error => exceptions.push(error.message));
  try {
    await page.route('**/api/v1/tienda/catalogo/oficinas', route => route.fulfill({ json: {
      success: true, data: [{ id: 7, name: 'Posgrado de prueba' }],
    } }));
    await page.route('**/api/v1/tienda/catalogo?*', route => route.fulfill({ json: {
      success: true, data: [
        { id: 12, name: 'Examen de prueba', category: 'admision', category_name: 'Admisión', reference_amount: '300.00' },
        { id: 13, name: 'Biblioteca de prueba', category: 'servicios_administrativos', category_name: 'Servicios administrativos', reference_amount: '10.00' },
      ],
    } }));
    await page.goto(origin + '/tienda/catalogo', { waitUntil: 'networkidle' });
    await page.locator('.catalog-product').first().waitFor();
    await page.evaluate(() => document.fonts.ready);

    async function theme(value) {
      await openAccessibilityPanel(page);
      await page.locator('[data-accessibility-theme="' + value + '"]').click();
      await page.keyboard.press('Escape');
      await page.evaluate(() => scrollTo(0, 0));
      await page.waitForFunction(value =>
        document.body.dataset.uxTheme === value, value);
    }
    async function geometry() {
      return page.evaluate(() => {
        const selectors = ['.portada-header', '#tusneCatalog',
          '#catalogResultsTitle', '.catalog-product'];
        return Object.fromEntries(selectors.map(selector => {
          const element = document.querySelector(selector);
          const rect = element.getBoundingClientRect();
          const style = getComputedStyle(element);
          return [selector, {
            x: rect.x, y: rect.y + scrollY, width: rect.width, height: rect.height,
            font: style.font, lineHeight: style.lineHeight, position: style.position,
            display: style.display,
          }];
        }));
      });
    }
    await theme('dark');
    const dark = await geometry();
    await theme('light');
    const light = await geometry();
    for (const selector of Object.keys(dark)) {
      for (const key of (['#tusneCatalog', '.catalog-product'].includes(selector) ? ['x', 'y', 'width'] : ['x', 'y', 'width', 'height'])) {
        assert.ok(Math.abs(dark[selector][key] - light[selector][key]) < 1,
          selector + ' ' + key + ' debe conservarse al cambiar de tema');
      }
      for (const key of ['font', 'lineHeight', 'position', 'display']) {
        assert.equal(light[selector][key], dark[selector][key], selector + ' ' + key);
      }
    }
    assert.deepEqual(exceptions, [], 'El catálogo no debe lanzar errores JavaScript');
    console.log('PASS catalogue theme parity ' + viewport.width + 'px: tema sin alterar geometría');
  } catch (error) {
    failures++;
    console.error('FAIL catalogue theme parity ' + viewport.width + 'px: ' + error.stack);
  } finally {
    await page.close();
  }
}
async function responsiveWelcome(viewport) {
  const page = await browser.newPage({ viewport, reducedMotion: 'reduce' });
  try {
    const response = await page.goto(origin + '/', { waitUntil: 'networkidle' });
    assert.equal(response?.status(), 200, 'La página raíz debe responder HTTP 200');
    await page.locator('[data-portada-carousel]').waitFor();
    const geometry = await page.evaluate(() => {
      const header = document.querySelector('.portada-header');
      const hero = document.querySelector('.portada-hero');
      const catalog = document.querySelector('.portada-catalogue');
      return {
        header: header?.getBoundingClientRect().width ?? 0,
        hero: hero?.getBoundingClientRect().width ?? 0,
        catalog: catalog?.getBoundingClientRect().width ?? 0,
        scrollWidth: document.documentElement.scrollWidth,
      };
    });
    assert.ok(geometry.header > 0 && geometry.hero > 0 && geometry.catalog > 0,
      'La raíz debe mostrar el encabezado, carrusel y catálogo del diseño UNDC Market');
    assert.ok(geometry.header <= viewport.width && geometry.hero <= viewport.width
      && geometry.catalog <= viewport.width, 'El diseño debe caber en el viewport');
    assert.ok(geometry.scrollWidth <= viewport.width + 2, 'La portada raíz no debe desbordarse horizontalmente');
    assert.equal(await page.locator('[data-portada-slide]').count(), 3);
    assert.equal(await page.locator('.undc-footer-info a[href*="terminos-y-condiciones"]').count(), 1);
    assert.equal(await page.locator('.undc-footer-info a[href*="pdatospersonales"]').count(), 1);
    assert.equal(await page.locator('.undc-footer-info a[href$="/tienda/accesibilidad"]').count(), 0);
    assert.equal(await page.locator('.undc-footer-info a[href*="reclamos.servicios.gob.pe"][href*="institution_id=234"]').count(), 1);
    const accessibility = await page.goto(origin + '/tienda/accesibilidad', { waitUntil: 'domcontentloaded' });
    assert.equal(accessibility?.status(), 200, 'La declaración de accesibilidad debe responder HTTP 200');
    await page.locator('#accessibilityStatementTitle').waitFor();
    console.log('PASS root storefront ' + viewport.width + 'px: diseño, accesibilidad y enlaces institucionales');
  } finally {
    await page.close();
  }
}

async function responsiveAccountPage(viewport, kind) {
  const page = await browser.newPage({ viewport, reducedMotion: 'reduce' });
  const exceptions = [];
  page.on('pageerror', error => exceptions.push(error.message));
  try {
    const response = await page.goto(origin + '/tienda/registro', { waitUntil: 'domcontentloaded' });
    assert.equal(response?.status(), 200, 'El registro debe responder HTTP 200');
    await page.locator('.market-login-layout').waitFor();
    await page.locator('.account-data-card').waitFor();

    if (kind === 'register') {
      const cardHeights = [];
      const desktop = viewport.width >= 1024;
      const formFitsViewport = async step => {
        if (!desktop) return;
        const metrics = await page.evaluate(() => ({
          viewport: innerHeight, scrollY,
          cardTop: document.querySelector('.account-data-card').getBoundingClientRect().top,
          cardBottom: document.querySelector('.account-data-card').getBoundingClientRect().bottom,
        }));
        // La página tiene pie institucional debajo; lo que debe caber sin desplazarse es el formulario.
        assert.ok(metrics.scrollY === 0 && metrics.cardTop >= -1 && metrics.cardBottom <= metrics.viewport + 1,
          'El formulario debe verse completo sin desplazarse en el paso ' + step + ': ' + JSON.stringify(metrics));
        const g = await page.evaluate(() => {
          const rect = el => {const r=el.getBoundingClientRect();return {top:r.top,bottom:r.bottom,left:r.left,right:r.right,height:r.height,width:r.width};};
          const body=document.querySelector('[data-register-step]:not([hidden]) .form-grid');
          const footer=document.querySelector('[data-register-step]:not([hidden]) .register-step-actions');
          const heading=rect(document.querySelector('.market-login-heading'));
          const progress=rect(document.querySelector('.register-progress'));
          const first=rect(document.querySelector('[data-register-step]:not([hidden]) .form-grid .field'));
          const bodyRect=rect(body), footerRect=rect(footer);
          const back=document.querySelector('[data-register-step]:not([hidden]) [data-register-back]');
          const next=document.querySelector('[data-register-step]:not([hidden]) [data-register-next],[data-register-step]:not([hidden]) button[type=submit]');
          return {body:bodyRect,footer:footerRect,heading,progress,first,scrollHeight:body.scrollHeight,clientHeight:body.clientHeight,back:back?{...rect(back),whiteSpace:getComputedStyle(back).whiteSpace}:null,next:next?rect(next):null};
        });
        assert.ok(g.progress.top>=g.heading.bottom-1,'Stepper intersecta encabezado paso '+step+': '+JSON.stringify(g));
        assert.ok(g.first.top>=g.progress.bottom-1&&g.first.top-g.progress.bottom<=32,'El primer campo debe quedar debajo del stepper, sin solaparse y a <=32px en paso '+step+': '+JSON.stringify(g));
        assert.ok(g.footer.top>=g.body.bottom-1,'El pie debe quedar después del cuerpo desplazable: '+JSON.stringify(g));
        if(g.back){assert.equal(g.back.whiteSpace,'nowrap','Atrás debe estar en una sola línea');assert.ok(Math.abs(g.back.height-g.next.height)<=3,'Atrás y Continuar deben tener altura similar');}
        if(step===2){
          const reachable=await page.locator('#account_country').evaluate(el=>{
            el.scrollIntoView({block:'end',inline:'nearest'});
            const r=el.getBoundingClientRect(),b=document.querySelector('[data-register-step="2"] .form-grid').getBoundingClientRect();
            const f=document.querySelector('[data-register-step="2"] .register-step-actions').getBoundingClientRect();
            return {field:{top:r.top,bottom:r.bottom,left:r.left,right:r.right},body:{top:b.top,bottom:b.bottom,left:b.left,right:b.right},footer:{top:f.top,bottom:f.bottom},scrollHeight:document.querySelector('[data-register-step="2"] .form-grid').scrollHeight,clientHeight:document.querySelector('[data-register-step="2"] .form-grid').clientHeight};
          });
          assert.ok(reachable.field.top>=reachable.body.top-1&&reachable.field.bottom<=reachable.body.bottom+1,
            'País debe ser alcanzable dentro del cuerpo tras scrollIntoView: '+JSON.stringify(reachable));
          assert.ok(reachable.field.bottom<=reachable.footer.top+1,
            'País no debe intersectar el pie de botones: '+JSON.stringify(reachable));
          assert.ok(reachable.scrollHeight>=reachable.clientHeight,
            'El cuerpo debe exponer dimensiones de scroll válidas: '+JSON.stringify(reachable));
        }
        const card=await page.locator('.account-data-card').boundingBox();cardHeights.push(card.height);
      };
      const captureStep = async step => {
        if (viewport.width === 1366 && [590, 768].includes(viewport.height)) {
          mkdirSync('artifacts/registration-steps', { recursive: true });
          await page.screenshot({
            path: 'artifacts/registration-steps/step-' + step + '-' + viewport.height + 'h.png',
            fullPage: false,
          });
        }
      };

      await page.locator('.market-login-heading h1').waitFor({ state: 'visible' });
      await page.locator('[data-register-step="1"]').waitFor({ state: 'visible' });
      assert.equal(await page.locator('[data-register-subtitle]').count(), 0,
        'El encabezado no debe repetir el nombre del paso');
      assert.equal(await page.locator('.register-progress-segments li').count(), 3,
        'El progreso debe mostrar tres segmentos etiquetados');
      assert.deepEqual((await page.locator('.register-progress-segments li').allTextContents()).map(text => text.trim()),
        ['Identidad', 'Contacto', 'Acceso']);
      assert.equal(await page.locator('.register-progress-segments li[aria-current="step"]').getAttribute('data-state'), 'current');
      if (desktop) {
        const chips = await page.locator('.emerald-intro .float').evaluateAll(items => items.map(item => {
          const r = item.getBoundingClientRect();
          return { left:r.left, right:r.right, top:r.top, bottom:r.bottom };
        }));
        for (let i=0;i<chips.length;i++) for (let j=i+1;j<chips.length;j++) {
          assert.ok(chips[i].right <= chips[j].left || chips[j].right <= chips[i].left ||
            chips[i].bottom <= chips[j].top || chips[j].bottom <= chips[i].top,
            'Los chips del panel izquierdo no deben superponerse: '+JSON.stringify({i,j,chips}));
        }
      }
      assert.equal(await page.locator('[data-register-progress-label]').innerText(), 'Paso 1 de 3');
      for (const selector of ['#account_first_names', '#account_last_names', '#account_document_type', '#account_document_number']) {
        assert.equal(await page.locator(selector).isVisible(), true, selector + ' debe estar en Identidad');
      }
      assert.equal(await page.locator('#account_email').isVisible(), false, 'El correo pertenece al paso Contacto');
      assert.equal(await page.locator('#account_password').isVisible(), false, 'La contraseña pertenece al paso Acceso');
      assert.equal(await page.locator('.field-error:visible').count(),0,'No mostrar errores al cargar Identidad');
      await formFitsViewport(1);
      await captureStep(1);

      await page.locator('#account_first_names').fill('Usuario QA');
      await page.locator('#account_last_names').fill('Prueba');
      await page.locator('#account_document_number').fill('12345678');
      await page.locator('[data-register-step="1"] [data-register-next]').click();
      assert.equal(await page.locator('.field-error').count(), 0, 'Identidad válida debe avanzar sin errores');
      assert.equal(await page.locator('[data-register-progress-label]').innerText(), 'Paso 2 de 3');
      for (const selector of ['#account_phone_country_code', '#account_phone', '#account_email', '#account_line_1', '#account_line_2', '#account_city', '#account_state', '#account_country']) {
        assert.equal(await page.locator(selector).isVisible(), true, selector + ' debe estar en Contacto y ubicación');
      }
      assert.equal(await page.locator('#account_password').isVisible(), false);
      if (viewport.width === 375) {
        const mobileGridLocator = page.locator('[data-register-step="2"] .form-grid');
        const mobileGrid = await mobileGridLocator.evaluate(el => ({
          overflowY:getComputedStyle(el).overflowY,
          scrollHeight:el.scrollHeight, clientHeight:el.clientHeight,
          gradientOpacity:getComputedStyle(el,'::after').opacity,
          gradientPointerEvents:getComputedStyle(el,'::after').pointerEvents,
          bounds:(()=>{const r=el.getBoundingClientRect();return {top:r.top,bottom:r.bottom,height:r.height};})()
        }));
        assert.equal(mobileGrid.overflowY, 'auto',
          '[data-register-step="2"] .form-grid overflowY calculado=' + mobileGrid.overflowY + '; esperado=auto; geometría=' + JSON.stringify(mobileGrid));
        assert.equal(mobileGrid.gradientPointerEvents, 'none',
          '[data-register-step="2"] .form-grid::after pointer-events calculado=' + mobileGrid.gradientPointerEvents + '; esperado=none; geometría=' + JSON.stringify(mobileGrid));
        if (mobileGrid.scrollHeight > mobileGrid.clientHeight + 1) {
          assert.equal(mobileGrid.gradientOpacity, '1',
            '[data-register-step="2"] .form-grid::after opacity calculada=' + mobileGrid.gradientOpacity + '; esperado=1 con scroll pendiente; geometría=' + JSON.stringify(mobileGrid));
          await mobileGridLocator.evaluate(el => {
            el.scrollTop = el.scrollHeight;
            el.dispatchEvent(new Event('scroll'));
          });
          await page.waitForFunction(() =>
            !document.querySelector('[data-register-step="2"] .form-grid').classList.contains('has-scroll-gradient')
          );
        }
      }
      assert.equal(await page.locator('#account_phone_country_code').inputValue(),'+51','El código de país debe iniciar en +51');
      assert.equal(await page.locator('.field-error:visible').count(),0,'Entrar a Contacto no debe mostrar errores sin interacción');
      await formFitsViewport(2);
      if (viewport.width === 375) {
        const mobileGrid = await page.locator('[data-register-step="2"] .form-grid').evaluate(el => ({
          overflowY:getComputedStyle(el).overflowY,
          scrollHeight:el.scrollHeight, clientHeight:el.clientHeight
        }));
        assert.equal(mobileGrid.overflowY, 'auto',
          '[data-register-step="2"] .form-grid overflowY calculado=' + mobileGrid.overflowY + '; esperado=auto; geometría=' + JSON.stringify(mobileGrid));
      }
      await page.locator('#account_email').focus();
      await page.locator('#account_line_1').focus();
      assert.match(await page.locator('#account_email').locator('xpath=ancestor::div[contains(@class,"field")]').locator('.field-error').innerText(), /obligatorio/i,
        'El correo puede mostrar error al salir después de tocarlo');
      await page.locator('[data-register-step="2"] [data-register-next]').click();
      assert.ok(await page.locator('#account_email').locator('xpath=ancestor::div[contains(@class,"field")]').locator('.field-error').isVisible(),
        'Continuar debe mantener la validación en línea');
      assert.equal(await page.locator('[data-register-progress-label]').innerText(), 'Paso 2 de 3');
      await page.locator('#account_email').fill('qa@example.test');
      await formFitsViewport(2);
      await captureStep(2);

      const cardHeight = await page.locator('.account-data-card').evaluate(el => el.getBoundingClientRect().height);
      await page.locator('[data-register-step="2"] [data-register-next]').click();
      assert.equal(await page.locator('[data-register-progress-label]').innerText(), 'Paso 3 de 3');
      assert.equal(await page.locator('#account_password').isVisible(), true);
      assert.equal(await page.locator('#account_password_confirmation').isVisible(), true);
      assert.equal(await page.locator('#account_email').isVisible(), false);
      const eyeBox = await page.locator('[data-toggle-password="account_password"]').boundingBox();
      const eyePadding = await page.locator('#account_password').evaluate(el => ({
        paddingRight:getComputedStyle(el).paddingRight,
        numericPaddingRight:parseFloat(getComputedStyle(el).paddingRight)
      }));
      assert.ok(eyePadding.numericPaddingRight >= 44,
        '#account_password padding-right calculado=' + eyePadding.paddingRight + '; esperado=44px; selector=.register-password-control input');
      const passwordBox = await page.locator('#account_password').locator('xpath=ancestor::div[contains(@class,"register-password-control")]').boundingBox();
      assert.ok(eyeBox.x >= passwordBox.x && eyeBox.x + eyeBox.width <= passwordBox.x + passwordBox.width &&
        eyeBox.y >= passwordBox.y && eyeBox.y + eyeBox.height <= passwordBox.y + passwordBox.height,
        'El botón ojo debe quedar dentro del contenedor del input');
      assert.equal(await page.locator('[data-password-strength]').isVisible(), true,
        'El indicador de fortaleza debe ser visible en Acceso');
      const strengthGeometry = await page.locator('[data-password-strength]').evaluate(el => {
        const r = el.getBoundingClientRect();
        return { height:r.height, top:r.top, bottom:r.bottom,
          minHeight:getComputedStyle(el).minHeight };
      });
      assert.ok(strengthGeometry.height >= 18,
        '[data-password-strength] height calculado=' + strengthGeometry.height + 'px; esperado >=18px; geometría=' + JSON.stringify(strengthGeometry));
      if (desktop) {
        const stepThreeScroll = await page.locator('[data-register-step="3"] .form-grid').evaluate(el => ({
          overflowY:getComputedStyle(el).overflowY,
          scrollHeight:el.scrollHeight, clientHeight:el.clientHeight,
          gradientOpacity:getComputedStyle(el,'::after').opacity,
          bounds:(()=>{const r=el.getBoundingClientRect();return {top:r.top,bottom:r.bottom,height:r.height};})()
        }));
        assert.equal(stepThreeScroll.overflowY, 'visible',
          '[data-register-step="3"] .form-grid overflowY calculado=' + stepThreeScroll.overflowY + '; esperado=visible; geometría=' + JSON.stringify(stepThreeScroll));
        assert.equal(stepThreeScroll.gradientOpacity, '0',
          '[data-register-step="3"] .form-grid::after opacity calculada=' + stepThreeScroll.gradientOpacity + '; esperado=0; geometría=' + JSON.stringify(stepThreeScroll));
      }
      await formFitsViewport(3);
      await captureStep(3);
      const nextCardHeight = await page.locator('.account-data-card').evaluate(el => el.getBoundingClientRect().height);
      assert.ok(cardHeight > 0 && nextCardHeight > 0,
        'La tarjeta debe conservar dimensiones válidas en cada paso');

      await page.locator('#account_password').fill('Demo-password-2026');
      await page.locator('#account_password_confirmation').fill('Different-password-2026');
      await page.locator('[data-register-step="3"] button[type="submit"]').click();
      assert.match(await page.locator('#account_password_confirmation').locator('xpath=ancestor::div[contains(@class,"field")]').locator('.field-error').innerText(), /no coinciden/i,
        'La confirmación debe validar coincidencia en línea');
      const eye = page.locator('[data-toggle-password="account_password"]');
      await eye.click();
      assert.equal(await eye.getAttribute('aria-pressed'), 'true');
      assert.equal(await page.locator('#account_password').getAttribute('type'), 'text',
        'El botón ojo debe mostrar la contraseña');
      await eye.click();
      assert.equal(await eye.getAttribute('aria-pressed'), 'false');
      assert.equal(await page.locator('#account_password').getAttribute('type'), 'password',
        'El botón ojo debe ocultar la contraseña');

      await page.locator('[data-register-step="3"] [data-register-back]').click();
      assert.equal(await page.locator('[data-register-progress-label]').innerText(), 'Paso 2 de 3');
      assert.equal(await page.locator('#account_email').inputValue(), 'qa@example.test');
      await page.locator('[data-register-step="2"] [data-register-back]').click();
      assert.equal(await page.locator('[data-register-progress-label]').innerText(), 'Paso 1 de 3');
      assert.equal(await page.locator('#account_first_names').inputValue(), 'Usuario QA',
        'Atrás debe conservar los datos de Identidad');
    }

    if (kind === 'profile') {
      // La ruta real de perfil exige una sesión autenticada. Se reutiliza el
      // mismo layout y los campos compartidos del formulario real de registro
      // para comprobar el shell responsive sin crear usuarios ni escribir datos.
      await page.evaluate(() => {
        const card = document.querySelector('.account-data-card');
        const heading = card.querySelector('.market-login-heading h1');
        heading.textContent = 'PERFIL DEL COMPRADOR';
        const form = card.querySelector('form');
        form.querySelectorAll('input[type="password"]').forEach(input => input.closest('.field')?.remove());
        const email = form.querySelector('#account_email');
        email.readOnly = true;
        email.value = 'qa@example.test';
        const submit = form.querySelector('button[type="submit"]');
        submit.textContent = 'Guardar perfil →';
        const logout = document.createElement('form');
        logout.innerHTML = '<button class="back" type="button">← Regresar</button>';
        card.insertBefore(logout, heading.closest('.market-login-heading'));
      });
    }

    for (const theme of ['dark', 'light']) {
      await page.evaluate(isLight => document.body.classList.toggle('light-mode', isLight), theme === 'light');
      const geometry = await page.evaluate(() => {
        const layout = document.querySelector('.market-login-layout').getBoundingClientRect();
        const card = document.querySelector('.market-login-card').getBoundingClientRect();
        return {
          layout: { x: layout.x, right: layout.right, width: layout.width },
          card: { x: card.x, right: card.right, width: card.width, height: card.height },
          viewport: innerWidth,
          scrollWidth: document.documentElement.scrollWidth,
        };
      });
      assert.ok(geometry.layout.width > 0 && geometry.card.width > 0,
        'El formulario debe tener dimensiones visibles (' + theme + ')');
      assert.ok(geometry.card.x >= -1 && geometry.card.right <= viewport.width + 1,
        'La tarjeta debe permanecer dentro del viewport (' + theme + '): ' + JSON.stringify(geometry));
      assert.ok(geometry.scrollWidth <= viewport.width + 2,
        'El formulario no debe provocar desbordamiento horizontal (' + theme + '): ' + JSON.stringify(geometry));
    }
    assert.deepEqual(exceptions, [], 'La vista de cuenta no debe lanzar errores JavaScript');
    console.log('PASS ' + kind + ' responsive ' + viewport.width + 'px');
  } catch (error) {
    failures++;
    console.error('FAIL ' + kind + ' responsive ' + viewport.width + 'px: ' + error.stack);
    await page.screenshot({ path: '/tmp/undc-account-' + kind + '-' + viewport.width + '.png', fullPage: true }).catch(() => {});
  } finally {
    await page.close();
  }
}

for (const width of [320, 375, 768, 1024, 1366, 1920]) {
  const viewport = { width, height: width <= 768 ? 844 : 768 };
  await responsiveHome(viewport);
  await responsiveThemeCatalog(viewport);
}

// Viewports de referencia de la portada nueva.
await responsiveHome({ width: 1600, height: 900 });
await responsiveHome({ width: 1920, height: 1080 });
for (const width of [390, 768, 820, 1024, 1366, 1920]) {
  await responsiveWelcome({ width, height: 900 });
}

// Registro real y shell de perfil con los mismos campos compartidos.
for (const viewport of [
  { width: 1366, height: 590 },
  { width: 1366, height: 768 },
  { width: 1440, height: 900 },
  { width: 1920, height: 1080 },
  { width: 1024, height: 768 },
  { width: 768, height: 844 },
  { width: 375, height: 812 },
]) {
  await responsiveAccountPage(viewport, 'register');
  await responsiveAccountPage(viewport, 'profile');
}


await scenario({ width: 1440, height: 900 }, 'desktop');
await scenario({ width: 1366, height: 768 }, 'laptop');
await scenario({ width: 1920, height: 1080 }, 'wide-desktop');
await scenario({ width: 390, height: 844 }, 'mobile');
await browser.close();
if (failures > 0) process.exit(1);


