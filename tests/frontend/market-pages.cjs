// Run with: node --test tests/frontend/market-pages.cjs
const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs'),path=require('node:path'),vm=require('node:vm');
const root=path.resolve(__dirname,'../..');
const read=p=>fs.readFileSync(path.join(root,p),'utf8');
test('home benefits and public contact use the approved storefront content',()=>{
 const home=read('resources/views/paginas/inicio.blade.php');
 const benefits=home.match(/<section class="portada-benefits"[\s\S]*?<\/section>/)?.[0]||'';
 assert.deepEqual([...benefits.matchAll(/<strong>([^<]+)<\/strong>/g)].map(match=>match[1]),['Seguro y confiable','Rápido y fácil','UNDC']);
 assert.doesNotMatch(benefits,/24\/7|Soporte/);
 const footer=read('resources/views/layouts/partials/site-footer.blade.php');
 const accessibility=read('resources/views/paginas/accesibilidad.blade.php');
 assert.doesNotMatch(footer,/oficina\.oti@undc\.edu\.pe|Soporte/);
 assert.match(accessibility,/mailto:tramite@undc\.edu\.pe/);
 assert.doesNotMatch(accessibility,/oficina\.oti@undc\.edu\.pe/);
});
test('portada shares a wide-screen container and crops mobile slide photos to the right',()=>{
 const css=read('public/css/undc-portada.css');
 const container=css.slice(css.indexOf('/* T098 final cascade:'),css.indexOf('@media (max-width: 900px)',css.indexOf('/* T098 final cascade:')));
 assert.match(container,/--portada-max:\s*1440px/);
 assert.match(container,/--portada-gutter:\s*clamp\(20px,\s*4vw,\s*64px\)/);
 for(const selector of ['.portada-header-inner','body.market-reference-home .portada-catalogue-inner','body.market-reference-home .undc-footer-grid']) assert.ok(container.includes(selector),`${selector} must use the shared container`);
 assert.match(container,/width:\s*min\(100%,\s*calc\(var\(--portada-max\)\s*\+\s*2\s*\*\s*var\(--portada-gutter\)\)\)/);
 assert.doesNotMatch(container,/undc-footer-grid\s*\{[^}]*padding-inline:\s*0/);
 const mobile=css.slice(css.lastIndexOf('/* T103b:'));
 assert.match(mobile,/@media\s*\(max-width:\s*640px\)/);
 assert.match(mobile,/grid-template-rows:\s*clamp\(190px,\s*44vw,\s*360px\)\s+auto/);
 assert.match(mobile,/width:\s*160%[\s\S]*object-fit:\s*cover[\s\S]*object-position:\s*right\s+center[\s\S]*translateX\(-37\.5%\)/);
 assert.doesNotMatch(mobile,/hero-art/);
});
function expand(text){return text.replace(/@include\('([^']+)'\)/g,(_,name)=>expand(read('resources/views/'+name.replaceAll('.','/')+'.blade.php')))}
class Element {
 constructor(){this.dataset={};this.listeners={};this.style={setProperty(){}};this.classList={add(){},toggle(){},remove(){},contains(){return false}};this.content='csrf';this.value='';this.hidden=true;this.children=[];this.attrs={};}
 querySelectorAll(){return []} querySelector(){return null}
 addEventListener(k,f){this.listeners[k]=f} setAttribute(k,v){this.attrs[k]=v} removeAttribute(k){delete this.attrs[k]} showModal(){this.open=true} close(){this.open=false} toggleAttribute(){} append(...els){this.children.push(...els)} replaceChildren(){this.children=[]} scrollIntoView(){} focus(){} contains(){return false}
}
const fixture=[
 {id:12,code:'6.15',name:'Prospecto de admisión',category:'admision',category_name:'Admisión',office:{id:7,name:'Oficina de prueba'},description:'Concepto de prueba',image_url:'/storage/catalogo/prospecto.webp'},
 {id:13,code:'MAT',name:'Matrícula de Maestría',category:'matricula_pensiones',category_name:'Matrícula y pensiones',office:{id:7,name:'Oficina de prueba'},description:'Concepto de prueba',image_url:null}
];
async function boot(page,{owned=false,authenticated=false,complete=true,resume=false,local=new Map(),catalog=fixture,failCatalog=false,officeList=[{id:7,name:'Oficina de prueba'}],cart={items:[],items_count:0},search='',profile={first_names:'Ana',last_names:'Torres',document_type:'DNI',document_number:'12345678',contact_email:'ana@example.test'}}={}){
 const file={catalog:'modules/catalogo/catalogo',cart:'modules/pedidos/cart',login:'modules/usuarios/login'}[page];
 const html=expand(read('resources/views/'+file+'.blade.php'))+expand(read('resources/views/layouts/market.blade.php'));
 const ids=new Map([...html.matchAll(/\bid="([^"]+)"/g)].map(m=>[m[1],new Element()]));
 if(page==='catalog')ids.delete('marketHome'); // This harness exercises /tienda/catalogo, not the discovery home.
 const body=new Element();body.dataset.marketPage=page;const assigned=[];
 const storage=new Map(resume?[['undc_resume_purchase','1']]:[]);
 const store=m=>({getItem:k=>m.get(k)||null,setItem:(k,v)=>m.set(k,v),removeItem:k=>m.delete(k)});
 const document={body,documentElement:new Element(),dispatchEvent(){},getElementById:id=>ids.get(id)||null,querySelector:s=>s.startsWith('meta')?new Element():s==='.page-grid'||s==='.cart-review-panel'?new Element():null,querySelectorAll:()=>[],addEventListener(){},createElement:()=>new Element()};
 const calls=[];
 const fetch=async(url,options={})=>{
  calls.push({url,...options});
  if(url.endsWith('/estado')&&!authenticated)return {status:401,ok:false,json:async()=>({})};
  if(url.includes('/catalogo?')&&failCatalog)return {status:500,ok:false,json:async()=>({message:'Error de catálogo'})};
  let data;
  if(url.endsWith('/catalogo/oficinas'))data=officeList;
  else if(url.includes('/catalogo?'))data=catalog;
  else if(url.endsWith('/estado'))data={profile_complete:complete};
  else if(url.endsWith('/resumen'))data={cart:owned?cart:null};
  else if(url.endsWith('/perfil'))data=profile;
  else if(url.endsWith('/carritos'))data={token:'a'.repeat(64),cart};
  else if(url.endsWith('/items')&&options.method==='POST'){
   const body=JSON.parse(options.body);const item=catalog.find(item=>item.id===body.catalog_item_id);
   const existing=cart.items.find(line=>line.catalog_item_id===body.catalog_item_id);if(existing)existing.quantity+=body.quantity;else cart.items.push({id:99,catalog_item_id:body.catalog_item_id,quantity:body.quantity,slug:item?.name||'concepto'});cart.items_count=cart.items.reduce((sum,line)=>sum+line.quantity,0);data=cart;
  }else if(options.method==='DELETE'){cart.items=[];cart.items_count=0;data=cart}
  else data=cart;
  return {status:200,ok:true,json:async()=>({success:true,data})};
 };
 const context=vm.createContext({document,window:{addEventListener(){},location:{search,assign:u=>assigned.push(u)},scrollTo(){},getSelection(){return null}},localStorage:store(local),sessionStorage:store(storage),CustomEvent:class{constructor(type,options){this.type=type;this.detail=options.detail}},URLSearchParams,Intl,MutationObserver:class{observe(){}},setTimeout:()=>0,clearTimeout(){},fetch});
 const source=read('public/js/undc-tienda.js').replace(/\}\)\(\);\s*$/, 'globalThis.marketTest={abrirDetalleDelTramite,elegirCategoria,cambiarDePantalla,mostrarCarrito,mostrarCatalogo,agregarTramiteAlCarrito,quitarTramiteDelCarrito,cargarCatalogo,cargarOficinas,mostrarRevisionDelPedido,get tusneConcepts(){return tusneConcepts},get tusneCategories(){return tusneCategories},buscarSugerencias,chooseSearchSuggestion:index=>suggestBoxes[0].choose(index)};})();');
 vm.runInContext(source,context);await new Promise(resolve=>setImmediate(resolve));
 return {ids,assigned,storage,context,html,calls};
}
for(const page of ['catalog','cart','login'])test(page+' initializes with only its own page controls',async()=>{
 const app=await boot(page);assert.equal(app.ids.has('tusneCatalog'),page==='catalog');assert.equal(app.ids.has('cartRows'),page==='cart');assert.equal(app.ids.has('marketLoginEmail'),page==='login');
 assert.equal(app.ids.get('toast').textContent,undefined,'startup should not report an exception');
 assert.deepEqual(app.assigned,[]);
 app.context.marketTest.cambiarDePantalla(page==='cart'?'login':'cart');assert.equal(app.assigned[0],page==='cart'?'/tienda/login':'/tienda/carrito');
 assert.ok(app.ids.has('accessibilityPanel'));
});
test('anonymous login retains pending purchase instead of consuming or redirecting it',async()=>{
 const app=await boot('login',{resume:true});assert.equal(app.storage.get('undc_resume_purchase'),'1');assert.deepEqual(app.assigned,[]);
});
test('authenticated OAuth return takes pending purchase to cart',async()=>{
 const app=await boot('catalog',{authenticated:true,resume:true});assert.deepEqual(app.assigned,['/tienda/carrito']);assert.equal(app.storage.get('undc_resume_purchase'),'1');
});

