(()=>{'use strict';
const $=id=>document.getElementById(id), csrf=document.querySelector('meta[name="csrf-token"]').content;
const marketPage=document.body.dataset.marketPage||'catalog';
const isMarketHome=!!document.getElementById('marketHome');
const marketRoutes={catalog:'/tienda/catalogo',cart:'/tienda/carrito',login:'/tienda/login'};
const state={token:sessionStorage.getItem('undc_cart_token'),cart:null,owned:false,profile:null,office:sessionStorage.getItem('undc_office_id')||'',catalog:[],screen:marketPage,authenticated:false};
const themeButtons=document.querySelectorAll('[data-theme-toggle]');
function aplicarTema(theme){const light=theme==='light';document.body.classList.toggle('light-mode',light);document.querySelectorAll('[data-theme-light-src][data-theme-dark-src]').forEach(image=>{const lightSrc=image.dataset.themeLightSrc,darkSrc=image.dataset.themeDarkSrc;image.onerror=()=>{image.onerror=null;image.src=lightSrc};image.src=light?lightSrc:darkSrc});themeButtons.forEach(button=>{button.setAttribute('aria-pressed',String(!light));const label=button.querySelector('.theme-label');if(label)label.textContent=light?'Modo claro':'Modo oscuro'});}
aplicarTema(document.body.classList.contains('ux-page')||localStorage.getItem('undc_theme')==='light'?'light':'dark');
themeButtons.forEach(button=>button.addEventListener('click',()=>{const theme=document.body.classList.contains('light-mode')?'dark':'light';localStorage.setItem('undc_theme',theme);aplicarTema(theme)}));
const toast=(message,error=false)=>{const node=$('toast');node.textContent=message;node.className='toast show'+(error?' error':'');clearTimeout(toast.timer);toast.timer=setTimeout(()=>node.classList.remove('show'),4700)};
const api=async(path,method='GET',body=null,auth=false)=>{
const headers={Accept:'application/json','X-CSRF-TOKEN':csrf,...(body?{'Content-Type':'application/json'}:{}),...(auth&&state.token?{Authorization:'Bearer '+state.token}:{})};
const res=await fetch(path,{method,credentials:'same-origin',headers,...(body?{body:JSON.stringify(body)}:{})});
const json=await res.json().catch(()=>({}));
if(!res.ok){const error=new Error(json.message||'No se pudo completar la operación.');error.status=res.status;error.errors=json.errors;throw error}return json.data;
};
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let tusneCategories=[];
// Publications come exclusively from the API. Old reference selections are not purchases.
let tusneConcepts=[];
let catalogLoading=true,catalogFailed=false;
let tusneCategory='all';
let catalogRequest=0;
let cartRequest=null;
const pendingItems=new Set();
const obtenerTextoEnEspanol=es=>es;
const buscarCategoria=id=>tusneCategories.find(category=>category.id===String(id||''))||null;
const obtenerCategoriaDelTramite=item=>buscarCategoria(item.category)||{id:'',name:'',en:'',color:'#6f8f77'};
const catalogCardDescriptions={
 '6.1':'Registra tu solicitud en la Escuela de Posgrado.','6.2':'Credencial para usar la biblioteca de la UNDC.','6.3':'Tus asignaturas y notas del doctorado.','6.4':'Tus asignaturas y notas de la maestría.','6.5':'Certifica que terminaste tu plan de estudios.','6.6':'Certifica que estudias en la Escuela de Posgrado.','6.7':'Certifica tu ingreso a un programa de posgrado.','6.8':'Certifica que estás al día en tus pagos.','6.9':'Reconoce un curso aprobado en otro programa.','6.10':'Para rendir el examen de admisión.','6.11':'Inscripción en las asignaturas del doctorado.','6.12':'Inscripción en las asignaturas de la maestría.','6.13':'Trámite para obtener el grado de Doctor.','6.14':'Trámite para obtener el grado de Maestro.','6.15':'Información oficial del proceso de admisión.','6.16':'Recargo por matrícula fuera de plazo (doctorado).','6.17':'Recargo por matrícula fuera de plazo (maestría).','6.18':'Continúa aquí un posgrado de otra universidad.','6.19':'Cámbiate a otro programa afín de la UNDC.','6.20':'Pago mensual de tu programa de doctorado.','6.21':'Pago mensual de tu programa de maestría.','6.22':'Revisión de similitud de tu trabajo con Turnitin.','6.24':'Registro oficial de tu proyecto de tesis.','6.25':'Designación del jurado de tu tesis.'
};
function obtenerDescripcionCorta(item){if(catalogCardDescriptions[String(item.code)])return catalogCardDescriptions[String(item.code)];const description=obtenerDescripcionCompleta(item);return description.match(/^[\s\S]*?[.!?](?:\s|$)/)?.[0].trim()||description.trim()}
// Los nombres del catálogo institucional llegan en MAYÚSCULAS: se muestran en formato de oración.
function quitarMayusculasDelNombre(value){const text=String(value??'').trim();if(!text||text!==text.toLocaleUpperCase('es-PE'))return text;const lower=text.toLocaleLowerCase('es-PE');return lower.charAt(0).toLocaleUpperCase('es-PE')+lower.slice(1)}
function armarCategoriasDelCatalogo(items){
 const names=new Map();
 items.forEach(item=>{if(item.category&&item.category_name&&!names.has(item.category))names.set(item.category,item.category_name)});
 const palette=['#287a55','#276b91','#8060a8','#9a7130','#8b4f59','#527c80'];
 tusneCategories=Array.from(names,([id,name],index)=>({id,name,en:name,color:palette[index%palette.length]}));
}
function obtenerDescripcionCompleta(item,category=buscarCategoria(item.category)){const description=item.description||item.descriptionEn;return description||''}
function obtenerIconoDelCarrito(){return '<svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="9" cy="20" r="1.5"/><circle cx="19" cy="20" r="1.5"/><path d="M3 4h2l2.5 11h11l2-8H6"/></svg>'}
function formatearPrecioDelTramite(item){
 const amount=item.reference_amount;
 if(typeof amount!=='string'||!/^\d+(?:\.\d{1,2})?$/.test(amount))return obtenerTextoEnEspanol('Por confirmar','To be confirmed');
 const value=Number(amount);
 return Number.isFinite(value)?'S/ '+value.toLocaleString('es-PE',{minimumFractionDigits:2,maximumFractionDigits:2}):obtenerTextoEnEspanol('Por confirmar','To be confirmed');
}
const categoryArt={admision:'admision',admission:'admision',matricula_pensiones:'matricula-y-pensiones',tuition:'matricula-y-pensiones',tramites:'tramites-academicos',tramites_academicos:'tramites-academicos',transfers:'tramites-academicos',certificates:'certificados-y-constancias',degrees:'tesis-y-grados',administrative:'servicios-administrativos',certificados_constancias:'certificados-y-constancias',tesis_grados:'tesis-y-grados',servicios_administrativos:'servicios-administrativos'};
const categoryIcons={admision:'M2 9l10-5 10 5-10 5zM6 11.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-4.5',matricula_pensiones:'M4 6h16v14H4zM4 10h16M8 3v5M16 3v5',tramites:'M7 3h8l4 4v14H7zM15 3v4h4M10 12h6M10 16h6',certificados_constancias:'M12 3a5 5 0 1 0 0 10 5 5 0 0 0 0-10zM8.5 12.5L7 21l5-3 5 3-1.5-8.5',tesis_grados:'M4 5.5C4 4.7 4.7 4 5.5 4H20v14H5.5A1.5 1.5 0 0 0 4 19.5zM4 19.5A1.5 1.5 0 0 0 5.5 21H20',servicios_administrativos:'M4 21V8l8-5 8 5v13zM9 21v-6h6v6'};
function obtenerImagenDeCategoria(id){return '/assets/portada/'+(categoryArt[id]||'servicios-administrativos')+'.svg'}
function crearTarjetaDeTramite(item,category=obtenerCategoriaDelTramite(item)){
 const name=obtenerTextoEnEspanol(item.name,item.en);
 const added=(state.cart?.items||[]).some(line=>String(line.catalog_item_id)===String(item.id));
 const fallback=obtenerImagenDeCategoria(category.id||item.category), photo=typeof item.image_url==='string'?item.image_url.trim():'';
 const description=obtenerDescripcionCorta(item);
 return '<article class="tusne-concept catalog-product'+(added?' is-in-cart':'')+'"><button class="catalog-product-link" type="button" data-concept-detail="'+esc(item.id)+'" aria-haspopup="dialog" aria-label="'+esc(obtenerTextoEnEspanol('Ver más sobre ','See more about ')+name)+'"><span class="catalog-product-image"><img src="'+esc(photo||fallback)+'" data-fallback="'+esc(fallback)+'" alt="'+esc(name)+'" width="140" height="112" loading="lazy" decoding="async" onerror="this.onerror=null;this.src=this.dataset.fallback"></span><span class="catalog-product-copy"><span class="catalog-product-name">'+esc(name)+'</span>'+(description?'<span class="catalog-product-description">'+esc(description)+'</span>':'')+'<span class="catalog-product-more" aria-hidden="true">'+esc(obtenerTextoEnEspanol('Ver más →','See more →'))+'</span></span></button><div class="store-card-bottom"><span class="catalog-product-price">'+esc(item.price)+'</span><button class="store-card-add" type="button" data-store-cart="'+esc(item.id)+'" aria-label="'+esc(obtenerTextoEnEspanol(added?'Quitar ':'Agregar ',added?'Remove ':'Add ')+name)+'" aria-pressed="'+String(added)+'"><span aria-hidden="true">'+(added?'✓':'+')+'</span> '+esc(obtenerTextoEnEspanol(added?'Quitar':'Agregar',added?'Remove':'Add'))+'</button></div></article>';
}
const quitarTildesYMayusculas=value=>String(value||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase().trim();
function coincideConLaBusqueda(item,query){const category=buscarCategoria(item.category);const searchable=quitarTildesYMayusculas([item.name,item.en,item.code||item.id,item.description,item.descriptionEn,category?.name,category?.en].join(' '));return quitarTildesYMayusculas(query).split(/\s+/).filter(Boolean).every(word=>searchable.includes(word))}
function buscarEnElCatalogo(reveal=false){
 if(isMarketHome){if(reveal)window.location.assign('/tienda/catalogo?q='+encodeURIComponent($('search')?.value.trim()||''));return;}
 if(marketPage!=='catalog'){window.location.assign('/tienda/catalogo?q='+encodeURIComponent($('search')?.value.trim()||''));return}
 tusneCategory='all';mostrarCatalogo();
 if(reveal){cambiarVistaPrincipal('catalogs');const results=$('tusneCatalog');results?.scrollIntoView({behavior:'smooth',block:'start'});const title=$('catalogResultsTitle');title?.setAttribute('tabindex','-1');title?.focus({preventScroll:true})}
}
function crearTarjetaDestacada(item,index){
 const category=obtenerCategoriaDelTramite(item);
 const normalized=String(item.name||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase();
 const band=!category.id?'c':(category.id==='matricula_pensiones'?(normalized.includes('pension')?'p':'m'):(category.id==='certificados_constancias'||category.id==='tesis_grados'||category.id==='servicios_administrativos'?'c':'m'));
 const label=category.name;
 const added=(state.cart?.items||[]).some(line=>String(line.catalog_item_id)===String(item.id));
 const li=document.createElement('li');li.style.animationDelay=(index*.06)+'s';
 const article=document.createElement('article');article.className='pay prod';article.style.cssText='display:flex;flex-direction:column;width:100%;border-radius:24px;background:#fff;border:1px solid #dbe7d8;overflow:hidden';
 const panel=document.createElement('div');panel.className='pv '+band;
 if(label){const tag=document.createElement('span');tag.className='pv-label';tag.textContent=label;panel.append(tag);}
 if(typeof item.image_url==='string'&&item.image_url.trim()){
  const image=document.createElement('img');image.className='pv-image';image.src=item.image_url.trim();image.alt='';image.loading='lazy';panel.append(image);
 }else{
  const icon=document.createElement('span');icon.className='pvi';icon.setAttribute('aria-hidden','true');
  const icons={
   m:'<svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9l10-5 10 5-10 5z"></path><path d="M6 11v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"></path></svg>',
   p:'<svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="3"></rect><path d="M2 10h20M6 15h4"></path></svg>',
   c:'<svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2h8l5 5v15H6z"></path><path d="M14 2v5h5M9 13h7M9 17h7"></path></svg>'
  };
  icon.innerHTML=icons[band];panel.append(icon);
 }
 const content=document.createElement('div');content.className='card-content';
 const copy=document.createElement('div');copy.className='card-copy';
 const title=document.createElement('h3');title.className='disp';title.textContent=obtenerTextoEnEspanol(item.name,item.en);
 const office=document.createElement('span');office.className='card-office';office.textContent=item.office?.name||obtenerTextoEnEspanol('Oficina responsable no especificada','Responsible office not specified');
 copy.append(title,office);
 const facts=document.createElement('div');facts.className='card-facts';
 const price=document.createElement('span');price.className='card-price';price.textContent=item.price||obtenerTextoEnEspanol('Por confirmar','To be confirmed');
 if(item.code){const code=document.createElement('span');code.className='card-code';code.textContent='Cód. '+item.code;facts.append(price,code);}else{facts.append(price);}
 const button=document.createElement('button');button.type='button';button.className='btn card-add';button.dataset.storeCart=String(item.id);button.setAttribute('aria-pressed',String(added));
 button.innerHTML=added?'<span>Agregado</span><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"></path></svg>':'<span>Agregar al carrito</span><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>';
 content.append(copy,facts,button);article.append(panel,content);li.append(article);
 return li;
}
function mostrarCatalogo(){
 const featured=$('homeFeaturedCards');
 if(featured){
  featured.replaceChildren();
  const count=$('homeFeaturedCount');
  if(catalogLoading){if(count)count.textContent=obtenerTextoEnEspanol('Cargando trámites disponibles…','Loading available services…');const li=document.createElement('li');const p=document.createElement('p');p.className='catalog-loading';p.textContent=obtenerTextoEnEspanol('Cargando trámites disponibles…','Loading available services…');li.append(p);featured.append(li);}
  else if(catalogFailed){if(count)count.textContent=obtenerTextoEnEspanol('Catálogo no disponible','Catalogue unavailable');const li=document.createElement('li');const p=document.createElement('p');p.className='catalog-loading';p.textContent=obtenerTextoEnEspanol('No se pudo cargar el catálogo. Reintenta en el catálogo completo.','Could not load the catalogue. Retry in the full catalogue.');li.append(p);featured.append(li);}
  else{
   const preview=tusneConcepts.slice(0,4);
   if(count)count.textContent=obtenerTextoEnEspanol('Mostrando '+preview.length+' de '+tusneConcepts.length+' trámites disponibles','Showing '+preview.length+' of '+tusneConcepts.length+' available services');
   preview.forEach((item,index)=>featured.append(crearTarjetaDestacada(item,index)));
   if(!preview.length){const li=document.createElement('li');const p=document.createElement('p');p.className='catalog-loading';p.textContent=obtenerTextoEnEspanol('No hay trámites publicados para esta oficina.','No services are published for this office.');li.append(p);featured.append(li);}
  }
 }

mostrarBotonesDeCategoria();
if(!$('tusneResults'))return;
const query=$('search')?.value.trim()||'';
const visible=tusneConcepts.filter(item=>(tusneCategory==='all'||item.category===tusneCategory)&&coincideConLaBusqueda(item,query));
const groups=(tusneCategory==='all'?tusneCategories:[buscarCategoria(tusneCategory)]).filter(Boolean).map(category=>({category,items:visible.filter(item=>item.category===category.id)})).filter(group=>group.items.length);
const uncategorized=tusneCategory==='all'?visible.filter(item=>!buscarCategoria(item.category)):[];
// Solo se anima la entrada cuando cambia lo que se muestra (filtro, búsqueda, idioma); al agregar o quitar del carrito no.
const resultsKey=[tusneCategory,query,catalogLoading,catalogFailed,visible.map(item=>item.id).join(',')].join('|');
$('tusneResults').classList.toggle('is-refresh',mostrarCatalogo.lastKey===resultsKey);mostrarCatalogo.lastKey=resultsKey;
if($('tusneResults').classList.contains('is-refresh')&&$('tusneResults').children.length){
 // Mismo contenido: solo se actualiza el estado del botón de cada tarjeta, sin volver a crear imágenes (evita el parpadeo).
 const fresh=document.createElement('div');fresh.innerHTML=groups.map(({category,items})=>items.map(item=>crearTarjetaDeTramite(item,category)).join('')).join('');
 fresh.querySelectorAll('.catalog-product').forEach(card=>{const id=card.querySelector('[data-store-cart]')?.dataset.storeCart;const old=id&&$('tusneResults').querySelector('[data-store-cart="'+CSS.escape(id)+'"]')?.closest('.catalog-product');if(!old)return;old.classList.toggle('is-in-cart',card.classList.contains('is-in-cart'));const oldBtn=old.querySelector('.store-card-add'),newBtn=card.querySelector('.store-card-add');if(oldBtn&&newBtn&&oldBtn.outerHTML!==newBtn.outerHTML)oldBtn.replaceWith(newBtn);});
} else {
$('tusneResults').innerHTML=groups.map(({category,items})=>'<section class="category-result-group" style="--category-color:'+category.color+'"><div class="concept-grid">'+items.map(item=>crearTarjetaDeTramite(item,category)).join('')+'</div></section>').join('')+(uncategorized.length?'<section class="category-result-group"><div class="concept-grid">'+uncategorized.map(item=>crearTarjetaDeTramite(item)).join('')+'</div></section>':'');
}
$('tusneResults').hidden=!visible.length;$('tusneEmpty').hidden=!!visible.length||catalogLoading||catalogFailed;
document.querySelectorAll('#tusneResults .catalog-product').forEach((card,index)=>card.style.setProperty('--catalog-card-index',String(index)));
$('visibleConceptCount').textContent=obtenerTextoEnEspanol('Mostrando '+visible.length+' de '+tusneConcepts.length+' trámites','Showing '+visible.length+' of '+tusneConcepts.length+' services');
 if(catalogLoading||catalogFailed)$('visibleConceptCount').textContent=obtenerTextoEnEspanol(catalogFailed?'Catálogo no disponible':'Cargando catálogo…',catalogFailed?'Catalogue unavailable':'Loading catalogue…');
 if($('storeShowAll'))$('storeShowAll').textContent=obtenerTextoEnEspanol('Ver los '+tusneConcepts.length+' trámites','View all '+tusneConcepts.length+' services');
const selected=tusneCategory==='all'?null:buscarCategoria(tusneCategory);$('catalogResultsTitle').textContent=selected?obtenerTextoEnEspanol(selected.name,selected.en):obtenerTextoEnEspanol('Todos los trámites','All services');
}
let conceptDetailTrigger=null,conceptDialogPreviousOverflow='';
function abrirDetalleDelTramite(id){const item=tusneConcepts.find(concept=>String(concept.id)===String(id));if(!item)return;const category=obtenerCategoriaDelTramite(item),name=obtenerTextoEnEspanol(item.name,item.en),unit=item.unit?obtenerTextoEnEspanol(item.unit,item.unitEn):'',description=obtenerDescripcionCompleta(item,category),note=item.note?obtenerTextoEnEspanol(item.note,item.noteEn):'',added=(state.cart?.items||[]).some(line=>String(line.catalog_item_id)===String(item.id)),available=item.checkout_enabled===true,fallback=obtenerImagenDeCategoria(category.id||item.category),photo=typeof item.image_url==='string'?item.image_url.trim():'',dialog=$('conceptDialog');$('conceptDialogContent').innerHTML='<div class="dialog-product-image"><img src="'+esc(photo||fallback)+'" data-fallback="'+esc(fallback)+'" alt="" onerror="this.onerror=null;this.src=this.dataset.fallback"></div><div class="dialog-product-copy">'+(category.name?'<span class="dialog-category">'+esc(category.name)+'</span>':'')+'<h2 id="conceptDialogTitle">'+esc(name)+'</h2><p class="dialog-code">'+esc(obtenerTextoEnEspanol('Código ','Code '))+esc(item.code||item.id)+'</p>'+(description?'<p class="dialog-description">'+esc(description)+'</p>':'')+'<div class="dialog-facts"><div class="dialog-fact dialog-price"><small>'+esc(obtenerTextoEnEspanol('Precio','Price'))+'</small><strong>'+esc(item.price+(unit?' '+unit:''))+'</strong></div><div class="dialog-fact"><small>'+esc(obtenerTextoEnEspanol('Disponibilidad','Availability'))+'</small><strong>'+esc(obtenerTextoEnEspanol(available?'Disponible para pago en línea':'No disponible por ahora',available?'Available for online payment':'Not available right now'))+'</strong></div></div>'+(note?'<p class="dialog-note">'+esc(note)+'</p>':'')+'<button class="reference-add-button dialog-add-button" type="button" data-catalog-cart="'+esc(item.id)+'" aria-pressed="'+String(added)+'">'+obtenerIconoDelCarrito()+'<span>'+esc(obtenerTextoEnEspanol(added?'Quitar':'Agregar',added?'Remove':'Add'))+'</span></button></div>';dialog.style.setProperty('--dialog-color',category.color);conceptDialogPreviousOverflow=document.documentElement.style.overflow;document.documentElement.style.overflow='hidden';dialog.scrollTop=0;dialog.showModal();dialog.scrollTop=0}
function cambiarDePantalla(name){const page=['identity','review','payment'].includes(name)?'cart':name;if(page!==marketPage){window.location.assign(marketRoutes[page]||marketRoutes.catalog);return}state.screen=name;document.body.classList.toggle('market-cart-stage',name==='cart');document.body.classList.toggle('market-payment-view',name==='payment');document.body.classList.toggle('market-login-view',name==='login');document.body.classList.toggle('commerce-view',name!=='catalog');document.querySelectorAll('.screen').forEach(x=>x.classList.toggle('visible',x.dataset.screen===name));document.querySelector('.page-grid')?.classList.toggle('cart-view',name==='cart');document.querySelectorAll('.step').forEach((step,i)=>{const order=['catalog','cart','identity','review'];step.classList.toggle('active',order[i]===name);step.classList.toggle('done',order.indexOf(name)>i)});window.scrollTo({top:0,behavior:'smooth'});}
function mostrarBotonesDeCategoria(){
 const slots=document.querySelectorAll('#homeCatalogCategories,#storeCategoryChips,#storeCategoryTiles,#storeHeaderCategories,.nav-links');
 slots.forEach(slot=>{const all=document.createElement('a');all.href='/tienda/catalogo';all.dataset.categoryNav='all';all.textContent=obtenerTextoEnEspanol('Todos','All');slot.replaceChildren(all);tusneCategories.forEach(category=>{const link=document.createElement('a');link.href='/tienda/catalogo?category='+encodeURIComponent(category.id);link.dataset.categoryNav=category.id;const total=tusneConcepts.filter(item=>item.category===category.id).length;const path=categoryIcons[category.id];if(path){const icon=document.createElementNS?document.createElementNS('http://www.w3.org/2000/svg','svg'):null;if(icon&&icon.setAttribute){icon.setAttribute('viewBox','0 0 24 24');icon.setAttribute('aria-hidden','true');icon.innerHTML='<path d="'+path+'"/>';link.append(icon);}}const label=document.createElement('span');label.textContent=category.name;link.append(label);if(total){const count=document.createElement('span');count.className='chip-count';count.textContent=String(total);link.append(count);}slot.append(link);});});
 document.querySelectorAll('[data-category-nav]').forEach(link=>{const active=link.dataset.categoryNav===tusneCategory;link.classList.toggle('active',active);if(active)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');});
}
function bajarHastaLasCategorias(){
 const results=document.querySelector('.catalog-results-heading'),catalog=$('tusneCatalog');
 if(!results||!catalog)return;
 const headerHeight=document.querySelector('.portada-header')?.getBoundingClientRect().height||0;
 // Se detiene en los botones de categoría para que se vean junto con el título.
 const target=$('storeCategoryChips')||results;
 const gap=12;
 // Deja recorrido suficiente incluso cuando la categoría tiene una sola tarjeta.
 catalog.style.minHeight=Math.max(0,window.innerHeight-headerHeight-gap)+'px';
 const top=window.scrollY+target.getBoundingClientRect().top-headerHeight-gap;
 const reducedMotion=window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
 window.scrollTo({top:Math.max(0,top),behavior:reducedMotion?'instant':'smooth'});
}
function elegirCategoria(category,reveal=true){
 if(isMarketHome){window.location.assign('/tienda/catalogo?category='+encodeURIComponent(category));return;}
 category=String(category||'');
 if(marketPage!=='catalog'){window.location.assign('/tienda/catalogo?category='+encodeURIComponent(category));return;}
 if(category!=='all'&&!tusneCategories.some(item=>item.id===category))return;
 tusneCategory=category;if($('search'))$('search').value='';cerrarSugerencias();
 cambiarVistaPrincipal(category==='all'?'procedures':'catalogs');mostrarCatalogo();
 if(reveal){
  if(category==='all'){if($('tusneCatalog'))$('tusneCatalog').style.minHeight='';window.scrollTo({top:0,behavior:'smooth'})}
  else if(window.requestAnimationFrame)window.requestAnimationFrame(bajarHastaLasCategorias);
  else bajarHastaLasCategorias();
 }
}
function cambiarVistaPrincipal(name){document.querySelectorAll('[data-main-view]').forEach(view=>{view.hidden=view.dataset.mainView!==name});document.querySelectorAll('[data-main-view-link]').forEach(link=>{const active=link.dataset.mainViewLink===name;link.classList.toggle('active',active);if(active)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current')})}
function actualizarNumeroDelCarrito(){const n=(state.cart?.items_count||0);$('cartBadge').textContent=n;const cartLink=document.querySelector('.export-cart');if(cartLink)cartLink.setAttribute('aria-label',n===1?obtenerTextoEnEspanol('Mi carrito, 1 trámite','My cart, 1 service'):obtenerTextoEnEspanol('Mi carrito, '+n+' trámites','My cart, '+n+' services'));if($('drawerCartBadge'))$('drawerCartBadge').textContent=n;const mobileBadge=$('mobileCartBadge');if(mobileBadge)mobileBadge.textContent=n;if($('emptyBadge'))$('emptyBadge').textContent=n?obtenerTextoEnEspanol(n===1?'1 trámite seleccionado':'{n} trámites seleccionados',n===1?'1 service selected':'{n} services selected').replace('{n}',n):obtenerTextoEnEspanol('Aún no has agregado trámites','You have not added any services yet');}
function calcularCentimosDeLaFila(line){
  const value=line.reference_amount;
  if(typeof value!=='string'||!/^\d+(?:\.\d{1,2})?$/.test(value))return null;
  const [whole,fraction='']=value.split('.');
  const cents=Number(whole)*100+Number(fraction.padEnd(2,'0'));
  const total=cents*line.quantity;
  return Number.isSafeInteger(total)&&Number.isInteger(line.quantity)&&line.quantity>0?total:null;
}
const formatearCentimos=cents=>formatearPrecioDelTramite({reference_amount:(cents/100).toFixed(2)});
function calcularTotalDelCarrito(items){
 const amounts=items.map(calcularCentimosDeLaFila),total=amounts.reduce((sum,value)=>sum+(value??0),0);
 return items.length&&amounts.every(value=>value!==null)&&Number.isSafeInteger(total)?formatearCentimos(total):obtenerTextoEnEspanol('Por confirmar','To be confirmed');
}

// Importe animado: al cambiar el total (por ejemplo al quitar un trámite) la cifra sube o baja contando, en vez de saltar.
const amountTweens=new WeakMap();
function animarCambioDeMonto(element,text){
 if(!element)return;
 const running=amountTweens.get(element);if(running)cancelAnimationFrame(running.frame);
 const parse=value=>{const match=/^S\/\s*([\d.,]+)$/.exec(String(value).trim());return match?Number(match[1].replace(/,/g,'')):null};
 const from=parse(element.textContent),to=parse(text);
 if(from===null||to===null||from===to||typeof requestAnimationFrame!=='function'||window.matchMedia?.('(prefers-reduced-motion: reduce)').matches){element.textContent=text;amountTweens.delete(element);return}
 const format=value=>'S/ '+value.toLocaleString('es-PE',{minimumFractionDigits:2,maximumFractionDigits:2});
 const start=performance.now(),tween={frame:0};amountTweens.set(element,tween);
 const step=now=>{
  const progress=Math.min(1,(now-start)/700);
  element.textContent=progress===1?text:format(from+(to-from)*(1-Math.pow(1-progress,3)));
  if(progress<1)tween.frame=requestAnimationFrame(step);else amountTweens.delete(element);
 };
 tween.frame=requestAnimationFrame(step);
}

function mostrarCarritoLateral(){
 const list=$('storeCartLines');if(!list)return;
 const items=state.cart?.items||[];list.replaceChildren();
 $('storeCartCount').textContent=String(items.length);
 if($('storeCartTabCount'))$('storeCartTabCount').textContent=String(items.length);
 if($('storeCartTab'))$('storeCartTab').setAttribute('aria-label',items.length===1?'Mostrar carrito, 1 concepto':'Mostrar carrito, '+items.length+' conceptos');
 $('storeCartEmpty').hidden=items.length>0;
 animarCambioDeMonto($('storeCartTotal'),items.length?calcularTotalDelCarrito(items):formatearCentimos(0));
 $('storeCartContinue').disabled=!items.length;
 $('storeCartSummaryText').textContent=items.length===1?obtenerTextoEnEspanol('1 concepto','1 item'):obtenerTextoEnEspanol(items.length+' conceptos',items.length+' items');
 for(const line of items){
  const row=document.createElement('div');row.className='store-cart-line';
  const copy=document.createElement('div'),title=document.createElement('strong'),amount=document.createElement('span');
  title.textContent=line.name||tusneConcepts.find(item=>String(item.id)===String(line.catalog_item_id))?.name||line.slug||'Trámite';
  const cents=calcularCentimosDeLaFila(line);amount.textContent=cents===null?obtenerTextoEnEspanol('Por confirmar','To be confirmed'):formatearCentimos(cents);
  copy.append(title,amount);
  const remove=document.createElement('button');remove.type='button';remove.className='store-cart-remove';remove.textContent=obtenerTextoEnEspanol('Quitar','Remove');remove.setAttribute('aria-label',obtenerTextoEnEspanol('Quitar ','Remove ')+title.textContent);
  remove.onclick=async()=>{remove.disabled=true;await quitarTramiteDelCarrito(line.id);remove.disabled=false;};row.append(copy,remove);list.append(row);
 }
}

function mostrarCarrito(){
 const items=state.cart?.items||[];actualizarNumeroDelCarrito();mostrarCatalogo();mostrarCarritoLateral();
 if(!$('cartRows')){actualizarBotonContinuar();return}
 const count=items.length,cartIsEmpty=count===0;
 $('cartEmptyState').hidden=!cartIsEmpty;
 document.querySelector('.cart-review-panel').classList.toggle('is-empty',cartIsEmpty);
 document.querySelector('.page-grid').classList.toggle('cart-has-items',!cartIsEmpty);
 $('cartListHeading').hidden=cartIsEmpty;
 $('cartPurchaseSummary').hidden=cartIsEmpty;
 const estimate=cartIsEmpty?formatearCentimos(0):calcularTotalDelCarrito(items);
 animarCambioDeMonto($('cartSummaryEstimate'),estimate);
 $('cartSummaryCount').textContent=String(count);
 const cartSummaryLabel=$('cartPurchaseSummary')?.querySelector('span');
 if(cartSummaryLabel)cartSummaryLabel.textContent=obtenerTextoEnEspanol(count===1?'1 trámite seleccionado':'{n} trámites seleccionados',count===1?'1 service selected':'{n} services selected').replace('{n}',count);
 $('cartTotalCount').textContent=obtenerTextoEnEspanol(count===1?'1 trámite':count+' trámites',count===1?'1 service':count+' services');
 $('sideCartSummary').textContent=cartIsEmpty?obtenerTextoEnEspanol('Organiza tus trámites antes de continuar.','Organize your services before continuing.'):'';$('sideCartSummary').hidden=!cartIsEmpty;
 const clearButton=$('cartClearAll');
 if(clearButton)clearButton.onclick=async()=>{
  clearButton.disabled=true;
  try{
   for(const line of [...(state.cart?.items||[])])state.cart=await api('/api/v1/tienda/carritos/actual/items/'+line.id,'DELETE',null,!state.owned);
   toast(obtenerTextoEnEspanol('Carrito vaciado.','Cart cleared.'));
  }catch(error){toast(error.message,true)}
  finally{clearButton.disabled=false;mostrarCarrito()}
 };
 const list=$('cartRows');list.replaceChildren();
 const trash='<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"/></svg>';
 function agregarFilaAlCarrito({name,detail,price,icon,remove}){
  const row=document.createElement('div');row.className='cart-row cart-service-row';
  const visual=document.createElement('span');visual.className='cart-service-icon';visual.setAttribute('aria-hidden','true');visual.textContent=icon;
  const info=document.createElement('div');info.className='cart-service-info';
  const title=document.createElement('b');title.textContent=name;
  const meta=document.createElement('small');meta.textContent=detail;info.append(title,meta);
  const amount=document.createElement('strong');amount.className='cart-service-price'+(price.startsWith('S/ ')?'':' is-pending');amount.textContent=price;
  const amountBox=document.createElement('div');amountBox.className='cart-service-amount';amountBox.append(amount);
  if(price.startsWith('S/ ')){const rate=document.createElement('span');rate.className='cart-official-rate';rate.textContent=obtenerTextoEnEspanol('Tarifa oficial','Official rate');amountBox.append(rate)}
  row.append(visual,info,amountBox);
  if(remove){const button=document.createElement('button');button.type='button';button.className='mini cart-remove';button.innerHTML=trash;button.setAttribute('aria-label',obtenerTextoEnEspanol('Quitar ','Remove ')+name);button.title=obtenerTextoEnEspanol('Quitar','Remove');button.onclick=remove;row.append(button)}
  list.append(row);
 }
 for(const [index,line] of items.entries())agregarFilaAlCarrito({name:quitarMayusculasDelNombre(line.name)||tusneConcepts.find(item=>item.id===String(line.catalog_item_id))?.name||line.slug||obtenerTextoEnEspanol('Trámite ','Service ')+line.catalog_item_id,detail:obtenerTextoEnEspanol('Posgrado · Cantidad ','Graduate School · Quantity ')+line.quantity,price:calcularCentimosDeLaFila(line)===null?obtenerTextoEnEspanol('Por confirmar','To be confirmed'):formatearCentimos(calcularCentimosDeLaFila(line)),icon:String(index+1).padStart(2,'0'),remove:()=>quitarTramiteDelCarrito(line.id)});
 actualizarBotonContinuar();
}
function mostrarMensajeDelCatalogo(message,error=false){
 const status=$('catalogStatus');if(status){status.textContent=message;status.hidden=!message;status.setAttribute('role',error?'alert':'status')}
 if($('catalogRetry'))$('catalogRetry').hidden=!error;
}
async function cargarCatalogo(){
 const request=++catalogRequest;
 catalogLoading=true;catalogFailed=false;
 tusneConcepts=[];tusneCategories=[];mostrarCatalogo();cerrarSugerencias();
 const office=state.office;
 if(!office){mostrarMensajeDelCatalogo(obtenerTextoEnEspanol('Selecciona una oficina para ver sus trámites.','Select an office to view its services.'));return}
 mostrarMensajeDelCatalogo(obtenerTextoEnEspanol('Cargando catálogo…','Loading catalog…'));
 try{
  const data=await api('/api/v1/tienda/catalogo?office_id='+encodeURIComponent(office));
  if(request!==catalogRequest)return;
  if(!Array.isArray(data))throw new Error('Respuesta de catálogo no válida.');
  tusneConcepts=data.filter(item=>Number.isSafeInteger(item.id)&&item.id>0).map(item=>({
   ...item,id:String(item.id),name:quitarMayusculasDelNombre(item.name),en:quitarMayusculasDelNombre(item.name),category:String(item.category||'').trim(),category_name:String(item.category_name||'').trim(),
   descriptionEn:item.description,price:formatearPrecioDelTramite(item),
   note:item.note||'',
   noteEn:item.noteEn||''
  }));
  armarCategoriasDelCatalogo(tusneConcepts);
  catalogLoading=false;catalogFailed=false;
  mostrarCatalogo();mostrarCarrito();
  mostrarSugerencias();
  mostrarMensajeDelCatalogo(tusneConcepts.length?'':obtenerTextoEnEspanol('Esta oficina no tiene trámites publicados disponibles.','This office has no available published services.'));
 }catch(e){if(request!==catalogRequest)return;catalogLoading=false;catalogFailed=true;mostrarCatalogo();mostrarMensajeDelCatalogo(obtenerTextoEnEspanol('No se pudo cargar el catálogo. Reintenta.','Could not load the catalog. Retry.'),true)}
}
async function cargarOficinas(){
 if(!$('catalogOffice'))return;
 mostrarMensajeDelCatalogo(obtenerTextoEnEspanol('Cargando oficinas…','Loading offices…'));
 try{
  const data=await api('/api/v1/tienda/catalogo/oficinas');
  if(!Array.isArray(data))throw new Error('Respuesta de oficinas no válida.');
  const select=$('catalogOffice');
  const offices=data.filter(item=>Number.isSafeInteger(item.id)&&item.id>0);
  if($('catalogOfficeControls'))$('catalogOfficeControls').hidden=offices.length<=1;
  select.innerHTML='<option value="">'+esc(obtenerTextoEnEspanol('Selecciona una oficina','Select an office'))+'</option>'+offices.map(office=>'<option value="'+office.id+'">'+esc(office.name)+'</option>').join('');
  const requested=new URLSearchParams(window.location.search).get('office_id');
  const preferred=requested||state.office;
  state.office=offices.some(office=>String(office.id)===String(preferred))?String(preferred):(offices.length===1?String(offices[0].id):'');
  select.value=state.office;select.disabled=!offices.length;
  if(state.office)sessionStorage.setItem('undc_office_id',state.office);else sessionStorage.removeItem('undc_office_id');
  if(!offices.length){catalogLoading=false;tusneConcepts=[];mostrarCatalogo();mostrarMensajeDelCatalogo(obtenerTextoEnEspanol('No hay oficinas con catálogo disponible.','No offices have an available catalog.'));return}
  await cargarCatalogo();
 }catch(e){catalogLoading=false;catalogFailed=true;mostrarCatalogo();mostrarMensajeDelCatalogo(obtenerTextoEnEspanol('No se pudieron cargar las oficinas. Reintenta.','Could not load offices. Retry.'),true)}
}
async function cargarTramitesParaSugerencias(){
 if(!headerSearchInputs.length||$('catalogOffice'))return;
 try{
  const offices=await api('/api/v1/tienda/catalogo/oficinas');
  if(!Array.isArray(offices))throw new Error('Respuesta de oficinas no válida.');
  const requested=state.office||sessionStorage.getItem('undc_office_id')||'';
  const selected=offices.find(item=>String(item.id)===String(requested));
  const targets=selected?[selected]:offices;
  if(!targets.length){catalogLoading=false;tusneConcepts=[];mostrarSugerencias();return;}
  const catalogs=await Promise.all(targets.map(office=>api('/api/v1/tienda/catalogo?office_id='+encodeURIComponent(office.id))));
  if(catalogs.some(items=>!Array.isArray(items)))throw new Error('Respuesta de catálogo no válida.');
  const items=catalogs.flat();
  tusneConcepts=items.filter(item=>Number.isSafeInteger(item.id)&&item.id>0).map(item=>({...item,id:String(item.id),name:quitarMayusculasDelNombre(item.name),en:quitarMayusculasDelNombre(item.name),category:String(item.category||'').trim(),category_name:String(item.category_name||'').trim(),descriptionEn:item.description,price:formatearPrecioDelTramite(item)}));
  armarCategoriasDelCatalogo(tusneConcepts);catalogLoading=false;catalogFailed=false;mostrarSugerencias();
 }catch(_){catalogLoading=false;catalogFailed=true;mostrarSugerencias();}
}
$('catalogOffice')?.addEventListener('change',()=>{state.office=$('catalogOffice').value;sessionStorage.setItem('undc_office_id',state.office);cargarCatalogo()});
$('catalogRetry')?.addEventListener('click',cargarOficinas);
function obtenerOCrearCarrito(){
 if(!cartRequest)cartRequest=cargarCarritoSinCuenta().finally(()=>{cartRequest=null});
 return cartRequest;
}
async function cargarCarritoSinCuenta(){if(state.token){try{state.cart=await api('/api/v1/tienda/carritos/actual','GET',null,true);mostrarCarrito();return}catch(e){if(![401,404].includes(e.status))throw e;sessionStorage.removeItem('undc_cart_token');state.token=null}}
const result=await api('/api/v1/tienda/carritos','POST');state.token=result.token;sessionStorage.setItem('undc_cart_token',state.token);state.cart=result.cart;state.owned=false;mostrarCarrito()}
function abrirOCerrarCarritoLateral(open,focus=true){
 const drawer=$('storeCartDrawer'),tab=$('storeCartTab');if(!drawer||!tab)return;
 try{localStorage.setItem('carritoVisible',open?'1':'0')}catch(_){}
 if(open){drawer.hidden=false;drawer.inert=false;drawer.setAttribute('aria-hidden','false');drawer.classList.remove('is-closing');tab.hidden=true;tab.setAttribute('aria-expanded','true');if(focus)$('storeCartHide')?.focus({preventScroll:true});return;}
 drawer.setAttribute('aria-hidden','true');drawer.inert=true;drawer.classList.add('is-closing');tab.hidden=false;tab.setAttribute('aria-expanded','false');
 setTimeout(()=>{if(drawer.classList.contains('is-closing'))drawer.hidden=true},320);
 if(focus)tab.focus({preventScroll:true});
}
function prepararCarritoLateral(){
 const drawer=$('storeCartDrawer'),tab=$('storeCartTab');if(!drawer||!tab)return;
 let saved=null;try{saved=localStorage.getItem('carritoVisible')}catch(_){}
 const open=saved===null?window.innerWidth>=700:saved==='1';
 drawer.hidden=!open;drawer.inert=!open;drawer.setAttribute('aria-hidden',String(!open));tab.hidden=open;
 $('storeCartHide')?.addEventListener('click',()=>abrirOCerrarCarritoLateral(false));
 tab.addEventListener('click',()=>abrirOCerrarCarritoLateral(true));
}
function animarTramiteHaciaElCarrito(id){
 const flyer=$('storeCartFlyer'),button=[...document.querySelectorAll('[data-store-cart]')].find(item=>String(item.dataset.storeCart)===String(id)),image=button?.closest('article')?.querySelector('.catalog-product-image img');
 const target=!$('storeCartDrawer')?.hidden?$('storeCartDrawer'):$('storeCartTab');
 if(!flyer||!image||!target||window.matchMedia?.('(prefers-reduced-motion: reduce)').matches||typeof flyer.animate!=='function')return;
 const from=image.getBoundingClientRect(),to=target.getBoundingClientRect(),img=flyer.querySelector('img');
 img.src=image.currentSrc||image.src;flyer.hidden=false;flyer.style.visibility='visible';
 const x0=from.left+from.width/2-42,y0=from.top+from.height/2-42,x1=to.left+to.width/2-42,y1=to.top+Math.min(to.height,120)/2-42;
 const run=flyer.animate([{transform:'translate('+x0+'px,'+y0+'px) scale(1)',opacity:1},{transform:'translate('+((x0+x1)/2)+'px,'+(Math.min(y0,y1)-72)+'px) scale(1.08)',opacity:1,offset:.45},{transform:'translate('+x1+'px,'+y1+'px) scale(.22)',opacity:.4}],{duration:720,easing:'cubic-bezier(.45,.05,.35,1)'});
 run.onfinish=()=>{flyer.style.visibility='hidden';target.animate?.([{scale:'1'},{scale:'1.06'},{scale:'1'}],{duration:360,easing:'ease-out'})};
}
async function agregarTramiteAlCarrito(id){
 if(pendingItems.has(id))return;
 pendingItems.add(id);
 try{
  if(!tusneConcepts.some(item=>item.id===String(id)))return;
  if(!state.owned)await obtenerOCrearCarrito();
  state.cart=await api('/api/v1/tienda/carritos/actual/items','POST',{catalog_item_id:Number(id),quantity:1},!state.owned);
  animarTramiteHaciaElCarrito(id);mostrarCarrito();mostrarCatalogo();toast('¡Trámite agregado al carrito!');
 }catch(e){toast(e.message,true)}finally{pendingItems.delete(id)}
}
async function quitarTramiteDelCarrito(id){try{state.cart=await api('/api/v1/tienda/carritos/actual/items/'+id,'DELETE',null,!state.owned);mostrarCarrito();mostrarCatalogo();toast('Trámite retirado.')}catch(e){toast(e.message,true)}}
function tieneTramitesElCarrito(){return (state.cart?.items?.length||0)>0}
function actualizarBotonContinuar(){
 const hasItems=tieneTramitesElCarrito();
 const label=state.authenticated?obtenerTextoEnEspanol('Revisar mi precompra','Review my selection'):obtenerTextoEnEspanol('Iniciar sesión para continuar','Sign in to continue');
 for(const id of ['cartContinue','sideContinue']){const button=$(id);if(!button)continue;button.disabled=!hasItems;button.textContent=label+' →'}
}
async function revisarSesionYPerfil(){const res=await fetch('/api/v1/acceso/estado',{headers:{Accept:'application/json'},credentials:'same-origin'});if(res.status===401){state.authenticated=false;actualizarBotonContinuar();return false}if(!res.ok)throw new Error('No se pudo verificar la sesión.');state.authenticated=true;const account=await res.json();state.profileComplete=account.data?.profile_complete!==false;if(!state.profileComplete&&!['profile','register'].includes(marketPage))window.location.assign('/tienda/perfil');actualizarBotonContinuar();return true}
async function empezarCompra(){if(!tieneTramitesElCarrito()){toast('Agrega al menos un trámite para continuar.',true);return}cambiarDePantalla('cart');await continuarCompra()}
async function continuarCompra(){
try{
 if(!tieneTramitesElCarrito()){toast(obtenerTextoEnEspanol('Agrega al menos un trámite para continuar.','Add at least one service to continue.'),true);return}
 if(!(await revisarSesionYPerfil())){sessionStorage.setItem('undc_resume_purchase','1');cambiarDePantalla('login');$('marketLoginTitle')?.focus({preventScroll:true});return}
 if(state.profileComplete===false)return;
 // Only the server cart can continue to pre-purchase review.

if(state.token&&state.cart?.items_count>0&&!state.owned){await api('/api/v1/tienda/precompra/vincular-carrito','POST',{cart_token:state.token});sessionStorage.removeItem('undc_cart_token');state.token=null;state.owned=true}
await actualizarResumenDeCompra()}catch(e){toast(e.message,true)}}

async function mostrarRevisionDelPedido(profile=null){
 profile=profile||await api('/api/v1/acceso/perfil');state.profile=profile;
 const institutional=state.cart?.items||[];
 $('paymentBuyerName').textContent=[profile?.first_names,profile?.last_names].filter(Boolean).join(' ');
 $('paymentBuyerDocument').textContent=[profile?.document_type,profile?.document_number?'•••• '+String(profile.document_number).slice(-4):''].filter(Boolean).join(' ');
 $('paymentBuyerInitials').textContent=[profile?.first_names,profile?.last_names].filter(Boolean).map(name=>Array.from(name.trim())[0]||'').join('').toLocaleUpperCase();
 $('paymentBuyerEmail').textContent=profile?.contact_email||'';
 const box=$('paymentPreviewItems');box.replaceChildren();
 for(const item of institutional){const row=document.createElement('div');row.className='payment-preview-line';const name=document.createElement('strong');name.textContent=item.name||tusneConcepts.find(concept=>concept.id===String(item.catalog_item_id))?.name||item.slug||'Trámite';const meta=document.createElement('small');meta.textContent=obtenerTextoEnEspanol('Posgrado · Cantidad ','Graduate School · Quantity ')+item.quantity;name.append(meta);const price=document.createElement('span');price.className=calcularCentimosDeLaFila(item)===null?'is-pending':'';price.textContent=calcularCentimosDeLaFila(item)===null?obtenerTextoEnEspanol('Por confirmar','To be confirmed'):formatearCentimos(calcularCentimosDeLaFila(item));row.append(name,price);box.append(row)}
 $('paymentPreviewCount').textContent=String(institutional.length);
 if($('paymentPreviewCountLabel'))$('paymentPreviewCountLabel').textContent=obtenerTextoEnEspanol(institutional.length===1?'concepto seleccionado':'conceptos seleccionados',institutional.length===1?'concept selected':'concepts selected');
 $('paymentSelectionCount').textContent=obtenerTextoEnEspanol(institutional.length===1?'1 trámite':institutional.length+' trámites',institutional.length===1?'1 service':institutional.length+' services');
 $('paymentTotalLabel').textContent=obtenerTextoEnEspanol('Total del pedido','Order total');
 $('paymentPreviewTotal').textContent=calcularTotalDelCarrito(institutional);
 cambiarDePantalla('payment');$('paymentPreviewTitle').focus({preventScroll:true});
 document.dispatchEvent(new CustomEvent('undc:payment-review',{detail:{cartId:state.cart?.id}}));
}

async function actualizarResumenDeCompra(){
const data=await api('/api/v1/tienda/precompra/resumen');state.owned=!!data.cart;state.cart=data.cart;state.profile=data.profile;mostrarCarrito();
if(!data.profile_complete){cambiarDePantalla('identity');$('loginBox').hidden=true;$('profileBox').hidden=false;
if(data.profile)for(const [key,value] of Object.entries(data.profile)){const el=$('profileForm').elements.namedItem(key);if(el&&typeof value==='string')el.value=value}return;}
if(data.next_step!=='review'){cambiarDePantalla('catalog');toast('No hay trámites pendientes en tu carrito.');return}
await mostrarRevisionDelPedido(data.profile);}

async function recuperarCarritoAlEntrar(){
if(['profile','register','orders'].includes(marketPage))return;
try{if(await revisarSesionYPerfil()){if(state.profileComplete===false)return;const owned=await api('/api/v1/tienda/precompra/resumen');if(owned.cart){state.owned=true;state.cart=owned.cart;state.token=null;sessionStorage.removeItem('undc_cart_token');mostrarCarrito()}}
if(!state.owned)await obtenerOCrearCarrito();
if(state.authenticated&&sessionStorage.getItem('undc_resume_purchase')==='1'){if(marketPage!=='cart'){cambiarDePantalla('cart');return}sessionStorage.removeItem('undc_resume_purchase');await continuarCompra();}
}catch(e){toast(e.message,true)}}

const searchInput=$('search'),searchSuggestions=$('searchSuggestions');
const headerSearchInputs=[[$('portadaHeaderSearch'),$('portadaHeaderSuggestions')],[$('portadaMobileSearch'),$('portadaMobileSuggestions')]].filter(([input,list])=>input&&list);
// Una sola lógica de sugerencias para el buscador de la cabecera y el grande de la portada.
const suggestBoxes=[];
function crearCajaDeSugerencias(input,list,onInput){
 if(!input||!list)return null;
 const box={input,list,items:[],active:-1};
 const floatingHomeSearch=isMarketHome&&input.id==='heroSearchInput';
 // Float suggestions outside the hero's clipped decorative box.
 if(floatingHomeSearch){document.body.append(list);list.classList.add('home-search-overlay');}
 box.position=()=>{
  if(!floatingHomeSearch||list.hidden)return;
  const rect=input.closest('form').getBoundingClientRect();
  const below=window.innerHeight-rect.bottom-16,above=rect.top-16;
  const up=below<150&&above>below,height=Math.min(280,Math.max(80,up?above:below));
  Object.assign(list.style,{position:'fixed',left:rect.left+'px',width:rect.width+'px',maxHeight:height+'px',top:up?'auto':(rect.bottom+8)+'px',bottom:up?(window.innerHeight-rect.top+8)+'px':'auto'});
 };
 box.close=()=>{list.hidden=true;input.setAttribute('aria-expanded','false');input.removeAttribute('aria-activedescendant');box.active=-1};
 box.render=()=>{
  box.items=buscarSugerencias(input.value);box.active=-1;
  input.removeAttribute('aria-activedescendant');
  if(!input.value.trim()){box.close();return}
  if(catalogLoading||catalogFailed){list.textContent=obtenerTextoEnEspanol(catalogFailed?'No se pudo cargar el catálogo. Reintenta.':'Cargando trámites…',catalogFailed?'Could not load the catalogue. Retry.':'Loading services…');list.hidden=false;input.setAttribute('aria-expanded','true');box.position();return;}
  list.innerHTML=box.items.length?box.items.map((item,index)=>'<div class="search-suggestion" id="'+list.id+'Option'+index+'" role="option" aria-selected="false" data-search-suggestion="'+index+'"><strong>'+esc(obtenerTextoEnEspanol(item.name,item.en))+'</strong><small>'+esc(item.code?'Cód. '+item.code:'Cód. '+item.id)+' · '+esc(item.price||formatearPrecioDelTramite(item))+'</small></div>').join(''):'<div class="search-no-results" role="status">Sin resultados</div>';
  list.hidden=false;input.setAttribute('aria-expanded','true');box.position();
 };
 box.choose=index=>{
  const item=box.items[index];if(!item)return;
  input.value=obtenerTextoEnEspanol(item.name,item.en);cerrarSugerencias();
  window.location.assign('/tienda/catalogo?q='+encodeURIComponent(input.value.trim()));
 };
 input.addEventListener('focus',box.render);
 input.addEventListener('keydown',event=>{
  if(event.key==='Escape'){box.close();return}
  if(list.hidden)return;
  if(['ArrowDown','ArrowUp'].includes(event.key)&&box.items.length){
   event.preventDefault();box.active=(box.active+(event.key==='ArrowDown'?1:-1)+box.items.length)%box.items.length;
   list.querySelectorAll('[role="option"]').forEach((option,index)=>option.setAttribute('aria-selected',String(index===box.active)));
   input.setAttribute('aria-activedescendant',list.id+'Option'+box.active);
  }else if(event.key==='Enter'&&box.active>=0){event.preventDefault();box.choose(box.active)}
 });
 list.addEventListener('click',event=>{const option=event.target.closest('[data-search-suggestion]');if(option)box.choose(Number(option.dataset.searchSuggestion))});
 document.addEventListener('click',event=>{if(!event.target.closest('form')?.contains(input)&&!list.contains(event.target))box.close()});
 document.addEventListener('focusin',event=>{if(!event.target.closest('form')?.contains(input)&&!list.contains(event.target))box.close()});
 input.addEventListener('input',()=>{onInput?.();box.render();});
 suggestBoxes.push(box);return box;
};
let searchPositionFrame=0;
function reubicarSugerencias(){if(searchPositionFrame)return;searchPositionFrame=requestAnimationFrame(()=>{searchPositionFrame=0;suggestBoxes.forEach(box=>box.position());});}
if(isMarketHome){window.addEventListener('scroll',reubicarSugerencias,{passive:true});window.addEventListener('resize',reubicarSugerencias,{passive:true});}
function cerrarSugerencias(){suggestBoxes.forEach(box=>box.close())}
function mostrarSugerencias(){suggestBoxes.forEach(box=>{if(document.activeElement===box.input&&box.input.value.trim())box.render()})}
function abrirOCerrarBuscador(open,focus=true){
 if(marketPage==='catalog'){if(!open)cerrarSugerencias();else if(focus)$('search')?.focus();return;}
 const form=$('headerSearch'),toggle=$('catalogSearchToggle');if(!form||!toggle)return;
 form.hidden=!open;toggle.setAttribute('aria-expanded',String(open));
 toggle.setAttribute('aria-label',obtenerTextoEnEspanol(open?'Cerrar buscador':'Abrir buscador',open?'Close search':'Open search'));
 if(open){if(focus)searchInput?.focus()}else{cerrarSugerencias();if(focus)toggle.focus()}
}
$('catalogSearchToggle')?.addEventListener('click',()=>abrirOCerrarBuscador($('headerSearch').hidden));
$('headerSearch')?.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();abrirOCerrarBuscador(false)}});
function buscarSugerencias(query){
 const normalized=quitarTildesYMayusculas(query);if(!normalized)return [];
 return tusneConcepts.filter(item=>coincideConLaBusqueda(item,query)).sort((a,b)=>{
  const calcularParecidoConLaBusqueda=item=>{const name=quitarTildesYMayusculas(obtenerTextoEnEspanol(item.name,item.en));return name===normalized?0:name.startsWith(normalized)?1:2};
  return calcularParecidoConLaBusqueda(a)-calcularParecidoConLaBusqueda(b);
 }).slice(0,6);
}
crearCajaDeSugerencias(searchInput,searchSuggestions,()=>{if(!isMarketHome)buscarEnElCatalogo();});
headerSearchInputs.forEach(([input,list])=>crearCajaDeSugerencias(input,list));
crearCajaDeSugerencias($('heroSearchInput'),$('heroSearchSuggestions'));
$('homeFeaturedCards')?.addEventListener('click',async event=>{
 const button=event.target.closest('[data-store-cart]');
 if(!button)return;
 button.disabled=true;
 const id=button.dataset.storeCart;
 const line=(state.cart?.items||[]).find(item=>String(item.catalog_item_id)===id);
 try{if(line)await quitarTramiteDelCarrito(line.id);else await agregarTramiteAlCarrito(id);}
 finally{button.disabled=false;}
});
$('tusneResults')?.addEventListener('click',async event=>{
 const cartButton=event.target.closest('[data-store-cart]');
 if(cartButton){cartButton.disabled=true;const id=cartButton.dataset.storeCart,line=(state.cart?.items||[]).find(item=>String(item.catalog_item_id)===id);try{if(line)await quitarTramiteDelCarrito(line.id);else await agregarTramiteAlCarrito(id);}finally{cartButton.disabled=false;}return;}
 const button=event.target.closest('[data-concept-detail]');if(button){conceptDetailTrigger=button;abrirDetalleDelTramite(button.dataset.conceptDetail);}
});
document.querySelectorAll('[data-store-quick]').forEach(link=>link.addEventListener('click',event=>{event.preventDefault();if($('search'))$('search').value=link.dataset.storeQuick;buscarEnElCatalogo(true);}));
$('storeShowAll')?.addEventListener('click',()=>{elegirCategoria('all',false);$('tusneCatalog')?.scrollIntoView({behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth',block:'start'});});
$('storeCartContinue')?.addEventListener('click',()=>window.location.assign('/tienda/carrito'));
prepararCarritoLateral();
(()=>{const toggle=$('storeCartToggle'),detail=$('storeCartDetail');if(!toggle||!detail)return;
 const set=open=>{detail.hidden=!open;toggle.setAttribute('aria-expanded',String(open));toggle.textContent=obtenerTextoEnEspanol(open?'Ocultar ▴':'Ver detalle ▾',open?'Hide ▴':'View details ▾');try{sessionStorage.setItem('undc_store_cart_open',open?'1':'0')}catch(_){}};
 let saved='0';try{saved=sessionStorage.getItem('undc_store_cart_open')||'0'}catch(_){}
 set(saved==='1');toggle.addEventListener('click',()=>set(detail.hidden));})();
$('conceptDialogContent')?.addEventListener('click',async event=>{const button=event.target.closest('[data-catalog-cart]');if(!button)return;button.disabled=true;const line=(state.cart?.items||[]).find(item=>String(item.catalog_item_id)===String(button.dataset.catalogCart));try{if(line)await quitarTramiteDelCarrito(line.id);else await agregarTramiteAlCarrito(button.dataset.catalogCart);$('conceptDialog')?.close()}finally{button.disabled=false}});
$('clearCatalogFilters')?.addEventListener('click',()=>{tusneCategory='all';$('search').value='';mostrarCatalogo();});
const conceptDialog=$('conceptDialog');$('conceptDialogClose')?.addEventListener('click',()=>conceptDialog.close());conceptDialog?.addEventListener('click',event=>{if(event.target===conceptDialog)conceptDialog.close()});conceptDialog?.addEventListener('close',()=>{document.documentElement.style.overflow=conceptDialogPreviousOverflow;conceptDialogPreviousOverflow='';if(conceptDetailTrigger?.isConnected)conceptDetailTrigger.focus();conceptDetailTrigger=null});
const headerNav=$('headerNavPanel'),menuButton=$('headerMenuButton'),mobileDrawer=$('mobileDrawer');
const cerrarMenu=()=>{headerNav?.classList.remove('is-open');if(mobileDrawer?.open)mobileDrawer.close();menuButton?.setAttribute('aria-expanded','false');document.body.classList.remove('mobile-drawer-open')};
menuButton?.addEventListener('click',()=>{if(!mobileDrawer)return;if(mobileDrawer.open){cerrarMenu();return}mobileDrawer.showModal();document.body.classList.add('mobile-drawer-open');menuButton.setAttribute('aria-expanded','true');$('mobileDrawerClose').focus()});
$('mobileDrawerClose')?.addEventListener('click',cerrarMenu);
mobileDrawer?.addEventListener('close',()=>{menuButton?.setAttribute('aria-expanded','false');document.body.classList.remove('mobile-drawer-open')});
mobileDrawer?.addEventListener('click',event=>{if(event.target!==mobileDrawer)return;const box=mobileDrawer.getBoundingClientRect();if(event.clientX<box.left||event.clientX>box.right||event.clientY<box.top||event.clientY>box.bottom)cerrarMenu()});
mobileDrawer?.querySelectorAll('[data-accessibility-toggle]').forEach(button=>button.addEventListener('click',cerrarMenu));
window.addEventListener('resize',()=>{if(window.innerWidth>940)cerrarMenu()});
document.querySelector('.header-search')?.addEventListener('submit',event=>{event.preventDefault();cerrarSugerencias();buscarEnElCatalogo(true);cerrarMenu()});
document.querySelectorAll('.nav-links a, .drawer-links a').forEach(link=>link.addEventListener('click',event=>{const view=link.dataset.mainViewLink;if(view){event.preventDefault();if(marketPage!=='catalog'){window.location.assign('/tienda?view='+encodeURIComponent(view));return}if(view==='procedures'){tusneCategory='all';mostrarCatalogo()}cambiarVistaPrincipal(view)}cerrarMenu()}));
$('cartButton')?.addEventListener('click',()=>cambiarDePantalla('cart'));$('mobileCartButton')?.addEventListener('click',()=>{cambiarDePantalla('cart');cerrarMenu()});$('sideContinue')?.addEventListener('click',empezarCompra);$('cartContinue')?.addEventListener('click',continuarCompra);
document.querySelectorAll('[data-go]').forEach(el=>el.addEventListener('click',()=>cambiarDePantalla(el.dataset.go)));
$('googleButton')?.addEventListener('click',()=>{sessionStorage.setItem('undc_resume_purchase','1');window.location.assign('/auth/google/redirect')});
$('editPaymentBuyer')?.addEventListener('click',()=>{
 cambiarDePantalla('identity');$('loginBox').hidden=true;$('profileBox').hidden=false;
 for(const [key,value] of Object.entries(state.profile||{})){const el=$('profileForm').elements.namedItem(key);if(el&&typeof value==='string')el.value=value}
 $('firstNames').focus({preventScroll:true});
});
$('profileForm')?.addEventListener('submit',async event=>{event.preventDefault();const form=new FormData(event.currentTarget);
try{await api('/api/v1/acceso/perfil','PUT',Object.fromEntries(form.entries()));await actualizarResumenDeCompra();toast('Tus datos quedaron guardados para próximas compras.')}catch(e){let msg=e.message;if(e.errors){msg=Object.values(e.errors).flat().join(' ')}toast(msg,true)}});
mostrarCatalogo();cargarOficinas();cargarTramitesParaSugerencias();recuperarCarritoAlEntrar();

/* Accessibility panel: browser-native speech, local preferences, keyboard access. */
const accessibilityPanel=$('accessibilityPanel');
const accessibilityTriggers=[...document.querySelectorAll('[data-accessibility-toggle]')];
if(accessibilityPanel){
let accessibilityOpener=null, accessibilitySelection='', accessibilityTheme='dark';
const leerPreferencia=(key,fallback)=>{try{return localStorage.getItem(key)||fallback}catch{return fallback}};
const guardarPreferencia=(key,value)=>{try{localStorage.setItem(key,String(value))}catch{}};
let accessibilitySize=Math.max(1,Math.min(2,Number(leerPreferencia('undc_accessibility_size','1'))||1));
function cambiarTamanoDeLetra(value){
 accessibilitySize=Math.round(Math.max(1,Math.min(2,value))*10)/10;
 document.documentElement.style.setProperty('--a11y-text-scale',String(accessibilitySize));
 document.documentElement.toggleAttribute('data-accessibility-text',accessibilitySize>1);
 $('accessibilityTextSize').textContent=Math.round(accessibilitySize*100)+' %';
 $('accessibilitySmaller').disabled=accessibilitySize<=1;
 $('accessibilityLarger').disabled=accessibilitySize>=2;
 guardarPreferencia('undc_accessibility_size',accessibilitySize);
}
// Por defecto la página abre en modo normal (claro); solo se guarda el tema cuando el usuario lo elige.
// La clave es nueva (_v2) para ignorar el «dark» que la versión anterior guardaba sola al abrir la portada.
const THEME_KEY='undc_accessibility_theme_v2';
function cambiarTemaDeColores(value,save=true){
 accessibilityTheme=['light','sepia','dark','contrast','yellow'].includes(value)?value:'light';
 delete document.body.dataset.accessibilityColor;
 // Pantallas nuevas (estilo de la portada): el tema se aplica solo con data-ux-theme y las variables --ux-* de undc-base.css.
 // El login antiguo del robot sigue usando el sistema viejo (light-mode + data-accessibility-color).
 const legacyTheme=document.body.classList.contains('market-login-view')&&!document.body.classList.contains('ux-access-page');
 const newTheme=!legacyTheme&&(document.body.classList.contains('ux-page')||document.body.classList.contains('market-reference-home'));
 document.body.dataset.uxTheme=accessibilityTheme;
 const base=newTheme||['light','sepia'].includes(accessibilityTheme)?'light':'dark';
 aplicarTema(base);guardarPreferencia('undc_theme',base);
 if(!newTheme&&!['light','dark'].includes(accessibilityTheme))document.body.dataset.accessibilityColor=accessibilityTheme;
 document.querySelectorAll('[data-accessibility-theme]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.accessibilityTheme===accessibilityTheme)));
 if(save)guardarPreferencia(THEME_KEY,accessibilityTheme);
}
function cerrarPanelDeAccesibilidad(restoreFocus=false){
 accessibilityPanel.hidden=true;
 accessibilityTriggers.forEach(button=>button.setAttribute('aria-expanded','false'));
 if(restoreFocus&&accessibilityOpener?.isConnected)accessibilityOpener.focus();
}
accessibilityTriggers.forEach(button=>{
 button.addEventListener('pointerdown',()=>{const selected=window.getSelection()?.toString().trim();if(selected)accessibilitySelection=selected});
 button.addEventListener('click',()=>{
  if(!accessibilityPanel.hidden){cerrarPanelDeAccesibilidad(true);return}
  const selected=window.getSelection()?.toString().trim();if(selected)accessibilitySelection=selected;
  accessibilityOpener=button;
  accessibilityPanel.hidden=false;
  accessibilityTriggers.forEach(item=>item.setAttribute('aria-expanded','true'));
  $('accessibilityClose').focus();
 });
});
$('accessibilityClose').addEventListener('click',()=>cerrarPanelDeAccesibilidad(true));
document.addEventListener('keydown',event=>{if(event.key==='Escape'&&!accessibilityPanel.hidden){event.preventDefault();event.stopPropagation();cerrarPanelDeAccesibilidad(true)}});
document.addEventListener('click',event=>{if(!accessibilityPanel.hidden&&!accessibilityPanel.contains(event.target)&&!accessibilityTriggers.some(button=>button.contains(event.target)))cerrarPanelDeAccesibilidad()});
document.addEventListener('selectionchange',()=>{
 const selection=window.getSelection(),selected=selection?.toString().trim();
 if(selected&&!selection.anchorNode?.parentElement?.closest('#accessibilityPanel'))accessibilitySelection=selected;
});
$('accessibilitySmaller').addEventListener('click',()=>cambiarTamanoDeLetra(accessibilitySize-.1));
$('accessibilityLarger').addEventListener('click',()=>cambiarTamanoDeLetra(accessibilitySize+.1));
document.querySelectorAll('[data-accessibility-theme]').forEach(button=>button.addEventListener('click',()=>cambiarTemaDeColores(button.dataset.accessibilityTheme)));
cambiarTamanoDeLetra(accessibilitySize);
cambiarTemaDeColores(leerPreferencia(THEME_KEY,'light'),false);

const speechAvailable='speechSynthesis' in window&&'SpeechSynthesisUtterance' in window;
const speechEngine=speechAvailable?window.speechSynthesis:null;
let speechVoices=[],speechGeneration=0,speechUtterance=null;
const voiceSelect=$('accessibilityVoice'),rateInput=$('accessibilityRate');
rateInput.value=String(Math.max(.5,Math.min(2,Number(leerPreferencia('undc_accessibility_rate','1'))||1)));
function cambiarVelocidadDeLectura(){
 $('accessibilityRateValue').textContent=Number(rateInput.value).toFixed(1)+'×';
 rateInput.setAttribute('aria-valuetext',Number(rateInput.value).toFixed(1)+'×');
 guardarPreferencia('undc_accessibility_rate',rateInput.value);
}
function mostrarEstadoDeLectura(value){
 const labels={inactive:['Lectura: inactiva','Reading: inactive'],active:['Lectura: activa','Reading: active'],paused:['Lectura: pausada','Reading: paused']};
 const badge=$('accessibilityReadingState');badge.textContent=labels[value][0];badge.dataset.reading=value;
 $('accessibilityPause').disabled=value==='inactive';
 $('accessibilityPause').setAttribute('aria-pressed',String(value==='paused'));
 $('accessibilityPauseLabel').textContent=obtenerTextoEnEspanol(value==='paused'?'Reanudar':'Pausar',value==='paused'?'Resume':'Pause');
}
function mostrarMensajeDeLectura(es){$('accessibilityStatus').textContent=es}
function detenerLectura(announce=true){speechGeneration++;speechEngine?.cancel();speechUtterance=null;mostrarEstadoDeLectura('inactive');if(announce)mostrarMensajeDeLectura('Lectura detenida.','Reading stopped.')}
function cargarVocesDisponibles(){
 const saved=voiceSelect.value||leerPreferencia('undc_accessibility_voice','');
 speechVoices=speechEngine?.getVoices()||[];
 voiceSelect.replaceChildren();
 const automatic=document.createElement('option');automatic.value='';automatic.textContent='Automática (idioma de la página)';voiceSelect.append(automatic);
 speechVoices.forEach(voice=>{const option=document.createElement('option');option.value=voice.voiceURI;option.textContent=voice.name+' ('+voice.lang+')';voiceSelect.append(option)});
 voiceSelect.value=speechVoices.some(voice=>voice.voiceURI===saved)?saved:'';
}
function leerTextoEnVozAlta(text){
 if(!speechAvailable)return;
 detenerLectura(false);
 const clean=String(text||'').replace(/\s+/g,' ').trim();
 if(!clean){mostrarMensajeDeLectura('Selecciona primero un texto de la página.','Select some page text first.');return}
 // Queue short utterances to avoid long-text truncation in speech engines.
 const chunks=clean.match(/.{1,180}(?:\s|$)|.{1,180}/g)||[clean];
 const generation=speechGeneration,chosen=speechVoices.find(voice=>voice.voiceURI===voiceSelect.value);
 const language='es';
 const voice=chosen||speechVoices.find(item=>item.lang.toLowerCase().startsWith(language));
 let next=0;
 const leerSiguienteParte=()=>{
  if(generation!==speechGeneration)return;
  if(next>=chunks.length){speechUtterance=null;mostrarEstadoDeLectura('inactive');mostrarMensajeDeLectura('Lectura finalizada.','Reading finished.');return}
  const utterance=new window.SpeechSynthesisUtterance(chunks[next++]);
  speechUtterance=utterance;utterance.lang=voice?.lang||(language==='en'?'en-US':'es-PE');
  if(voice)utterance.voice=voice;
  utterance.rate=Number(rateInput.value);
  utterance.onend=leerSiguienteParte;
  utterance.onerror=event=>{if(generation===speechGeneration&&event.error!=='canceled'&&event.error!=='interrupted'){mostrarEstadoDeLectura('inactive');mostrarMensajeDeLectura('No se pudo iniciar la voz. Prueba otra voz disponible.','Could not start speech. Try another available voice.')}};
  speechEngine.speak(utterance);
 };
 mostrarEstadoDeLectura('active');mostrarMensajeDeLectura('Leyendo…','Reading…');leerSiguienteParte();
}
$('accessibilitySelection').addEventListener('click',()=>leerTextoEnVozAlta(window.getSelection()?.toString().trim()||accessibilitySelection));
$('accessibilityPage').addEventListener('click',()=>{
 const hero=[...document.querySelectorAll('.hero')].find(element=>!element.hidden);
 leerTextoEnVozAlta([hero?.innerText,document.querySelector('main')?.innerText].filter(Boolean).join('. '));
});
$('accessibilityPause').addEventListener('click',()=>{
 if(!speechAvailable||!speechUtterance)return;
 const paused=$('accessibilityReadingState').dataset.reading==='paused';
 if(paused){speechEngine.resume();mostrarEstadoDeLectura('active');mostrarMensajeDeLectura('Leyendo…','Reading…')}
 else{speechEngine.pause();mostrarEstadoDeLectura('paused');mostrarMensajeDeLectura('Lectura pausada.','Reading paused.')}
});
$('accessibilityStop').addEventListener('click',()=>detenerLectura());
voiceSelect.addEventListener('change',()=>{guardarPreferencia('undc_accessibility_voice',voiceSelect.value);detenerLectura(false)});
rateInput.addEventListener('input',()=>{cambiarVelocidadDeLectura();detenerLectura(false)});
$('accessibilityReset').addEventListener('click',()=>{
 detenerLectura(false);cambiarTamanoDeLetra(1);cambiarTemaDeColores('light');
 voiceSelect.value='';guardarPreferencia('undc_accessibility_voice','');rateInput.value='1';cambiarVelocidadDeLectura();
 mostrarMensajeDeLectura('Configuración restablecida.','Settings reset.');
});
cambiarVelocidadDeLectura();cargarVocesDisponibles();mostrarEstadoDeLectura('inactive');
if(speechAvailable){
 speechEngine.addEventListener('voiceschanged',cargarVocesDisponibles);
 window.addEventListener('pagehide',()=>detenerLectura(false));
}else{
 ['accessibilitySelection','accessibilityPage','accessibilityPause','accessibilityStop','accessibilityVoice','accessibilityRate'].forEach(id=>$(id).disabled=true);
 mostrarMensajeDeLectura('La lectura en voz alta no está disponible en este navegador.','Read aloud is not available in this browser.');
}
}


document.querySelectorAll('[data-login-trigger]').forEach(link=>link.addEventListener('click',event=>{
 event.preventDefault();cerrarMenu();cambiarDePantalla('login');$('marketLoginTitle')?.focus({preventScroll:true});
}));
$('marketLoginGoogle')?.addEventListener('click',()=>{if(tieneTramitesElCarrito())sessionStorage.setItem('undc_resume_purchase','1')});
document.addEventListener('click',event=>{
 const link=event.target.closest('[data-category-nav]');
 if(!link)return;
 event.preventDefault();
 cerrarMenu();
 elegirCategoria(link.dataset.categoryNav);
});
const requestedCategory=new URLSearchParams(window.location.search).get('category');
if(requestedCategory)elegirCategoria(requestedCategory,false);
const requestedView=new URLSearchParams(window.location.search).get('view');
if(marketPage==='catalog'&&['procedures','catalogs','categories'].includes(requestedView))cambiarVistaPrincipal(requestedView);

const requestedSearch=new URLSearchParams(window.location.search).get('q');
if(marketPage==='catalog'&&requestedSearch!==null&&$('search')){abrirOCerrarBuscador(true,false);$('search').value=requestedSearch;buscarEnElCatalogo(true)}

document.addEventListener('click',event=>{document.querySelectorAll('.account-menu[open]').forEach(menu=>{if(!menu.contains(event.target))menu.open=false})});
document.addEventListener('keydown',event=>{if(event.key==='Escape')document.querySelectorAll('.account-menu[open]').forEach(menu=>{menu.open=false;menu.querySelector('summary')?.focus()})});
document.querySelectorAll('[data-logout-form]').forEach(form=>form.addEventListener('submit',()=>{sessionStorage.removeItem('undc_resume_purchase');sessionStorage.removeItem('undc_cart_token')}));

})();

