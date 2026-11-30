import { chromium } from 'playwright';
import assert from 'node:assert/strict';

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
    const selectors=['body','.site-header','.nav-links a','.hero h1','.hero p','.catalog-results-heading','.catalog-product-name','.catalog-product-price','.market-login-heading h1','.footer'];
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
    const links=await page.locator('.site-header').evaluate(el=>[...el.querySelectorAll('a[href]')].filter(a=>{const r=a.getBoundingClientRect(),s=getComputedStyle(a);return r.width>0&&r.height>0&&s.display!=='none'&&s.visibility!=='hidden';}).map(a=>({href:a.getAttribute('href'),text:a.innerText.trim().replace(/\s+/g,' ')}))).catch(()=>[]);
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
finally{await browser.close();}
if(failures)process.exit(1);