test('published API concepts replace browser references and add uses numeric database ID',async()=>{
 const local=new Map([['undc_tusne_reference_cart','["6.15"]']]);
 const app=await boot('catalog',{local});
 assert.match(app.ids.get('tusneResults').innerHTML,/Prospecto de admisión/);
 assert.match(app.ids.get('tusneResults').innerHTML,/\/assets\/portada\/admision\.svg/);
 assert.match(app.ids.get('tusneResults').innerHTML,/\/storage\/catalogo\/prospecto\.webp/);
 assert.equal(app.ids.get('catalogOfficeControls').hidden,true);
 assert.equal(app.ids.get('catalogStatus').hidden,true);
 assert.equal(app.ids.get('catalogRetry').hidden,true);
 assert.match(app.ids.get('tusneResults').innerHTML,/data-concept-detail="12"/);
 assert.match(app.ids.get('tusneResults').innerHTML,/aria-label="Ver más sobre Prospecto de admisión"/);
 assert.match(app.ids.get('tusneResults').innerHTML,/catalog-product-more[^>]*>Ver más →/);
 assert.match(app.ids.get('tusneResults').innerHTML,/catalog-product-description[\s\S]*?catalog-product-more/);
 assert.match(app.ids.get('tusneResults').innerHTML,/data-concept-detail="12"[\s\S]*?<\/button><div class="store-card-bottom"[\s\S]*?<button[^>]*data-store-cart/);
 assert.match(app.ids.get('tusneResults').innerHTML,/Por confirmar/);
 assert.ok(app.calls.some(call=>call.url==='/api/v1/tienda/catalogo?office_id=7'));
 await app.context.marketTest.agregarTramiteAlCarrito('12');
 const call=app.calls.find(call=>call.url.endsWith('/items')&&call.method==='POST');
 assert.deepEqual(JSON.parse(call.body),{catalog_item_id:12,quantity:1});
 assert.equal(call.headers.Authorization,'Bearer '+'a'.repeat(64));
 assert.equal(app.ids.get('cartBadge').textContent,1);
 app.context.marketTest.abrirDetalleDelTramite('12');
 assert.match(app.ids.get('conceptDialogContent').innerHTML,/>Quitar</);
 await app.context.marketTest.quitarTramiteDelCarrito(99);
 assert.equal(app.ids.get('cartBadge').textContent,0);
 assert.equal(local.get('undc_tusne_reference_cart'),'["6.15"]','old references are ignored, never promoted to purchases');
});
test('empty or failed API never falls back to hardcoded products',async()=>{
 const empty=await boot('catalog',{catalog:[]});
 assert.equal(empty.ids.get('tusneResults').innerHTML,'');
 assert.equal(empty.ids.get('tusneEmpty').hidden,false);
 const failed=await boot('catalog',{failCatalog:true});
 assert.equal(failed.ids.get('tusneResults').innerHTML,'');
 assert.equal(failed.ids.get('catalogRetry').hidden,false);
 assert.match(failed.ids.get('catalogStatus').textContent,/No se pudo/);
 assert.equal(failed.ids.get('catalogStatus').hidden,false);
});
test('offices are explicit and an arbitrary office 1 is never assumed',async()=>{
 const app=await boot('catalog',{officeList:[{id:7,name:'Primera'},{id:9,name:'Segunda'}]});
 assert.ok(!app.calls.some(call=>call.url.includes('/catalogo?')));
 assert.equal(app.ids.get('catalogOfficeControls').hidden,false);
 app.ids.get('catalogOffice').value='9';
 await app.ids.get('catalogOffice').listeners.change();
 await new Promise(resolve=>setImmediate(resolve));
 assert.ok(app.calls.some(call=>call.url.endsWith('office_id=9')));
});
test('API text is escaped before rendering cards',async()=>{
 const app=await boot('catalog',{catalog:[{...fixture[0],name:'<img src=x onerror=alert(1)>',description:'<script>bad()</script>'}]});
 const html=app.ids.get('tusneResults').innerHTML;
 assert.ok(!html.includes('<img src=x'));
 assert.match(html,/&lt;img/);
 app.context.marketTest.abrirDetalleDelTramite('12');
 assert.match(app.ids.get('conceptDialogContent').innerHTML,/&lt;script&gt;/);
});

test('authenticated incomplete profile goes to personal data before resuming cart',async()=>{
 const app=await boot('cart',{authenticated:true,complete:false,resume:true});
 assert.deepEqual(app.assigned,['/tienda/perfil']);
 assert.equal(app.storage.get('undc_resume_purchase'),'1');
});

test('header search finds services across categories without accents or word-order restrictions',async()=>{
 const app=await boot('catalog');const input=app.ids.get('search');
 input.value='  MAESTRIA matricula  ';input.listeners.input();
 assert.match(app.ids.get('tusneResults').innerHTML,/Matrícula/);
 assert.doesNotMatch(app.ids.get('tusneResults').innerHTML,/Prospecto/);
 input.value='6.15';input.listeners.input();
 assert.match(app.ids.get('tusneResults').innerHTML,/Prospecto/);
 assert.match(app.ids.get('visibleConceptCount').textContent,/^Mostrando 1 /);
 input.value='xyz-inexistente';input.listeners.input();
 assert.equal(app.ids.get('tusneEmpty').hidden,false);
 input.value='';input.listeners.input();
 assert.equal(app.ids.get('tusneEmpty').hidden,true);
 assert.equal(app.ids.get('visibleConceptCount').textContent.split(' ')[1],String(app.context.marketTest.tusneConcepts.length));
});

test('search suggestions rank exact names first, limit results and select a product',async()=>{
 const app=await boot('catalog');const api=app.context.marketTest;
 const suggestions=api.buscarSugerencias('matricula');assert.ok(suggestions.length>0);assert.ok(suggestions.length<=6);
 const product=suggestions[0];
 assert.equal(api.buscarSugerencias(product.name)[0].id,product.id);
 assert.equal(api.buscarSugerencias('xyz-inexistente').length,0);
 assert.equal(api.buscarSugerencias('   ').length,0);
 const input=app.ids.get('search'),list=app.ids.get('searchSuggestions');
 input.value='matricula';input.listeners.input();
 assert.equal(list.hidden,false);assert.equal(input.attrs['aria-expanded'],'true');
 api.chooseSearchSuggestion(0);
 assert.equal(input.value,product.name);assert.equal(list.hidden,true);
 assert.match(app.ids.get('tusneResults').innerHTML,/Matrícula/);
});


test('database categories filter API concepts, survive reload and reject unknown categories',async()=>{
 const app=await boot('catalog',{catalog:[...fixture,{...fixture[0],id:14,name:'Carné de biblioteca',category:'servicios_administrativos',category_name:'Servicios administrativos'}]});
 const api=app.context.marketTest;
 api.elegirCategoria('servicios_administrativos');
 assert.match(app.ids.get('tusneResults').innerHTML,/Carné de biblioteca/);
 assert.doesNotMatch(app.ids.get('tusneResults').innerHTML,/Prospecto de admisión/);
 assert.equal(app.ids.get('catalogResultsTitle').textContent,'Servicios administrativos');
 await api.cargarCatalogo();
 assert.equal(app.ids.get('catalogResultsTitle').textContent,'Servicios administrativos');
 api.elegirCategoria('tesis_grados');
 assert.equal(api.tusneCategories.some(category=>category.id==='tesis_grados'),false);
 assert.equal(app.ids.get('catalogResultsTitle').textContent,'Servicios administrativos');
 api.elegirCategoria('all');
 assert.match(app.ids.get('tusneResults').innerHTML,/Prospecto de admisión/);
 const login=await boot('login');login.context.marketTest.elegirCategoria('tramites');
 assert.deepEqual(login.assigned,['/tienda/catalogo?category=tramites']);
 assert.deepEqual(Array.from(api.tusneCategories,category=>category.name),['Admisión','Matrícula y pensiones','Servicios administrativos']);
});

test('catalog search remains visible and Escape dismisses suggestions',async()=>{
 const app=await boot('catalog');const form=app.ids.get('headerSearch');
 // Header layout is supplied by Blade; this VM tests the input interactions.
 form.hidden=false;
 app.ids.get('search').value='matricula';app.ids.get('search').listeners.input();
 assert.match(app.ids.get('tusneResults').innerHTML,/Matrícula/);
 form.listeners.keydown({key:'Escape',preventDefault(){}});
 assert.equal(form.hidden,false);
 assert.equal(app.ids.get('searchSuggestions').hidden,true);
});

test('store login uses the four penguin states and honors reduced motion',()=>{
 const view=read('resources/views/modules/usuarios/login.blade.php');
 const css=read('public/css/undc-login.css');
 const script=read('public/js/undc-login-pinguino.js');
 for(const state of ['normal','ojos-cerrados','triste','celebrando'])assert.ok(fs.existsSync(path.join(root,'public/assets/login',`pinguino-${state}.webp`)));
 assert.match(view,/data-login-penguin/);
 assert.match(css,/transform-origin:50% 100%/);
 assert.doesNotMatch(view,/class="botw"|<svg width="0"/);
 assert.match(css,/portada-otia-pinguino\{display:none\}/);
 assert.match(script,/3800/);
 assert.match(script,/160/);
 assert.match(script,/1700/);
 assert.match(script,/prefers-reduced-motion/);
 assert.match(script,/aria-pressed/);
});



test('category filters and labels are built from the API category code and name',async()=>{
 const app=await boot('catalog',{catalog:[{...fixture[0],category:'codigo_real_a',category_name:'Nombre oficial A'},{...fixture[1],category:'codigo_real_b',category_name:'Nombre oficial B'}]});
 const api=app.context.marketTest;
 assert.deepEqual(Array.from(api.tusneCategories,category=>category.name),['Nombre oficial A','Nombre oficial B']);
 api.elegirCategoria('codigo_real_b');
 assert.equal(app.ids.get('catalogResultsTitle').textContent,'Nombre oficial B');
 assert.match(app.ids.get('tusneResults').innerHTML,/Matrícula de Maestría/);
 assert.doesNotMatch(app.ids.get('tusneResults').innerHTML,/Prospecto de admisión/);
 api.elegirCategoria('all');
 assert.equal(app.ids.get('visibleConceptCount').textContent,'Mostrando 2 de 2 trámites');
});

test('product cards contain category illustration, name and formatted reference price',async()=>{
 const app=await boot('catalog',{catalog:[{...fixture[0],reference_amount:'300.00'}]});
 const html=app.ids.get('tusneResults').innerHTML;
 assert.match(html,/catalog-product-image/);
 assert.match(html,/catalog-product-name/);
 assert.match(html,/Información oficial del proceso de admisión\./);
 assert.doesNotMatch(html,/store-card-category|store-card-code|Servicios administrativos|Cód\. 6\.15/);
 assert.match(html,/catalog-product-price">S\/ 300\.00</);
 for(const removed of ['category-tag','concept-description','concept-icon','concept-actions','data-catalog-cart','Ver detalles</','Importe</'])assert.ok(!html.includes(removed),removed);
 app.context.marketTest.abrirDetalleDelTramite('12');
 assert.equal(app.ids.get('conceptDialog').open,true);
 const detail=app.ids.get('conceptDialogContent').innerHTML;
 assert.match(detail,/Concepto de prueba/);
 assert.match(detail,/<small>Precio<\/small>/);
 assert.match(detail,/No disponible por ahora/);
 assert.doesNotMatch(detail,/Importe referencial|tarifa referencial|No habilitado para pago/);
 assert.match(detail,/data-catalog-cart="12"/);
});
test('detail uses checkout availability, optional note and complete description',async()=>{
 const description='Descripción completa del trámite con requisitos y detalles.';
 const app=await boot('catalog',{catalog:[{...fixture[0],code:'OTHER',description,checkout_enabled:true,note:'Nota de prueba'}]});
 const card=app.ids.get('tusneResults').innerHTML;
 assert.match(card,/catalog-product-description/);assert.match(card,/Descripción completa del trámite con requisitos y detalles\./);
 assert.doesNotMatch(card,/Descripción completa del trámite con requisitos y detalles\. Requisitos/);
 app.context.marketTest.abrirDetalleDelTramite('12');const detail=app.ids.get('conceptDialogContent').innerHTML;
 assert.match(detail,/Disponible para pago en línea/);assert.match(detail,/<small>Precio<\/small>/);
 assert.match(detail,/Descripción completa del trámite con requisitos y detalles/);assert.match(detail,/Nota de prueba/);
 assert.match(detail,/dialog-product-image[\s\S]*dialog-product-copy/);
 assert.doesNotMatch(detail,/Importe referencial|Esta tarifa referencial|No habilitado para pago/);
 const withoutDescription=await boot('catalog',{catalog:[{...fixture[0],code:'OTHER',description:'',checkout_enabled:false,note:''}]});
 assert.doesNotMatch(withoutDescription.ids.get('tusneResults').innerHTML,/catalog-product-description/);
 withoutDescription.context.marketTest.abrirDetalleDelTramite('12');
 assert.doesNotMatch(withoutDescription.ids.get('conceptDialogContent').innerHTML,/dialog-note|dialog-description/);
});
test('card description falls back to its first sentence and code map stays concise',async()=>{
 const app=await boot('catalog',{catalog:[{...fixture[0],code:'OTHER',description:'Primera frase útil. Segunda oración más larga que no debe salir.'},{...fixture[1],code:'6.2',description:'Descripción larga que no debe sustituir el texto aprobado.'}]});
 const html=app.ids.get('tusneResults').innerHTML;
 assert.match(html,/Primera frase útil\./);assert.doesNotMatch(html,/Segunda oración más larga/);
 assert.match(html,/Credencial para usar la biblioteca de la UNDC\./);assert.doesNotMatch(html,/Descripción larga que no debe sustituir/);
});
for(const amount of [null,undefined,'',-1,'-1.00','<script>','NaN',true])test('invalid reference amount stays pending: '+String(amount),async()=>{
 const app=await boot('catalog',{catalog:[{...fixture[0],reference_amount:amount}]});
 assert.match(app.ids.get('tusneResults').innerHTML,/Por confirmar/);
});
test('zero reference amount is displayed without enabling checkout',async()=>{
 const app=await boot('catalog',{catalog:[{...fixture[0],reference_amount:'0.00',checkout_enabled:false}]});
 assert.match(app.ids.get('tusneResults').innerHTML,/catalog-product-price">S\/ 0\.00</);
 assert.ok(!app.calls.some(call=>call.url.includes('/pagos')));
});


test('the top navigation is the only category menu and filtering still renders products',async()=>{
 const app=await boot('catalog');
 assert.equal(app.ids.has('catalogFilters'),false);
 assert.ok(!app.html.includes('data-category-filter='));
 assert.ok(app.context.marketTest.tusneCategories.some(category=>category.id==='matricula_pensiones'));
 app.context.marketTest.elegirCategoria('matricula_pensiones');
 assert.match(app.ids.get('tusneResults').innerHTML,/Matrícula de Maestría/);
 assert.doesNotMatch(app.ids.get('tusneResults').innerHTML,/Prospecto de admisión/);
 assert.equal(app.ids.get('catalogResultsTitle').textContent,'Matrícula y pensiones');
 app.context.marketTest.elegirCategoria('all');
 assert.equal(app.ids.get('visibleConceptCount').textContent,'Mostrando 2 de 2 trámites');
});


test('category buttons and title are positioned below the measured sticky header',async()=>{
 const app=await boot('catalog'),scrolled=[];
 app.context.window.innerHeight=768;
 app.context.window.scrollY=200;
 app.context.window.scrollTo=options=>scrolled.push(options);
 app.context.window.matchMedia=()=>({matches:true});
 const query=app.context.document.querySelector;
 app.context.document.querySelector=s=>s==='.catalog-results-heading'?{getBoundingClientRect:()=>({top:500})}:s==='.portada-header'?{getBoundingClientRect:()=>({height:144})}:query(s);
 app.ids.get('storeCategoryChips').getBoundingClientRect=()=>({top:430});
 app.context.marketTest.elegirCategoria('matricula_pensiones');
 assert.equal(scrolled.at(-1).top,474);
 assert.equal(scrolled.at(-1).behavior,'instant');
 assert.equal(app.ids.get('tusneCatalog').style.minHeight,'612px');
 app.context.marketTest.elegirCategoria('all');
 assert.equal(scrolled.at(-1).top,0);
 assert.equal(app.ids.get('tusneCatalog').style.minHeight,'');
});


test('cart displays API names and loads published catalogue data for header suggestions',async()=>{
 const cart={items:[{id:1,catalog_item_id:101,slug:'posgrado-6-15',name:'Matrícula de Doctorado',reference_amount:'125.10',quantity:2},{id:2,catalog_item_id:102,name:'Prospecto',reference_amount:'10.25',quantity:1}],items_count:3,checkout_enabled:false,total_amount:null};
 const app=await boot('cart',{cart});
 const rows=app.ids.get('cartRows').children;
 assert.equal(rows[0].children[1].children[0].textContent,'Matrícula de Doctorado');
 assert.equal(rows[0].children[0].textContent,'01');
 assert.equal(rows[0].children[1].children[1].textContent,'Posgrado · Cantidad 2');
 assert.equal(app.ids.get('cartTotalCount').textContent,'2 trámites');
 assert.match(rows[0].children[2].children[0].textContent,/250[,.]20/);
 assert.match(app.ids.get('cartSummaryEstimate').textContent,/260[,.]45/);
 assert.ok(app.calls.some(call=>call.url.includes('/catalogo?office_id=')));
 assert.equal(cart.total_amount,null);assert.equal(cart.checkout_enabled,false);
 await app.context.marketTest.quitarTramiteDelCarrito(1);
 assert.equal(app.ids.get('cartRows').children.length,0);
 assert.equal(app.ids.get('sideContinue').disabled,true);
 assert.match(app.ids.get('cartSummaryEstimate').textContent,/0[,.]00/);
});
test('cart never invents a total when a reference amount is missing or invalid',async()=>{
 for(const amount of [null,undefined,'-1.00','<script>','',true]){
  const app=await boot('cart',{cart:{items:[{id:1,catalog_item_id:101,name:'Concepto',reference_amount:amount,quantity:1}],items_count:1}});
  assert.equal(app.ids.get('cartSummaryEstimate').textContent,'Por confirmar');
  assert.equal(app.ids.get('cartRows').children[0].children[2].children[0].textContent,'Por confirmar');
 }
});


test('payment review retains cart reference amounts and quantities before the approved quote',async()=>{
 const cart={id:7,items:[{id:1,catalog_item_id:101,name:'<script>Concepto</script>',reference_amount:'125.10',quantity:2},{id:2,catalog_item_id:102,name:'Prospecto',reference_amount:'10.25',quantity:1}],items_count:3,checkout_enabled:false,total_amount:null};
 const app=await boot('cart',{cart});
 await app.context.marketTest.mostrarRevisionDelPedido();
 const rows=app.ids.get('paymentPreviewItems').children;
 assert.equal(rows[0].children[0].textContent,'<script>Concepto</script>');
 assert.equal(rows[0].children[0].children[0].textContent,'Posgrado · Cantidad 2');
 assert.equal(rows[0].children[1].textContent,app.ids.get('cartRows').children[0].children[2].children[0].textContent);
 assert.match(rows[0].children[1].textContent,/250[,.]20/);
 assert.equal(app.ids.get('paymentPreviewTotal').textContent,app.ids.get('cartSummaryEstimate').textContent);
 assert.match(app.ids.get('paymentPreviewTotal').textContent,/260[,.]45/);
 assert.equal(cart.total_amount,null);assert.equal(cart.checkout_enabled,false);
 assert.equal(app.ids.get('paymentBuyerInitials').textContent,'AT');
 assert.equal(app.ids.get('paymentBuyerDocument').textContent,'DNI •••• 5678');
 assert.equal(app.ids.get('paymentSelectionCount').textContent,'2 trámites');
});
test('payment review keeps unknown totals pending instead of showing a partial sum',async()=>{
 for(const amount of [null,undefined,'-1.00','<script>','',true]){
  const app=await boot('cart',{cart:{items:[{id:1,catalog_item_id:101,name:'Disponible',reference_amount:'10.25',quantity:1},{id:2,catalog_item_id:102,name:'Pendiente',reference_amount:amount,quantity:1}],items_count:2}});
  await app.context.marketTest.mostrarRevisionDelPedido();
  assert.match(app.ids.get('paymentPreviewItems').children[0].children[1].textContent,/10[,.]25/);
  assert.equal(app.ids.get('paymentPreviewItems').children[1].children[1].textContent,'Por confirmar');
  assert.equal(app.ids.get('paymentPreviewTotal').textContent,'Por confirmar');
 }
});


test('linked cart accepts another concept from catalog using the owner session',async()=>{
 const cart={id:55,items:[{id:1,catalog_item_id:12,quantity:1}],items_count:1};
 const app=await boot('catalog',{authenticated:true,owned:true,cart});
 await app.context.marketTest.agregarTramiteAlCarrito('13');
 const call=app.calls.find(call=>call.url.endsWith('/items')&&call.method==='POST');
 assert.ok(call);assert.equal(call.headers.Authorization,undefined);
 assert.equal(call.credentials,'same-origin');assert.equal(call.headers['X-CSRF-TOKEN'],'csrf');
 assert.equal(cart.items.length,2);assert.equal(cart.items_count,2);
 assert.equal(app.calls.filter(call=>call.url.endsWith('/carritos')&&call.method==='POST').length,0);
});
test('empty linked cart is reused and its remove action stays available',async()=>{
 const cart={id:55,items:[],items_count:0};
 const app=await boot('cart',{authenticated:true,owned:true,cart});
 assert.equal(app.calls.filter(call=>call.url.endsWith('/carritos')&&call.method==='POST').length,0);
 // Removing from a restored linked cart uses session identity as well.
 await app.context.marketTest.quitarTramiteDelCarrito(1);
 const call=app.calls.find(call=>call.method==='DELETE');
 assert.equal(call.headers.Authorization,undefined);
 assert.equal(call.credentials,'same-origin');
});

test('home page has no duplicated ids and keeps only the header search',()=>{
 const {execFileSync}=require('node:child_process');
 const code="require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();echo $app->handle(Illuminate\\Http\\Request::create('/'))->getContent();";
 const html=execFileSync('php',['-r',code],{cwd:root,encoding:'utf8',maxBuffer:20*1024*1024,env:{...process.env,SESSION_DRIVER:'array',CACHE_STORE:'array'}});
 const ids=[...html.matchAll(/\bid="([^"]+)"/g)].map(m=>m[1]);
 const duplicated=[...new Set(ids.filter((id,i)=>ids.indexOf(id)!==i))];
 assert.deepEqual(duplicated,[],'ids repetidos en /: '+duplicated.join(', '));
 assert.ok(ids.includes('portadaHeaderSearch'));
 assert.doesNotMatch(html,/heroSearch|heroSearchInput|heroSearchSuggestions|Buscar por nombre o código/);
 assert.doesNotMatch(read('public/css/undc-portada.css'),/portada-search/);
 assert.match(read('resources/views/modules/catalogo/catalogo.blade.php'),/id="search"[^>]*placeholder="Buscar por nombre o código"/);
 assert.doesNotMatch(html,/Cada trámite muestra la información disponible/);
});
