(()=>{'use strict';
const $=id=>document.getElementById(id), csrf=document.querySelector('meta[name="csrf-token"]').content;
const marketPage=document.body.dataset.marketPage||'catalog';
const isMarketHome=!!document.getElementById('marketHome');
if(marketPage==='catalog'){
 const headerTop=document.querySelector('.top-inner');
 const categoryMenu=document.createElement('details');categoryMenu.className='store-posgrado-menu';
 const menuSummary=document.createElement('summary');menuSummary.textContent='Explorar trámites';menuSummary.setAttribute('aria-expanded','false');
 const menuPanel=document.createElement('nav');menuPanel.id='storeHeaderCategories';menuPanel.setAttribute('aria-label','Categorías de Posgrado');
 const menuTitle=document.createElement('p');menuTitle.className='store-menu-title';menuTitle.textContent='Categorías de Posgrado';menuPanel.append(menuTitle);
 categoryMenu.append(menuSummary,menuPanel);
 const homeLink=document.createElement('a');homeLink.className='market-home-link';homeLink.href='/tienda';homeLink.textContent='Inicio';if(isMarketHome)homeLink.setAttribute('aria-current','page');headerTop?.insertBefore(homeLink,headerTop.querySelector('.utility-controls'));
 const ordersLink=document.createElement('a');ordersLink.className='immersive-orders-link';ordersLink.href='/tienda/mis-pedidos';ordersLink.textContent='Mis pedidos';headerTop?.insertBefore(ordersLink,headerTop.querySelector('.utility-controls'));
headerTop?.insertBefore(categoryMenu,headerTop.querySelector('.utility-controls'));
 categoryMenu.addEventListener('toggle',()=>menuSummary.setAttribute('aria-expanded',String(categoryMenu.open)));
 categoryMenu.addEventListener('keydown',event=>{if(event.key==='Escape'){categoryMenu.open=false;menuSummary.focus();}});
 document.addEventListener('click',event=>{if(!categoryMenu.contains(event.target))categoryMenu.open=false;});
 menuPanel.addEventListener('click',event=>{if(event.target.closest('[data-category-nav]'))categoryMenu.open=false;});
 const searchForm=$('headerSearch'),top=document.querySelector('.top-inner'),categories=document.querySelector('.nav-links'),chipSlot=$('storeHeaderCategories')||$('storeCategoryTiles')||$('storeCategoryChips');
 if(searchForm&&top){const queryInput=$('search');if(queryInput)queryInput.placeholder='¿Qué trámite necesitas?';searchForm.hidden=false;const slot=$('storeHeroSearch');if(slot)slot.append(searchForm);else top.insertBefore(searchForm,top.querySelector('.utility-controls'));}
 if(categories&&chipSlot)chipSlot.append(categories);
 if(chipSlot?.id==='storeCategoryTiles'||chipSlot?.id==='storeHeaderCategories'){
  const allLink=chipSlot.querySelector('[data-category-nav="all"]');if(allLink)allLink.querySelector('span').textContent='Todos los conceptos';
  const icons=['M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z','M7 3h8l4 4v14H7zM15 3v4h4M10 12h6M10 16h6','M2 9l10-5 10 5-10 5zM6 11.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-4.5','M9 4h6v3H9zM7 5.5H5.5V21h13V5.5H17M9 12h6M9 16h4','M12 3a5 5 0 1 0 0 10 5 5 0 0 0 0-10zM8.5 12.5L7 21l5-3 5 3-1.5-8.5','M4 5.5C4 4.7 4.7 4 5.5 4H20v14H5.5A1.5 1.5 0 0 0 4 19.5zM4 19.5A1.5 1.5 0 0 0 5.5 21H20','M4 21V8l8-5 8 5v13zM9 21v-6h6v6M8 11h.01M12 11h.01M16 11h.01'];
  chipSlot.querySelectorAll('[data-category-nav]').forEach((link,index)=>{const icon=document.createElement('span');icon.className='store-tile-icon';icon.setAttribute('aria-hidden','true');icon.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="'+icons[index]+'"/></svg>';link.prepend(icon);});
 }

 const all=chipSlot?.querySelector('[data-category-nav="all"] span:not(.store-tile-icon)');if(all)all.textContent=chipSlot.id==='storeHeaderCategories'?'Todos los conceptos':'Todos';
 const footer=document.querySelector('body>.footer'),social=document.querySelector('.market-social-rail');
 if(footer){const inner=document.createElement('div');inner.className='store-footer-inner';const label=document.createElement('span');label.textContent='UNDC Market · Tienda virtual de pagos';inner.append(label);if(social){social.className='store-footer-social';inner.append(social);}footer.replaceChildren(inner);}
 document.querySelectorAll('.brand-title em').forEach(word=>word.textContent='Market');
 document.querySelectorAll('.account-menu .login-button').forEach(account=>{
  const name=account.querySelector('.account-name')?.textContent||'';
  const icon=account.querySelector('svg:not(.account-chevron)');
  if(icon&&name){const initials=document.createElement('span');initials.className='store-account-initials';initials.setAttribute('aria-hidden','true');initials.textContent=name.trim().split(/\s+/).slice(0,2).map(word=>Array.from(word)[0]||'').join('').toUpperCase();icon.replaceWith(initials);}
 });

}
const marketRoutes={catalog:'/tienda/catalogo',cart:'/tienda/carrito',login:'/tienda/login'};
const state={token:sessionStorage.getItem('undc_cart_token'),cart:null,owned:false,profile:null,office:sessionStorage.getItem('undc_office_id')||'',catalog:[],screen:marketPage,authenticated:false};
let currentLanguage=localStorage.getItem('undc_language')==='en'?'en':'es';
const languagePairs={
"Tus metas avanzan.":"Your goals move forward.",
"Tus trámites también.":"So do your procedures.",
"Descubre novedades y realiza tus pagos académicos en un solo lugar.":"Discover updates and make your academic payments in one place.",
"Explorar trámites":"Explore services",
"Continúa tu camino.":"Continue your journey.",
"Organiza tus trámites.":"Organize your procedures.",
"Consulta los conceptos de matrícula y pensiones de Posgrado.":"Browse postgraduate enrollment and tuition services.",
"Cada logro cuenta.":"Every achievement matters.",
"Da el siguiente paso.":"Take the next step.",
"Encuentra los conceptos de certificados y constancias en nuestro catálogo.":"Find certificates and attestations in our catalog.",
"Anterior diapositiva":"Previous slide",
"Siguiente diapositiva":"Next slide",
"Pausar carrusel":"Pause carousel",
"Reanudar carrusel":"Resume carousel",
"Estándar":"Standard","Cálido":"Warm","Azul oscuro":"Dark blue","Alto contraste":"High contrast","Invertido":"Inverted","Pausar":"Pause","Reanudar":"Resume","Restablecer ajustes":"Reset settings",

"Volver a la tienda":"Back to the store",
"Tienda virtual de pagos de la UNDC":"UNDC virtual payment store",
"Asistente universitario UNDC con birrete y computadora":"UNDC university assistant with graduation cap and laptop",
"Organiza tus trámites":"Organize your services",
"Acceso a tu perfil":"Access your profile",
"Consulta en línea":"Browse online",
"Inicia sesión en":"Sign in to",
"Accede a la tienda virtual de pagos de la UNDC.":"Access the UNDC virtual payment store.",
"Correo institucional o usuario":"Institutional email or username",
"Contraseña":"Password",
"¿Olvidaste tu contraseña?":"Forgot your password?",
"Iniciar sesión":"Sign in",
"El acceso con contraseña y su recuperación estarán disponibles próximamente.":"Password sign-in and recovery will be available soon.",
"El acceso con Google estará disponible cuando OTI complete su configuración.":"Google sign-in will be available once OTI completes its configuration.",
"¿Aún no tienes una cuenta?":"Don't have an account yet?",
"Regístrate · Próximamente":"Register · Coming soon",
"o":"or",

"Resumen de tu selección":"Selection summary",
"Conceptos seleccionados":"Selected services",
"Total referencial":"Reference total",
"Total referencial:":"Reference total:",

"Tu carrito está vacío":"Your cart is empty",
"Selecciona un concepto de nuestros catálogos o trámites para comenzar tu compra.":"Select a service from our catalogs to start your purchase.",
"Explorar conceptos y agregar al carrito":"Explore services and add to cart",
"Solo al continuar te pediremos iniciar sesión. No se realizará ningún cobro en esta etapa.":"We will only ask you to sign in when you continue. No charge will be made at this stage.",
"Ingresa y gestiona tus pagos en cualquier momento.":"Access and manage your payments anytime.",
"Agrega todos los trámites o servicios que necesites.":"Add all the procedures or services you need.",
"Accede de forma segura y reutiliza tus datos.":"Sign in securely and reuse your details.",

"Accesibilidad":"Accessibility",
"Cerrar accesibilidad":"Close accessibility",
"Tamaño del texto":"Text size",
"Disminuir tamaño del texto":"Decrease text size",
"Aumentar tamaño del texto":"Increase text size",
"Tema de color":"Colour theme",
"Tema claro":"Light theme",
"Tema sepia":"Sepia theme",
"Tema oscuro":"Dark theme",
"Alto contraste blanco":"White high contrast",
"Alto contraste amarillo":"Yellow high contrast",
"Leer en voz alta":"Read aloud",
"Selección":"Selection",
"Página":"Page",
"Detener":"Stop",
"Voz":"Voice",
"Velocidad de lectura":"Speech rate",
"Restablecer configuración":"Reset settings",

'Tienda virtual de pagos · UNDC':'Virtual payment store · UNDC',
'Tienda virtual de conceptos de Posgrado — Universidad Nacional de Cañete':'Virtual store for Graduate School services — National University of Cañete',
'Escudo de la Universidad Nacional de Cañete':'National University of Cañete crest',
'Servicios académicos y pagos de posgrado':'Graduate academic services and payments',
'Configuraciones':'Settings',
'Modo oscuro':'Dark mode',
'Modo claro':'Light mode',
'Abrir carrito':'Open cart',
'Inicia sesión':'Sign in',
'Abrir menú':'Open menu',
'Navegación principal':'Main navigation',
'Para ti':'For you',
'Mis trámites':'My procedures',
'Catalogos':'Catalogs',
'Categorías':'Categories',
'Buscar maestrías, trámites, servicios...':'Search graduate programs, procedures, services...',
'Buscar conceptos':'Search services',
'Buscar':'Search',
'Configuraciones secundarias':'Secondary settings',
'Tus trámites, mucho más cerca de ti.':'Your procedures, much closer to you.',
'Realiza tus pagos académicos de posgrado de manera rápida, sencilla y segura':'Make your graduate academic payments quickly, easily, and securely.',
'Nuestros trámites':'Our procedures',
'Versión de precompra · Sin pagos habilitados':'Pre-purchase version · Payments not enabled',
'Servicios digitales de Posgrado UNDC':'UNDC Graduate digital services',
'Explora nuestros conceptos':'Explore our services',
'Selecciona los servicios publicados para la oficina de Posgrado.':'Select the services published by the Graduate School.',
'Catálogo institucional':'Institutional catalog',
'Identificador de oficina autorizado':'Authorized office ID',
'ID definido por Tesorería':'ID defined by Treasury',
'Consultar':'Search',
'Introduce el identificador oficial de la oficina para consultar el catálogo.':'Enter the official office ID to view the catalog.',
'Aquí aparecerán tus conceptos disponibles.':'Your available services will appear here.',
'← Seguir explorando':'← Continue browsing',
'Revisa tu carrito':'Review your cart',
'Confirma los conceptos que seleccionaste antes de identificarte.':'Confirm the services you selected before signing in.',
'Continuar con mi compra →':'Continue with my purchase →',
'Solo al continuar te pediremos iniciar sesión. No se realizará ningún cobro.':'We will only ask you to sign in when you continue. No charge will be made.',
'← Volver al carrito':'← Back to cart',
'¡Ya casi terminamos!':'Almost done!',
'Identifícate de forma segura para continuar con tus conceptos seleccionados.':'Sign in securely to continue with your selected services.',
'Ingresar con tu cuenta Google':'Sign in with your Google account',
'Puedes utilizar una cuenta Google personal o institucional. No necesitas registrarte antes de elegir conceptos.':'You may use a personal or institutional Google account. You do not need to register before selecting services.',
'Continuar con Google →':'Continue with Google →',
'La autenticación real estará disponible cuando OTI configure las credenciales y HTTPS.':'Authentication will be available when OTI configures the credentials and HTTPS.',
'Solo te solicitamos estos datos en tu primer ingreso. Se conservarán en tu perfil para próximos trámites.':'We only request this information on your first sign-in. It will be saved in your profile for future procedures.',
'Nombres *':'First names *',
'Apellidos *':'Last names *',
'Tipo de documento *':'Document type *',
'Carné de extranjería':'Foreigner ID card',
'Pasaporte':'Passport',
'Número de documento *':'Document number *',
'Teléfono':'Phone',
'Correo de contacto':'Contact email',
'Guardar y continuar →':'Save and continue →',
'← Volver':'← Back',
'Último paso de precompra':'Final pre-purchase step',
'Revisa tu información':'Review your information',
'Estos datos y conceptos se usarían para el futuro pedido cuando se habilite el pago.':'This information and these services will be used for the future order when payments are enabled.',
'👤 Datos del comprador':'👤 Buyer information',
'🧾 Conceptos seleccionados':'🧾 Selected services',
'Los precios aún no están aprobados. Por seguridad, el sistema no genera órdenes ni procesa pagos.':'Prices have not yet been approved. For security, the system does not create orders or process payments.',
'Confirmar y pagar · Próximamente':'Confirm and pay · Coming soon',
'🛍️ Tu selección':'🛍️ Your selection',
'Precompra':'Pre-purchase',
'Organiza tus conceptos antes de continuar.':'Organize your services before continuing.',
'Aún no has agregado conceptos':'You have not added any services yet',
'Puedes consultar el detalle en tu carrito.':'You can review the details in your cart.',
'Ir a comprar →':'Start shopping →',
'¿Por qué usar la tienda?':'Why use the store?',
'✓ Consulta desde tu celular':'✓ Access it from your phone',
'✓ Selecciona varios conceptos':'✓ Select multiple services',
'✓ Conserva tu perfil para futuras visitas':'✓ Keep your profile for future visits',
'Universidad Nacional de Cañete · Oficina de Tecnologías de la Información · Versión de desarrollo de la tienda de Posgrado':'National University of Cañete · Information Technology Office · Graduate Store development version',
'🛒 Tu carrito está vacío. Selecciona un concepto para empezar.':'🛒 Your cart is empty. Select a service to get started.',
'Quitar':'Remove',
'No encontramos conceptos publicados para esta búsqueda.':'We could not find published services for this search.',
'Concepto institucional publicado.':'Published institutional service.',
'＋ Agregar al carrito':'＋ Add to cart',
'Indica un ID de oficina habilitado por Tesorería.':'Enter an office ID enabled by Treasury.',
'Todavía no hay conceptos publicados para esa oficina.':'There are no published services for that office yet.',
'¡Concepto agregado al carrito!':'Service added to cart!',
'Concepto retirado.':'Service removed.',
'No se pudo verificar la sesión.':'The session could not be verified.',
'Agrega al menos un concepto para continuar.':'Add at least one service to continue.',
'No hay conceptos pendientes en tu carrito.':'There are no pending services in your cart.',
'Tus datos quedaron guardados para próximas compras.':'Your information was saved for future purchases.',
'No se pudo completar la operación.':'The operation could not be completed.',
'No registrado':'Not provided',
'TUSNE UNDC · Escuela de Posgrado':'TUSNE UNDC · Graduate School',
'Tarifas referenciales del apartado 6, páginas 12–14, asociado con la Resolución de Comisión Organizadora N.º 083-2026-UNDC/CO. La numeración TUSNE es documental y no corresponde a códigos confirmados de SISPAGOS.':'Reference fees from section 6, pages 12–14, associated with Organizing Committee Resolution No. 083-2026-UNDC/CO. TUSNE numbering is documentary and does not correspond to confirmed SISPAGOS codes.',
'27 procedimientos TUSNE':'27 TUSNE procedures',
'29 opciones tarifarias':'29 pricing options',
'5 categorías':'5 categories',
'Información referencial · Pagos no habilitados':'Reference information · Payments not enabled',
'Filtrar trámites por categoría':'Filter procedures by category',
'Catálogo TUSNE referencial':'Reference TUSNE catalog',
'Todos los conceptos':'All services',
'29 opciones visibles':'29 visible options',
'No encontramos trámites':'No procedures found',
'Prueba otra búsqueda o vuelve a mostrar todas las categorías.':'Try another search or show all categories again.',
'Limpiar filtros':'Clear filters',
'Cerrar detalle':'Close details',
'Catálogo oficial publicado':'Published official catalog',
'Consulta únicamente conceptos vinculados y autorizados mediante los servicios institucionales existentes.':'View only linked and authorized services through the existing institutional services.',
'SISPAGOS · Catálogo institucional':'SISPAGOS · Institutional catalog'
};
const englishPairs=Object.fromEntries(Object.entries(languagePairs).map(([es,en])=>[en,es]));
function translatedValue(value,language=currentLanguage){
const match=String(value).match(/^(\s*)([\s\S]*?)(\s*)$/);if(!match)return value;
const [,before,core,after]=match,table=language==='en'?languagePairs:englishPairs;
let translated=table[core]||core;
if(translated===core&&language==='en'){
translated=core.replace(/^(\d+) conceptos publicados$/, '$1 published services').replace(/^(\d+) conceptos$/, '$1 services').replace(/^Código (.+)$/, 'Code $1').replace(/^Cantidad: (.+)$/, 'Quantity: $1').replace(/^Concepto (.+)$/, 'Service $1');
}else if(translated===core){
translated=core.replace(/^(\d+) published services$/, '$1 conceptos publicados').replace(/^(\d+) services$/, '$1 conceptos').replace(/^Code (.+)$/, 'Código $1').replace(/^Quantity: (.+)$/, 'Cantidad: $1').replace(/^Service (.+)$/, 'Concepto $1');
}
return before+translated+after;
}
function translateNode(root){
if(root.nodeType===Node.TEXT_NODE){if(!root.parentElement?.closest('[data-no-translate],script,style')){const next=translatedValue(root.nodeValue);if(next!==root.nodeValue)root.nodeValue=next}return}
if(root.nodeType!==Node.ELEMENT_NODE&&root.nodeType!==Node.DOCUMENT_NODE)return;
const walker=document.createTreeWalker(root,NodeFilter.SHOW_TEXT);let node;
while((node=walker.nextNode()))if(!node.parentElement?.closest('[data-no-translate],script,style')){const next=translatedValue(node.nodeValue);if(next!==node.nodeValue)node.nodeValue=next}
if(root.querySelectorAll)root.querySelectorAll('[placeholder],[aria-label],[title]').forEach(element=>['placeholder','aria-label','title'].forEach(attribute=>{if(element.hasAttribute(attribute)&&!element.closest('[data-no-translate]')){const current=element.getAttribute(attribute),next=translatedValue(current);if(next!==current)element.setAttribute(attribute,next)}}));
}
Object.assign(languagePairs,{'Admisión':'Admission','Matrícula y pensiones':'Enrollment and tuition','Trámites académicos':'Academic procedures','Certificados y constancias':'Certificates and records','Tesis y grados':'Thesis and degrees','Servicios administrativos':'Administrative services','Buscar conceptos...':'Search services...','Abrir buscador':'Open search','Cerrar buscador':'Close search'});
function updateLanguageControls(){
document.querySelectorAll('[data-language-picker]').forEach(picker=>{const flag=picker.querySelector('.language-flag'),label=picker.querySelector('.language-label');flag.classList.toggle('peru-flag',currentLanguage==='es');flag.classList.toggle('usa-flag',currentLanguage==='en');label.textContent=currentLanguage==='en'?'ENGLISH':'ESPAÑOL'});
}
const themeButtons=document.querySelectorAll('[data-theme-toggle]');
function applyTheme(theme){const light=theme==='light';document.body.classList.toggle('light-mode',light);document.querySelectorAll('[data-theme-light-src][data-theme-dark-src]').forEach(image=>{const lightSrc=image.dataset.themeLightSrc,darkSrc=image.dataset.themeDarkSrc;image.onerror=()=>{image.onerror=null;image.src=lightSrc};image.src=light?lightSrc:darkSrc});themeButtons.forEach(button=>{button.setAttribute('aria-pressed',String(!light));const label=button.querySelector('.theme-label');if(label)label.textContent=currentLanguage==='en'?(light?'Light mode':'Dark mode'):(light?'Modo claro':'Modo oscuro')});}
applyTheme(localStorage.getItem('undc_theme')==='light'?'light':'dark');
themeButtons.forEach(button=>button.addEventListener('click',()=>{const theme=document.body.classList.contains('light-mode')?'dark':'light';localStorage.setItem('undc_theme',theme);applyTheme(theme)}));
document.querySelectorAll('[data-language-picker]').forEach(picker=>{const button=picker.querySelector('.language-button'),menu=picker.querySelector('.language-menu');button.addEventListener('click',()=>{const opening=menu.hidden;document.querySelectorAll('.language-menu').forEach(item=>item.hidden=true);document.querySelectorAll('.language-button').forEach(item=>item.setAttribute('aria-expanded','false'));menu.hidden=!opening;button.setAttribute('aria-expanded',String(opening))});menu.querySelectorAll('[data-language]').forEach(option=>option.addEventListener('click',()=>{const next=option.dataset.language;if(next!==currentLanguage){currentLanguage=next;localStorage.setItem('undc_language',next);translateNode(document.body);document.title=translatedValue(document.title);const description=document.querySelector('meta[name="description"]');if(description)description.content=translatedValue(description.content);document.documentElement.lang=next;applyTheme(document.body.classList.contains('light-mode')?'light':'dark');renderTusneCatalog()}updateLanguageControls();menu.hidden=true;button.setAttribute('aria-expanded','false')}))});
document.addEventListener('click',event=>{if(!event.target.closest('[data-language-picker]'))document.querySelectorAll('[data-language-picker]').forEach(picker=>{picker.querySelector('.language-menu').hidden=true;picker.querySelector('.language-button').setAttribute('aria-expanded','false')})});
if(currentLanguage==='en'){translateNode(document.body);document.title=translatedValue(document.title);const description=document.querySelector('meta[name="description"]');if(description)description.content=translatedValue(description.content);document.documentElement.lang='en';applyTheme(document.body.classList.contains('light-mode')?'light':'dark')}
updateLanguageControls();
new MutationObserver(mutations=>mutations.forEach(mutation=>{if(mutation.type==='characterData')translateNode(mutation.target);else mutation.addedNodes.forEach(translateNode)})).observe(document.body,{childList:true,subtree:true,characterData:true});
const toast=(message,error=false)=>{const node=$('toast');node.textContent=message;node.className='toast show'+(error?' error':'');clearTimeout(toast.timer);toast.timer=setTimeout(()=>node.classList.remove('show'),4700)};
const api=async(path,method='GET',body=null,auth=false)=>{
const headers={Accept:'application/json','X-CSRF-TOKEN':csrf,...(body?{'Content-Type':'application/json'}:{}),...(auth&&state.token?{Authorization:'Bearer '+state.token}:{})};
const res=await fetch(path,{method,credentials:'same-origin',headers,...(body?{body:JSON.stringify(body)}:{})});
const json=await res.json().catch(()=>({}));
if(!res.ok){const error=new Error(json.message||'No se pudo completar la operación.');error.status=res.status;error.errors=json.errors;throw error}return json.data;
};
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const tusneCategories=[
{id:'admision',name:'Admisión',en:'Admission',icon:'🎓',color:'#28b8a4',description:'Ingreso y postulación a programas de Posgrado.',descriptionEn:'Entry and application to Graduate School programs.',count:3},
{id:'matricula_pensiones',name:'Matrícula y pensiones',en:'Enrollment and tuition',icon:'📚',color:'#2697f3',description:'Matrícula académica, pensiones mensuales y recargos.',descriptionEn:'Academic enrollment, monthly tuition and late fees.',count:6},
{id:'servicios_administrativos',name:'Servicios administrativos',en:'Administrative services',icon:'▤',color:'#52878f',description:'Derecho de trámite administrativo y carné de biblioteca.',descriptionEn:'Administrative processing and library card.'},
{id:'certificados_constancias',name:'Certificados y constancias',en:'Certificates and records',icon:'📜',color:'#a879ed',description:'Documentos, certificados y constancias académicas.',descriptionEn:'Academic documents, certificates and records.',count:9},
{id:'tramites',name:'Trámites académicos',en:'Academic procedures',icon:'⇄',color:'#e6a93d',description:'Traslados internos, externos y convalidación de asignaturas.',descriptionEn:'Internal and external transfers and course recognition.',count:3},
{id:'tesis_grados',name:'Tesis y grados',en:'Thesis and degrees',icon:'🏅',color:'#c95a68',description:'Tesis, jurados, sustentaciones y grados académicos.',descriptionEn:'Thesis, committees, defenses and academic degrees.',count:8}
];
// Publications come exclusively from the API. Old reference selections are not purchases.
let tusneConcepts=[];
let catalogLoading=true,catalogFailed=false;
let tusneCategory='all';
let catalogRequest=0;
let cartRequest=null;
const pendingItems=new Set();
const localized=(es,en)=>currentLanguage==='en'?en:es;
const generalCategory={id:'general',name:'Otros conceptos',en:'Other services',icon:'▤',color:'#2697f3',description:'Concepto publicado en el catálogo institucional.',descriptionEn:'Service published in the institutional catalog.'};
tusneCategories.push(generalCategory);
// Compatibilidad con publicaciones y enlaces anteriores durante la actualización.
const categoriasAnteriores={admission:'admision',tuition:'matricula_pensiones',transfers:'tramites',certificates:'certificados_constancias',degrees:'tesis_grados',administrative:'servicios_administrativos'};
const normalizarCategoria=id=>Object.hasOwn(categoriasAnteriores,id)?categoriasAnteriores[id]:id;
const categoryById=id=>tusneCategories.find(category=>category.id===normalizarCategoria(id))||generalCategory;
function getCatalogVisual(item){
// Fotografías por concepto; no dependen del orden ni de los IDs de la base.
const name=String(item.name||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase().replace(/\s+/g,' ').trim();
const photos=[
{id:'matricula-doctorado',match:/^derecho de matricula (?:de )?doctorado$/,file:'matricula-doctorado.webp'},
{id:'matricula-maestria',match:/^derecho de matricula (?:de )?maestria$/,file:'matricula-maestria.webp'},
{id:'pension-mensual-doctorado',match:/^pension de ensenanza mensual (?:de )?doctorado$/,file:'pension-mensual-doctorado.webp'},
{id:'pension-mensual-maestria',match:/^pension de ensenanza mensual (?:de )?maestria$/,file:'pension-mensual-maestria.webp'},
{id:'recargo-matricula-doctorado',match:/^recargo por matricula extemporane[ao] (?:de )?doctorado$/,file:'recargo-matricula-doctorado.webp'},
{id:'recargo-matricula-maestria',match:/^recargo por matricula extemporane[ao] (?:de )?maestria$/,file:'recargo-matricula-maestria.webp'},
{id:'convalidacion-asignatura',match:/^convalidacion de asignatura(?:\s*\(por asignatura\))?$/,file:'convalidacion-asignatura.webp'},
{id:'traslado-externo-posgrado',match:/^traslado externo de posgrado$/,file:'traslado-externo-posgrado.webp'},
{id:'traslado-interno-posgrado',match:/^traslado interno de posgrado$/,file:'traslado-interno-posgrado.webp'},
{id:'certificado-estudios-doctorado',match:/^certificado de estudios (?:de )?doctorado$/,file:'certificado-estudios-doctorado.webp'},
{id:'certificado-estudios-maestria',match:/^certificado de estudios (?:de )?maestria$/,file:'certificado-estudios-maestria.webp'},
{id:'constancia-egresado-posgrado',match:/^constancia de egresado de posgrado$/,file:'constancia-egresado-posgrado.webp'},
{id:'constancia-estudios-posgrado',match:/^constancia de estudios de posgrado$/,file:'constancia-estudios-posgrado.webp'},
{id:'constancia-ingreso-posgrado',match:/^constancia de ingreso de posgrado$/,file:'constancia-ingreso-posgrado.webp'},
{id:'constancia-no-adeudo-posgrado',match:/^constancia de no adeudo de la escuela de posgrado$/,file:'constancia-no-adeudo-posgrado.webp'},
{id:'constancia-similitud-posgrado',match:/^constancia de similitud de posgrado(?:\s*\(turnitin\))?$/,file:'constancia-similitud-posgrado.webp'},
{id:'inscripcion-proyecto-tesis',match:/^inscripcion de proyecto de tesis para maestria o doctorado$/,file:'inscripcion-proyecto-tesis.webp'},
{id:'nombramiento-jurado',match:/^nombramiento de jurado para maestria o doctorado$/,file:'nombramiento-jurado.webp'},
{id:'grado-academico-doctor',match:/^otorgamiento de grado academico de doctor$/,file:'grado-academico-doctor.webp'},
{id:'grado-academico-maestro',match:/^otorgamiento de grado academico de maestro$/,file:'grado-academico-maestro.webp'},
{id:'carne-biblioteca-posgrado',match:/^carne de biblioteca de posgrado$/,file:'carne-biblioteca-posgrado.webp'},
{id:'derecho-tramite-administrativo',match:/^derecho de tramite administrativo$/,file:'derecho-tramite-administrativo.webp'},
{id:'inscripcion-examen-admision-posgrado',match:/^derecho de inscripcion al examen de admision de posgrado$/,file:'inscripcion-examen-admision-posgrado.webp'},
{id:'prospecto-admision-posgrado',match:/^prospecto de admision de posgrado$/,file:'prospecto-admision-posgrado.webp'}
];
const photo=photos.find(visual=>visual.match.test(name));
if(photo)return {id:photo.id,photo:true,src:'/assets/catalogo/fotografias/'+photo.file};
const source=[item.name,item.en,item.category,item.code].filter(Boolean).join(' ').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase();
const rules=[
{id:'prospecto',match:/prospect/},
{id:'examen-admision',match:/examen|admission exam/},
{id:'constancia-ingreso',match:/(constancia|record|certificate).*(ingreso|admission)|(ingreso|admission).*(constancia|record|certificate)/},
{id:'matricula-doctorado',match:/(matricula|enrollment).*(doctorado|doctoral)|(doctorado|doctoral).*(matricula|enrollment)/},
{id:'matricula-maestria',match:/(matricula|enrollment).*(maestria|master)|(maestria|master).*(matricula|enrollment)/},
{id:'pension-academica',match:/pension|tuition/},
{id:'documento-academico',match:/constancia|certificado|certificate|record|grado academico|academic degree/},
{id:'tramite-generico',match:/traslado|convalidacion|transfer|recognition|tesis|thesis|jurado|sustentacion/}
];
const id=rules.find(rule=>rule.match.test(source))?.id||'tramite-generico';
const visuals={
prospecto:{file:'prospecto.svg',wash:'#DFF2FF',icon:'📘'},
'examen-admision':{file:'examen-admision.svg',wash:'#EEEAFE',icon:'☑️'},
'constancia-ingreso':{file:'constancia-ingreso.svg',wash:'#F8F0D9',icon:'📜'},
'matricula-maestria':{file:'matricula-maestria.svg',wash:'#DFF2FF',icon:'📂'},
'matricula-doctorado':{file:'matricula-doctorado.svg',wash:'#EAE8FA',icon:'📖'},
'pension-academica':{file:'pension-academica.svg',wash:'#DDF4EE',icon:'🗓️'},
'documento-academico':{file:'documento-academico.svg',wash:'#E5F2FB',icon:'📄'},
'tramite-generico':{file:'tramite-generico.svg',wash:'#E8F3F8',icon:'🗂️'}
};
const imageFile=item.category==='admision'?'tarjet.png':visuals[id].file;
return {id,...visuals[id],src:'/assets/catalogo/ilustraciones/'+imageFile};
}
function conceptDescription(item,category=categoryById(item.category)){const description=currentLanguage==='en'?(item.descriptionEn||item.description):(item.description||item.descriptionEn);if(description)return description;if(category)return localized(category.description,category.descriptionEn);return localized('Concepto publicado en el catálogo institucional.','Service published in the institutional catalog.')}
function catalogIllustration(visual){return '<div class="concept-illustration" style="--illustration-wash:'+visual.wash+'" aria-hidden="true"><img src="'+visual.src+'" alt="" loading="lazy" decoding="async"></div>'}
function cartGlyph(){return '<svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="9" cy="20" r="1.5"/><circle cx="19" cy="20" r="1.5"/><path d="M3 4h2l2.5 11h11l2-8H6"/></svg>'}
function catalogReferencePrice(item){
 const amount=item.reference_amount;
 if(typeof amount!=='string'||!/^\d+(?:\.\d{1,2})?$/.test(amount))return localized('Por confirmar','To be confirmed');
 const value=Number(amount);
 return Number.isFinite(value)?'S/ '+value.toLocaleString(currentLanguage==='en'?'en-US':'es-PE',{minimumFractionDigits:2,maximumFractionDigits:2}):localized('Por confirmar','To be confirmed');
}
function renderConceptCard(item,category){
 const name=localized(item.name,item.en),visual=getCatalogVisual({...item,category:category.id});
 const added=(state.cart?.items||[]).some(line=>String(line.catalog_item_id)===String(item.id));
 const hasPrice=item.price.startsWith('S/ '),price=hasPrice?item.price.slice(3):item.price;
 return '<article class="tusne-concept catalog-product'+(added?' is-in-cart':'')+'"><button class="catalog-product-link" type="button" data-concept-detail="'+esc(item.id)+'" aria-haspopup="dialog" aria-label="'+esc(localized('Ver detalles de ','View details for ')+name)+'"><span class="catalog-product-image'+(visual.photo?' catalog-product-photo':'')+'"><img src="'+esc(visual.src)+'" alt="" loading="lazy" decoding="async"></span><span class="catalog-product-copy"><span class="store-card-category">'+esc(localized(category.name,category.en))+'</span><span class="catalog-product-name">'+esc(name)+'</span></span></button><div class="store-card-bottom"><span class="catalog-product-price">'+(hasPrice?'<small>S/</small> ':'')+esc(price)+'</span><button class="store-card-add" type="button" data-store-cart="'+esc(item.id)+'" aria-label="'+esc(localized(added?'Quitar ':'Agregar ',added?'Remove ':'Add ')+name)+'" aria-pressed="'+String(added)+'">'+esc(localized(added?'Quitar':'Agregar',added?'Remove':'Add'))+'</button></div></article>';
}
const normalizeCatalogSearch=value=>String(value||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase().trim();
function matchesCatalogSearch(item,query){const category=categoryById(item.category);const searchable=normalizeCatalogSearch([item.name,item.en,item.code||item.id,item.description,item.descriptionEn,category?.name,category?.en].join(' '));return normalizeCatalogSearch(query).split(/\s+/).filter(Boolean).every(word=>searchable.includes(word))}
function searchCatalog(reveal=false){
 if(isMarketHome){if(reveal)window.location.assign('/tienda/catalogo?q='+encodeURIComponent($('search')?.value.trim()||''));return;}
 if(marketPage!=='catalog'){window.location.assign('/tienda/catalogo?q='+encodeURIComponent($('search')?.value.trim()||''));return}
 tusneCategory='all';renderTusneCatalog();
 if(reveal){setMainView('catalogs');const results=$('tusneCatalog');results?.scrollIntoView({behavior:'smooth',block:'start'});const title=$('catalogResultsTitle');title?.setAttribute('tabindex','-1');title?.focus({preventScroll:true})}
}
function renderHomeFeaturedCard(item,index){
 const category=categoryById(item.category);
 const normalized=String(item.name||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase();
 const band=category.id==='matricula_pensiones'?(normalized.includes('pension')?'p':'m'):(category.id==='certificados_constancias'||category.id==='tesis_grados'||category.id==='servicios_administrativos'?'c':'m');
 const label=category.id==='matricula_pensiones'?(band==='p'?'Pensiones':'Matrícula'):(category.id==='certificados_constancias'?'Constancias':category.name);
 const added=(state.cart?.items||[]).some(line=>String(line.catalog_item_id)===String(item.id));
 const li=document.createElement('li');li.style.animationDelay=(index*.06)+'s';
 const article=document.createElement('article');article.className='pay prod';article.style.cssText='display:flex;flex-direction:column;width:100%;border-radius:24px;background:#fff;border:1px solid #dbe7d8;overflow:hidden';
 const panel=document.createElement('div');panel.className='pv '+band;
 const tag=document.createElement('span');tag.className='pv-label';tag.textContent=label;panel.append(tag);
 const icon=document.createElement('span');icon.className='pvi';icon.setAttribute('aria-hidden','true');
 const icons={
  m:'<svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9l10-5 10 5-10 5z"></path><path d="M6 11v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"></path></svg>',
  p:'<svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="3"></rect><path d="M2 10h20M6 15h4"></path></svg>',
  c:'<svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2h8l5 5v15H6z"></path><path d="M14 2v5h5M9 13h7M9 17h7"></path></svg>'
 };
 icon.innerHTML=icons[band];panel.append(icon);
 const content=document.createElement('div');content.className='card-content';
 const copy=document.createElement('div');copy.className='card-copy';
 const title=document.createElement('h3');title.className='disp';title.textContent=localized(item.name,item.en);
 const office=document.createElement('span');office.className='card-office';office.textContent=item.office?.name||localized('Oficina responsable no especificada','Responsible office not specified');
 copy.append(title,office);
 const facts=document.createElement('div');facts.className='card-facts';
 const price=document.createElement('span');price.className='card-price';price.textContent=item.price||localized('Por confirmar','To be confirmed');
 const code=document.createElement('span');code.className='card-code';code.textContent='N.º '+(item.code||item.id);
 facts.append(price,code);
 const button=document.createElement('button');button.type='button';button.className='btn card-add';button.dataset.storeCart=String(item.id);button.setAttribute('aria-pressed',String(added));
 button.innerHTML=added?'<span>Agregado</span><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"></path></svg>':'<span>Agregar al carrito</span><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>';
 content.append(copy,facts,button);article.append(panel,content);li.append(article);
 return li;
}
function renderTusneCatalog(){
 const featured=$('homeFeaturedCards');
 if(featured){
  featured.replaceChildren();
  const count=$('homeFeaturedCount');
  if(catalogLoading){if(count)count.textContent=localized('Cargando trámites disponibles…','Loading available services…');const li=document.createElement('li');const p=document.createElement('p');p.className='catalog-loading';p.textContent=localized('Cargando trámites disponibles…','Loading available services…');li.append(p);featured.append(li);}
  else if(catalogFailed){if(count)count.textContent=localized('Catálogo no disponible','Catalogue unavailable');const li=document.createElement('li');const p=document.createElement('p');p.className='catalog-loading';p.textContent=localized('No se pudo cargar el catálogo. Reintenta en el catálogo completo.','Could not load the catalogue. Retry in the full catalogue.');li.append(p);featured.append(li);}
  else{
   const preview=tusneConcepts.slice(0,4);
   if(count)count.textContent=localized('Mostrando '+preview.length+' de '+tusneConcepts.length+' trámites disponibles','Showing '+preview.length+' of '+tusneConcepts.length+' available services');
   preview.forEach((item,index)=>featured.append(renderHomeFeaturedCard(item,index)));
   if(!preview.length){const li=document.createElement('li');const p=document.createElement('p');p.className='catalog-loading';p.textContent=localized('No hay trámites publicados para esta oficina.','No services are published for this office.');li.append(p);featured.append(li);}
  }
 }

updateCategoryNavigation();
if(!$('tusneResults'))return;
const query=$('search')?.value.trim()||'';
const visible=tusneConcepts.filter(item=>(tusneCategory==='all'||item.category===tusneCategory)&&matchesCatalogSearch(item,query));
const groups=(tusneCategory==='all'?tusneCategories:[categoryById(tusneCategory)]).map(category=>({category,items:visible.filter(item=>item.category===category.id)})).filter(group=>group.items.length);
$('tusneResults').innerHTML=groups.map(({category,items})=>'<section class="category-result-group" style="--category-color:'+category.color+'"><div class="concept-grid">'+items.map(item=>renderConceptCard(item,category)).join('')+'</div></section>').join('');
$('tusneResults').hidden=!visible.length;$('tusneEmpty').hidden=!!visible.length||catalogLoading||catalogFailed;
$('visibleConceptCount').textContent=localized('Mostrando '+visible.length+' de '+tusneConcepts.length+' conceptos','Showing '+visible.length+' of '+tusneConcepts.length+' services');
 if(catalogLoading||catalogFailed)$('visibleConceptCount').textContent=localized(catalogFailed?'Catálogo no disponible':'Cargando catálogo…',catalogFailed?'Catalogue unavailable':'Loading catalogue…');
 if($('storeShowAll'))$('storeShowAll').textContent=localized('Ver los '+tusneConcepts.length+' conceptos','View all '+tusneConcepts.length+' services');
const selected=tusneCategory==='all'?null:categoryById(tusneCategory);$('catalogResultsTitle').textContent=selected?localized(selected.name,selected.en):localized('Todos los conceptos','All services');
}
function openConceptDetail(id){const item=tusneConcepts.find(concept=>concept.id===id);if(!item)return;const category=categoryById(item.category),name=localized(item.name,item.en),unit=item.unit?localized(item.unit,item.unitEn):'',note=item.note?localized(item.note,item.noteEn):localized('Esta tarifa referencial no constituye aprobación académica ni está habilitada para pago.','This reference fee does not constitute academic approval and is not enabled for payment.');const added=(state.cart?.items||[]).some(line=>String(line.catalog_item_id)===String(item.id));$('conceptDialogContent').innerHTML='<span class="dialog-category">'+esc(localized(category.name,category.en))+'</span><h2 id="conceptDialogTitle">'+esc(name)+'</h2><p class="dialog-description">'+esc(conceptDescription(item))+'</p><div class="dialog-facts"><div class="dialog-fact"><small>'+esc(localized('Código del concepto','Service code'))+'</small><strong>'+esc(item.code||item.id)+'</strong></div><div class="dialog-fact"><small>'+esc(localized('Importe referencial','Reference amount'))+'</small><strong>'+esc(item.price+(unit?' '+unit:''))+'</strong></div><div class="dialog-fact"><small>'+esc(localized('Oficina responsable','Responsible office'))+'</small><strong>'+esc(item.office?.name||localized('Por confirmar','To be confirmed'))+'</strong></div><div class="dialog-fact"><small>'+esc(localized('Disponibilidad','Availability'))+'</small><strong>'+esc(localized('No habilitado para pago','Not enabled for payment'))+'</strong></div></div><p class="dialog-note">'+esc(note)+'</p><button class="reference-add-button dialog-add-button" type="button" data-catalog-cart="'+esc(item.id)+'" aria-pressed="'+String(added)+'">'+cartGlyph()+'<span>'+esc(localized(added?'Agregado al carrito':'Agregar al carrito',added?'Added to cart':'Add to cart'))+'</span></button>';const dialog=$('conceptDialog');dialog.style.setProperty('--dialog-color',category.color);dialog.showModal()}
function screen(name){const page=['identity','review','payment'].includes(name)?'cart':name;if(page!==marketPage){window.location.assign(marketRoutes[page]||marketRoutes.catalog);return}state.screen=name;document.body.classList.toggle('market-cart-stage',name==='cart');document.body.classList.toggle('market-payment-view',name==='payment');document.body.classList.toggle('market-login-view',name==='login');document.body.classList.toggle('commerce-view',name!=='catalog');document.querySelectorAll('.screen').forEach(x=>x.classList.toggle('visible',x.dataset.screen===name));document.querySelector('.page-grid')?.classList.toggle('cart-view',name==='cart');document.querySelectorAll('.step').forEach((step,i)=>{const order=['catalog','cart','identity','review'];step.classList.toggle('active',order[i]===name);step.classList.toggle('done',order.indexOf(name)>i)});window.scrollTo({top:0,behavior:'smooth'});}
function updateCategoryNavigation(){
 document.querySelectorAll('#storeCategoryChips [data-category-nav], #storeCategoryTiles [data-category-nav], #storeHeaderCategories [data-category-nav]').forEach(link=>{let count=link.querySelector('.store-chip-count');if(!count){count=document.createElement('span');count.className='store-chip-count';link.append(count);}count.textContent=String(tusneConcepts.filter(item=>link.dataset.categoryNav==='all'||item.category===link.dataset.categoryNav).length);});
 document.querySelectorAll('[data-category-nav]').forEach(link=>{
  const active=link.dataset.categoryNav===tusneCategory;
  link.classList.toggle('active',active);
  if(active)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');
 });
}
function scrollCatalogBelowHeader(){
 const results=document.querySelector('.catalog-results-heading'),catalog=$('tusneCatalog');
 if(!results||!catalog)return;
 const headerHeight=document.querySelector('.site-header')?.getBoundingClientRect().height||0;
 const gap=12;
 // Deja recorrido suficiente incluso cuando la categoría tiene una sola tarjeta.
 catalog.style.minHeight=Math.max(0,window.innerHeight-headerHeight-gap)+'px';
 const top=window.scrollY+results.getBoundingClientRect().top-headerHeight-gap;
 const reducedMotion=window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
 window.scrollTo({top:Math.max(0,top),behavior:reducedMotion?'instant':'smooth'});
}
function selectCatalogCategory(category,reveal=true){
 if(isMarketHome){window.location.assign('/tienda/catalogo?category='+encodeURIComponent(category));return;}
 category=normalizarCategoria(category);
 if(category!=='all'&&!tusneCategories.some(item=>item.id===category))return;
 if(marketPage!=='catalog'){window.location.assign('/tienda/catalogo?category='+encodeURIComponent(category));return}
 tusneCategory=category;if($('search'))$('search').value='';closeSearchSuggestions();
 setMainView(category==='all'?'procedures':'catalogs');renderTusneCatalog();
 if(reveal){
  if(category==='all'){if($('tusneCatalog'))$('tusneCatalog').style.minHeight='';window.scrollTo({top:0,behavior:'smooth'})}
  else if(window.requestAnimationFrame)window.requestAnimationFrame(scrollCatalogBelowHeader);
  else scrollCatalogBelowHeader();
 }
}
function setMainView(name){document.querySelectorAll('[data-main-view]').forEach(view=>{view.hidden=view.dataset.mainView!==name});document.querySelectorAll('[data-main-view-link]').forEach(link=>{const active=link.dataset.mainViewLink===name;link.classList.toggle('active',active);if(active)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current')})}
function badge(){const n=(state.cart?.items_count||0);$('cartBadge').textContent=n;const cartLink=document.querySelector('.export-cart');if(cartLink)cartLink.setAttribute('aria-label',n===1?localized('Mi carrito, 1 concepto','My cart, 1 service'):localized('Mi carrito, '+n+' conceptos','My cart, '+n+' services'));if($('drawerCartBadge'))$('drawerCartBadge').textContent=n;const mobileBadge=$('mobileCartBadge');if(mobileBadge)mobileBadge.textContent=n;if($('emptyBadge'))$('emptyBadge').textContent=n?localized(n===1?'1 concepto seleccionado':'{n} conceptos seleccionados',n===1?'1 service selected':'{n} services selected').replace('{n}',n):localized('Aún no has agregado conceptos','You have not added any services yet');}
function referenceCents(line){
  const value=line.reference_amount;
  if(typeof value!=='string'||!/^\d+(?:\.\d{1,2})?$/.test(value))return null;
  const [whole,fraction='']=value.split('.');
  const cents=Number(whole)*100+Number(fraction.padEnd(2,'0'));
  const total=cents*line.quantity;
  return Number.isSafeInteger(total)&&Number.isInteger(line.quantity)&&line.quantity>0?total:null;
}
const formatCents=cents=>catalogReferencePrice({reference_amount:(cents/100).toFixed(2)});
function referenceEstimate(items){
 const amounts=items.map(referenceCents),total=amounts.reduce((sum,value)=>sum+(value??0),0);
 return items.length&&amounts.every(value=>value!==null)&&Number.isSafeInteger(total)?formatCents(total):localized('Por confirmar','To be confirmed');
}

function renderStoreCart(){
 const list=$('storeCartLines');if(!list)return;
 const items=state.cart?.items||[];list.replaceChildren();
 $('storeCartCount').textContent=String(items.length);
 $('storeCartEmpty').hidden=items.length>0;
 $('storeCartTotal').textContent=items.length?referenceEstimate(items):formatCents(0);
 $('storeCartContinue').disabled=!items.length;
 for(const line of items){
  const row=document.createElement('div');row.className='store-cart-line';
  const copy=document.createElement('div'),title=document.createElement('strong'),amount=document.createElement('span');
  title.textContent=line.name||tusneConcepts.find(item=>String(item.id)===String(line.catalog_item_id))?.name||line.slug||'Concepto';
  const cents=referenceCents(line);amount.textContent=cents===null?localized('Por confirmar','To be confirmed'):formatCents(cents);
  copy.append(title,amount);
  const remove=document.createElement('button');remove.type='button';remove.textContent='×';remove.setAttribute('aria-label',localized('Quitar ','Remove ')+title.textContent);
  remove.onclick=async()=>{remove.disabled=true;await removeItem(line.id);remove.disabled=false;};row.append(copy,remove);list.append(row);
 }
}

function renderCart(){
 const items=state.cart?.items||[];badge();renderTusneCatalog();renderStoreCart();
 if(!$('cartRows')){updateCartAction();return}
 const count=items.length,cartIsEmpty=count===0;
 $('cartEmptyState').hidden=!cartIsEmpty;
 document.querySelector('.cart-review-panel').classList.toggle('is-empty',cartIsEmpty);
 document.querySelector('.page-grid').classList.toggle('cart-has-items',!cartIsEmpty);
 $('cartListHeading').hidden=cartIsEmpty;
 $('cartPurchaseSummary').hidden=cartIsEmpty;
 const estimate=cartIsEmpty?formatCents(0):referenceEstimate(items);
 $('cartSummaryEstimate').textContent=estimate;
 $('cartSummaryCount').textContent=String(count);
 $('cartTotalCount').textContent=localized(count===1?'1 concepto':count+' conceptos',count===1?'1 service':count+' services');
 $('sideCartSummary').textContent=cartIsEmpty?localized('Organiza tus conceptos antes de continuar.','Organize your services before continuing.'):localized('Importes del catálogo oficial.','Official catalog amounts.');
 const clearButton=$('cartClearAll');
 if(clearButton)clearButton.onclick=async()=>{
  clearButton.disabled=true;
  try{
   for(const line of [...(state.cart?.items||[])])state.cart=await api('/api/v1/tienda/carritos/actual/items/'+line.id,'DELETE',null,!state.owned);
   toast(localized('Carrito vaciado.','Cart cleared.'));
  }catch(error){toast(error.message,true)}
  finally{clearButton.disabled=false;renderCart()}
 };
 const list=$('cartRows');list.replaceChildren();
 const trash='<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"/></svg>';
 function appendRow({name,detail,price,icon,remove}){
  const row=document.createElement('div');row.className='cart-row cart-service-row';
  const visual=document.createElement('span');visual.className='cart-service-icon';visual.setAttribute('aria-hidden','true');visual.textContent=icon;
  const info=document.createElement('div');info.className='cart-service-info';
  const title=document.createElement('b');title.textContent=name;
  const meta=document.createElement('small');meta.textContent=detail;info.append(title,meta);
  const amount=document.createElement('strong');amount.className='cart-service-price'+(price.startsWith('S/ ')?'':' is-pending');amount.textContent=price;
  const amountBox=document.createElement('div');amountBox.className='cart-service-amount';amountBox.append(amount);
  if(price.startsWith('S/ ')){const rate=document.createElement('span');rate.className='cart-official-rate';rate.textContent=localized('Tarifa oficial','Official rate');amountBox.append(rate)}
  row.append(visual,info,amountBox);
  if(remove){const button=document.createElement('button');button.type='button';button.className='mini cart-remove';button.innerHTML=trash;button.setAttribute('aria-label',localized('Quitar ','Remove ')+name);button.title=localized('Quitar','Remove');button.onclick=remove;row.append(button)}
  list.append(row);
 }
 for(const [index,line] of items.entries())appendRow({name:line.name||tusneConcepts.find(item=>item.id===String(line.catalog_item_id))?.name||line.slug||localized('Concepto ','Service ')+line.catalog_item_id,detail:localized('Posgrado · Cantidad ','Graduate School · Quantity ')+line.quantity,price:referenceCents(line)===null?localized('Por confirmar','To be confirmed'):formatCents(referenceCents(line)),icon:String(index+1).padStart(2,'0'),remove:()=>removeItem(line.id)});
 updateCartAction();
}
function catalogMessage(message,error=false){
 const status=$('catalogStatus');if(status){status.textContent=message;status.hidden=!message;status.setAttribute('role',error?'alert':'status')}
 if($('catalogRetry'))$('catalogRetry').hidden=!error;
}
async function loadCatalog(){
 const request=++catalogRequest;
 catalogLoading=true;catalogFailed=false;
 tusneConcepts=[];renderTusneCatalog();closeSearchSuggestions();
 const office=state.office;
 if(!office){catalogMessage(localized('Selecciona una oficina para ver sus conceptos.','Select an office to view its services.'));return}
 catalogMessage(localized('Cargando catálogo…','Loading catalog…'));
 try{
  const data=await api('/api/v1/tienda/catalogo?office_id='+encodeURIComponent(office));
  if(request!==catalogRequest)return;
  if(!Array.isArray(data))throw new Error('Respuesta de catálogo no válida.');
  tusneConcepts=data.filter(item=>Number.isSafeInteger(item.id)&&item.id>0).map(item=>({
   ...item,id:String(item.id),en:item.name,category:categoryById(item.category).id,
   descriptionEn:item.description,price:catalogReferencePrice(item),
   note:item.requirements||localized('Importe oficial. Pago aún no disponible.','Official amount. Payment unavailable.'),
   noteEn:item.requirements||'Official amount. Payment unavailable.'
  }));
  catalogLoading=false;catalogFailed=false;
  renderTusneCatalog();renderCart();
  if(document.activeElement===searchInput&&searchInput?.value.trim())renderSearchSuggestions();
  catalogMessage(tusneConcepts.length?'':localized('Esta oficina no tiene conceptos publicados disponibles.','This office has no available published services.'));
 }catch(e){if(request!==catalogRequest)return;catalogLoading=false;catalogFailed=true;renderTusneCatalog();catalogMessage(localized('No se pudo cargar el catálogo. Reintenta.','Could not load the catalog. Retry.'),true)}
}
async function loadOffices(){
 if(!$('catalogOffice'))return;
 catalogMessage(localized('Cargando oficinas…','Loading offices…'));
 try{
  const data=await api('/api/v1/tienda/catalogo/oficinas');
  if(!Array.isArray(data))throw new Error('Respuesta de oficinas no válida.');
  const select=$('catalogOffice');
  const offices=data.filter(item=>Number.isSafeInteger(item.id)&&item.id>0);
  if($('catalogOfficeControls'))$('catalogOfficeControls').hidden=offices.length<=1;
  select.innerHTML='<option value="">'+esc(localized('Selecciona una oficina','Select an office'))+'</option>'+offices.map(office=>'<option value="'+office.id+'">'+esc(office.name)+'</option>').join('');
  const requested=new URLSearchParams(window.location.search).get('office_id');
  const preferred=requested||state.office;
  state.office=offices.some(office=>String(office.id)===String(preferred))?String(preferred):(offices.length===1?String(offices[0].id):'');
  select.value=state.office;select.disabled=!offices.length;
  if(state.office)sessionStorage.setItem('undc_office_id',state.office);else sessionStorage.removeItem('undc_office_id');
  if(!offices.length){catalogLoading=false;tusneConcepts=[];renderTusneCatalog();catalogMessage(localized('No hay oficinas con catálogo disponible.','No offices have an available catalog.'));return}
  await loadCatalog();
 }catch(e){catalogLoading=false;catalogFailed=true;renderTusneCatalog();catalogMessage(localized('No se pudieron cargar las oficinas. Reintenta.','Could not load offices. Retry.'),true)}
}
$('catalogOffice')?.addEventListener('change',()=>{state.office=$('catalogOffice').value;sessionStorage.setItem('undc_office_id',state.office);loadCatalog()});
$('catalogRetry')?.addEventListener('click',loadOffices);
function ensureCart(){
 if(!cartRequest)cartRequest=loadAnonymousCart().finally(()=>{cartRequest=null});
 return cartRequest;
}
async function loadAnonymousCart(){if(state.token){try{state.cart=await api('/api/v1/tienda/carritos/actual','GET',null,true);renderCart();return}catch(e){if(![401,404].includes(e.status))throw e;sessionStorage.removeItem('undc_cart_token');state.token=null}}
const result=await api('/api/v1/tienda/carritos','POST');state.token=result.token;sessionStorage.setItem('undc_cart_token',state.token);state.cart=result.cart;state.owned=false;renderCart()}
async function addItem(id){
 if(pendingItems.has(id))return;
 pendingItems.add(id);
 try{
  if(!tusneConcepts.some(item=>item.id===String(id)))return;
  if(!state.owned)await ensureCart();
  state.cart=await api('/api/v1/tienda/carritos/actual/items','POST',{catalog_item_id:Number(id),quantity:1},!state.owned);
  renderCart();renderTusneCatalog();toast('¡Concepto agregado al carrito!');
 }catch(e){toast(e.message,true)}finally{pendingItems.delete(id)}
}
async function removeItem(id){try{state.cart=await api('/api/v1/tienda/carritos/actual/items/'+id,'DELETE',null,!state.owned);renderCart();renderTusneCatalog();toast('Concepto retirado.')}catch(e){toast(e.message,true)}}
function cartHasConcepts(){return (state.cart?.items?.length||0)>0}
function updateCartAction(){
 const hasItems=cartHasConcepts();
 const label=state.authenticated?localized('Revisar mi precompra','Review my selection'):localized('Iniciar sesión para continuar','Sign in to continue');
 for(const id of ['cartContinue','sideContinue']){const button=$(id);if(!button)continue;button.disabled=!hasItems;button.textContent=label+' →'}
}
async function authState(){const res=await fetch('/api/v1/acceso/estado',{headers:{Accept:'application/json'},credentials:'same-origin'});if(res.status===401){state.authenticated=false;updateCartAction();return false}if(!res.ok)throw new Error('No se pudo verificar la sesión.');state.authenticated=true;const account=await res.json();state.profileComplete=account.data?.profile_complete!==false;if(!state.profileComplete&&!['profile','register'].includes(marketPage))window.location.assign('/tienda/perfil');updateCartAction();return true}
async function purchase(){if(!cartHasConcepts()){toast('Agrega al menos un concepto para continuar.',true);return}screen('cart');await continuePurchase()}
async function continuePurchase(){
try{
 if(!cartHasConcepts()){toast(localized('Agrega al menos un concepto para continuar.','Add at least one service to continue.'),true);return}
 if(!(await authState())){sessionStorage.setItem('undc_resume_purchase','1');screen('login');$('marketLoginTitle')?.focus({preventScroll:true});return}
 if(state.profileComplete===false)return;
 // Only the server cart can continue to pre-purchase review.

if(state.token&&state.cart?.items_count>0&&!state.owned){await api('/api/v1/tienda/precompra/vincular-carrito','POST',{cart_token:state.token});sessionStorage.removeItem('undc_cart_token');state.token=null;state.owned=true}
await refreshReview()}catch(e){toast(e.message,true)}}

async function showPaymentPreview(profile=null){
 profile=profile||await api('/api/v1/acceso/perfil');state.profile=profile;
 const institutional=state.cart?.items||[];
 $('paymentBuyerName').textContent=[profile?.first_names,profile?.last_names].filter(Boolean).join(' ');
 $('paymentBuyerDocument').textContent=[profile?.document_type,profile?.document_number?'•••• '+String(profile.document_number).slice(-4):''].filter(Boolean).join(' ');
 $('paymentBuyerInitials').textContent=[profile?.first_names,profile?.last_names].filter(Boolean).map(name=>Array.from(name.trim())[0]||'').join('').toLocaleUpperCase();
 $('paymentBuyerEmail').textContent=profile?.contact_email||'';
 const box=$('paymentPreviewItems');box.replaceChildren();
 for(const item of institutional){const row=document.createElement('div');row.className='payment-preview-line';const name=document.createElement('strong');name.textContent=item.name||tusneConcepts.find(concept=>concept.id===String(item.catalog_item_id))?.name||item.slug||'Concepto';const meta=document.createElement('small');meta.textContent=localized('Posgrado · Cantidad ','Graduate School · Quantity ')+item.quantity;name.append(meta);const price=document.createElement('span');price.className=referenceCents(item)===null?'is-pending':'';price.textContent=referenceCents(item)===null?localized('Por confirmar','To be confirmed'):formatCents(referenceCents(item));row.append(name,price);box.append(row)}
 $('paymentPreviewCount').textContent=String(institutional.length);
 $('paymentSelectionCount').textContent=localized(institutional.length===1?'1 concepto':institutional.length+' conceptos',institutional.length===1?'1 service':institutional.length+' services');
 $('paymentTotalLabel').textContent=localized('Total del pedido','Order total');
 $('paymentPreviewTotal').textContent=referenceEstimate(institutional);
 screen('payment');$('paymentPreviewTitle').focus({preventScroll:true});
 document.dispatchEvent(new CustomEvent('undc:payment-review',{detail:{cartId:state.cart?.id}}));
}

async function refreshReview(){
const data=await api('/api/v1/tienda/precompra/resumen');state.owned=!!data.cart;state.cart=data.cart;state.profile=data.profile;renderCart();
if(!data.profile_complete){screen('identity');$('loginBox').hidden=true;$('profileBox').hidden=false;
if(data.profile)for(const [key,value] of Object.entries(data.profile)){const el=$('profileForm').elements.namedItem(key);if(el&&typeof value==='string')el.value=value}return;}
if(data.next_step!=='review'){screen('catalog');toast('No hay conceptos pendientes en tu carrito.');return}
await showPaymentPreview(data.profile);}

async function restore(){
if(['profile','register','orders'].includes(marketPage))return;
try{if(await authState()){if(state.profileComplete===false)return;const owned=await api('/api/v1/tienda/precompra/resumen');if(owned.cart){state.owned=true;state.cart=owned.cart;state.token=null;sessionStorage.removeItem('undc_cart_token');renderCart()}}
if(!state.owned)await ensureCart();
if(state.authenticated&&sessionStorage.getItem('undc_resume_purchase')==='1'){if(marketPage!=='cart'){screen('cart');return}sessionStorage.removeItem('undc_resume_purchase');await continuePurchase();}
}catch(e){toast(e.message,true)}}

const searchInput=$('search'),searchSuggestions=$('searchSuggestions');
// Float suggestions outside the hero's clipped decorative box.
if(isMarketHome&&searchSuggestions){document.body.append(searchSuggestions);searchSuggestions.classList.add('home-search-overlay');}
function positionHomeSuggestions(){
 if(!isMarketHome||!searchSuggestions||searchSuggestions.hidden||!searchInput)return;
 const rect=searchInput.closest('form').getBoundingClientRect();
 const below=window.innerHeight-rect.bottom-16,above=rect.top-16;
 const up=below<150&&above>below,height=Math.min(280,Math.max(80,up?above:below));
 Object.assign(searchSuggestions.style,{position:'fixed',left:rect.left+'px',width:rect.width+'px',maxHeight:height+'px',top:up?'auto':(rect.bottom+8)+'px',bottom:up?(window.innerHeight-rect.top+8)+'px':'auto'});
}
let searchPositionFrame=0;
function scheduleSearchPosition(){if(searchPositionFrame)return;searchPositionFrame=requestAnimationFrame(()=>{searchPositionFrame=0;positionHomeSuggestions();});}
if(isMarketHome){window.addEventListener('scroll',scheduleSearchPosition,{passive:true});window.addEventListener('resize',scheduleSearchPosition,{passive:true});}

let suggestedProducts=[],activeSuggestion=-1;
function closeSearchSuggestions(){if(searchSuggestions)searchSuggestions.hidden=true;searchInput?.setAttribute('aria-expanded','false');searchInput?.removeAttribute('aria-activedescendant');activeSuggestion=-1}
function setHeaderSearchOpen(open,focus=true){
 if(marketPage==='catalog'){if(!open)closeSearchSuggestions();else if(focus)$('search')?.focus();return;}
 const form=$('headerSearch'),toggle=$('catalogSearchToggle');if(!form||!toggle)return;
 form.hidden=!open;toggle.setAttribute('aria-expanded',String(open));
 toggle.setAttribute('aria-label',localized(open?'Cerrar buscador':'Abrir buscador',open?'Close search':'Open search'));
 if(open){if(focus)searchInput?.focus()}else{closeSearchSuggestions();if(focus)toggle.focus()}
}
$('catalogSearchToggle')?.addEventListener('click',()=>setHeaderSearchOpen($('headerSearch').hidden));
$('headerSearch')?.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();setHeaderSearchOpen(false)}});
function catalogSuggestions(query){
 const normalized=normalizeCatalogSearch(query);if(!normalized)return [];
 return tusneConcepts.filter(item=>matchesCatalogSearch(item,query)).sort((a,b)=>{
  const rank=item=>{const name=normalizeCatalogSearch(localized(item.name,item.en));return name===normalized?0:name.startsWith(normalized)?1:2};
  return rank(a)-rank(b);
 }).slice(0,6);
}
function renderSearchSuggestions(){
 if(!searchInput||!searchSuggestions)return;
 suggestedProducts=catalogSuggestions(searchInput.value);activeSuggestion=-1;
 searchInput.removeAttribute('aria-activedescendant');
 if(!searchInput.value.trim()){closeSearchSuggestions();return}
 if(catalogLoading||catalogFailed){searchSuggestions.textContent=localized(catalogFailed?'No se pudo cargar el catálogo. Reintenta.':'Cargando conceptos…',catalogFailed?'Could not load the catalogue. Retry.':'Loading services…');searchSuggestions.hidden=false;searchInput.setAttribute('aria-expanded','true');positionHomeSuggestions();return;}
 searchSuggestions.innerHTML=suggestedProducts.length?suggestedProducts.map((item,index)=>'<div class="search-suggestion" id="searchSuggestion'+index+'" role="option" aria-selected="false" data-search-suggestion="'+index+'"><strong>'+esc(localized(item.name,item.en))+'</strong><small>'+esc(localized(categoryById(item.category).name,categoryById(item.category).en))+' · '+esc(item.price)+'</small></div>').join(''):'<div class="search-no-results">'+esc(localized('No encontramos productos. Prueba otro nombre.','No products found. Try another name.'))+'</div>';
 searchSuggestions.hidden=false;searchInput.setAttribute('aria-expanded','true');positionHomeSuggestions();
}
function chooseSearchSuggestion(index){
 const item=suggestedProducts[index];if(!item)return;
 searchInput.value=localized(item.name,item.en);closeSearchSuggestions();searchCatalog(true);
}
searchInput?.addEventListener('focus',renderSearchSuggestions);
searchInput?.addEventListener('keydown',event=>{
 if(event.key==='Escape'){closeSearchSuggestions();return}
 if(searchSuggestions?.hidden)return;
 if(['ArrowDown','ArrowUp'].includes(event.key)&&suggestedProducts.length){
  event.preventDefault();activeSuggestion=(activeSuggestion+(event.key==='ArrowDown'?1:-1)+suggestedProducts.length)%suggestedProducts.length;
  searchSuggestions.querySelectorAll('[role="option"]').forEach((option,index)=>option.setAttribute('aria-selected',String(index===activeSuggestion)));
  searchInput.setAttribute('aria-activedescendant','searchSuggestion'+activeSuggestion);
 }else if(event.key==='Enter'&&activeSuggestion>=0){event.preventDefault();chooseSearchSuggestion(activeSuggestion)}
});
searchSuggestions?.addEventListener('click',event=>{const option=event.target.closest('[data-search-suggestion]');if(option)chooseSearchSuggestion(Number(option.dataset.searchSuggestion))});
document.addEventListener('click',event=>{if(!event.target.closest('.header-search')&&!searchSuggestions?.contains(event.target))closeSearchSuggestions()});
document.addEventListener('focusin',event=>{if(!event.target.closest('.header-search')&&!searchSuggestions?.contains(event.target))closeSearchSuggestions()});

$('search')?.addEventListener('input',()=>{if(!isMarketHome)searchCatalog();renderSearchSuggestions();});
$('homeFeaturedCards')?.addEventListener('click',async event=>{
 const button=event.target.closest('[data-store-cart]');
 if(!button)return;
 button.disabled=true;
 const id=button.dataset.storeCart;
 const line=(state.cart?.items||[]).find(item=>String(item.catalog_item_id)===id);
 try{if(line)await removeItem(line.id);else await addItem(id);}
 finally{button.disabled=false;}
});
$('tusneResults')?.addEventListener('click',async event=>{
 const cartButton=event.target.closest('[data-store-cart]');
 if(cartButton){cartButton.disabled=true;const id=cartButton.dataset.storeCart,line=(state.cart?.items||[]).find(item=>String(item.catalog_item_id)===id);try{if(line)await removeItem(line.id);else await addItem(id);}finally{cartButton.disabled=false;}return;}
 const button=event.target.closest('[data-concept-detail]');if(button)openConceptDetail(button.dataset.conceptDetail);
});
document.querySelectorAll('[data-store-quick]').forEach(link=>link.addEventListener('click',event=>{event.preventDefault();if($('search'))$('search').value=link.dataset.storeQuick;searchCatalog(true);}));
$('storeShowAll')?.addEventListener('click',()=>{selectCatalogCategory('all',false);$('tusneCatalog')?.scrollIntoView({behavior:window.matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth',block:'start'});});
$('storeCartContinue')?.addEventListener('click',()=>window.location.assign('/tienda/carrito'));
$('conceptDialogContent')?.addEventListener('click',async event=>{const button=event.target.closest('[data-catalog-cart]');if(!button)return;button.disabled=true;try{await addItem(button.dataset.catalogCart);if((state.cart?.items||[]).some(line=>String(line.catalog_item_id)===String(button.dataset.catalogCart)))$('conceptDialog')?.close()}finally{button.disabled=false}});
$('clearCatalogFilters')?.addEventListener('click',()=>{tusneCategory='all';$('search').value='';renderTusneCatalog();});
$('conceptDialogClose')?.addEventListener('click',()=>$('conceptDialog').close());$('conceptDialog')?.addEventListener('click',event=>{if(event.target===$('conceptDialog'))$('conceptDialog').close()});
const headerNav=$('headerNavPanel'),menuButton=$('headerMenuButton'),mobileDrawer=$('mobileDrawer');
const closeHeaderMenu=()=>{headerNav?.classList.remove('is-open');if(mobileDrawer?.open)mobileDrawer.close();menuButton?.setAttribute('aria-expanded','false');document.body.classList.remove('mobile-drawer-open')};
menuButton?.addEventListener('click',()=>{if(!mobileDrawer)return;if(mobileDrawer.open){closeHeaderMenu();return}mobileDrawer.showModal();document.body.classList.add('mobile-drawer-open');menuButton.setAttribute('aria-expanded','true');$('mobileDrawerClose').focus()});
$('mobileDrawerClose')?.addEventListener('click',closeHeaderMenu);
mobileDrawer?.addEventListener('close',()=>{menuButton?.setAttribute('aria-expanded','false');document.body.classList.remove('mobile-drawer-open')});
mobileDrawer?.addEventListener('click',event=>{if(event.target!==mobileDrawer)return;const box=mobileDrawer.getBoundingClientRect();if(event.clientX<box.left||event.clientX>box.right||event.clientY<box.top||event.clientY>box.bottom)closeHeaderMenu()});
mobileDrawer?.querySelectorAll('[data-accessibility-toggle]').forEach(button=>button.addEventListener('click',closeHeaderMenu));
window.addEventListener('resize',()=>{if(window.innerWidth>940)closeHeaderMenu()});
document.querySelector('.header-search')?.addEventListener('submit',event=>{event.preventDefault();closeSearchSuggestions();searchCatalog(true);closeHeaderMenu()});
document.querySelectorAll('.nav-links a, .drawer-links a').forEach(link=>link.addEventListener('click',event=>{const view=link.dataset.mainViewLink;if(view){event.preventDefault();if(marketPage!=='catalog'){window.location.assign('/tienda?view='+encodeURIComponent(view));return}if(view==='procedures'){tusneCategory='all';renderTusneCatalog()}setMainView(view)}closeHeaderMenu()}));
$('cartButton')?.addEventListener('click',()=>screen('cart'));$('mobileCartButton')?.addEventListener('click',()=>{screen('cart');closeHeaderMenu()});$('sideContinue')?.addEventListener('click',purchase);$('cartContinue')?.addEventListener('click',continuePurchase);
document.querySelectorAll('[data-go]').forEach(el=>el.addEventListener('click',()=>screen(el.dataset.go)));
$('googleButton')?.addEventListener('click',()=>{sessionStorage.setItem('undc_resume_purchase','1');window.location.assign('/auth/google/redirect')});
$('editPaymentBuyer')?.addEventListener('click',()=>{
 screen('identity');$('loginBox').hidden=true;$('profileBox').hidden=false;
 for(const [key,value] of Object.entries(state.profile||{})){const el=$('profileForm').elements.namedItem(key);if(el&&typeof value==='string')el.value=value}
 $('firstNames').focus({preventScroll:true});
});
$('profileForm')?.addEventListener('submit',async event=>{event.preventDefault();const form=new FormData(event.currentTarget);
try{await api('/api/v1/acceso/perfil','PUT',Object.fromEntries(form.entries()));await refreshReview();toast('Tus datos quedaron guardados para próximas compras.')}catch(e){let msg=e.message;if(e.errors){msg=Object.values(e.errors).flat().join(' ')}toast(msg,true)}});
renderTusneCatalog();loadOffices();restore();

/* Accessibility panel: browser-native speech, local preferences, keyboard access. */
const accessibilityPanel=$('accessibilityPanel');
const accessibilityTriggers=[...document.querySelectorAll('[data-accessibility-toggle]')];
if(accessibilityPanel){
let accessibilityOpener=null, accessibilitySelection='', accessibilityTheme='dark';
const preference=(key,fallback)=>{try{return localStorage.getItem(key)||fallback}catch{return fallback}};
const savePreference=(key,value)=>{try{localStorage.setItem(key,String(value))}catch{}};
let accessibilitySize=Math.max(1,Math.min(2,Number(preference('undc_accessibility_size','1'))||1));
function setAccessibilitySize(value){
 accessibilitySize=Math.round(Math.max(1,Math.min(2,value))*10)/10;
 document.documentElement.style.setProperty('--a11y-text-scale',String(accessibilitySize));
 document.documentElement.toggleAttribute('data-accessibility-text',accessibilitySize>1);
 $('accessibilityTextSize').textContent=Math.round(accessibilitySize*100)+' %';
 $('accessibilitySmaller').disabled=accessibilitySize<=1;
 $('accessibilityLarger').disabled=accessibilitySize>=2;
 savePreference('undc_accessibility_size',accessibilitySize);
}
function setAccessibilityTheme(value){
 accessibilityTheme=['light','sepia','dark','contrast','yellow'].includes(value)?value:'dark';
 delete document.body.dataset.accessibilityColor;
 const base=['light','sepia'].includes(accessibilityTheme)?'light':'dark';
 applyTheme(base);savePreference('undc_theme',base);
 if(!['light','dark'].includes(accessibilityTheme))document.body.dataset.accessibilityColor=accessibilityTheme;
 document.querySelectorAll('[data-accessibility-theme]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.accessibilityTheme===accessibilityTheme)));
 savePreference('undc_accessibility_theme',accessibilityTheme);
}
function closeAccessibility(restoreFocus=false){
 accessibilityPanel.hidden=true;
 accessibilityTriggers.forEach(button=>button.setAttribute('aria-expanded','false'));
 if(restoreFocus&&accessibilityOpener?.isConnected)accessibilityOpener.focus();
}
accessibilityTriggers.forEach(button=>{
 button.addEventListener('pointerdown',()=>{const selected=window.getSelection()?.toString().trim();if(selected)accessibilitySelection=selected});
 button.addEventListener('click',()=>{
  if(!accessibilityPanel.hidden){closeAccessibility(true);return}
  const selected=window.getSelection()?.toString().trim();if(selected)accessibilitySelection=selected;
  accessibilityOpener=button;
  accessibilityPanel.hidden=false;
  accessibilityTriggers.forEach(item=>item.setAttribute('aria-expanded','true'));
  $('accessibilityClose').focus();
 });
});
$('accessibilityClose').addEventListener('click',()=>closeAccessibility(true));
document.addEventListener('keydown',event=>{if(event.key==='Escape'&&!accessibilityPanel.hidden){event.preventDefault();event.stopPropagation();closeAccessibility(true)}});
document.addEventListener('click',event=>{if(!accessibilityPanel.hidden&&!accessibilityPanel.contains(event.target)&&!accessibilityTriggers.some(button=>button.contains(event.target)))closeAccessibility()});
document.addEventListener('selectionchange',()=>{
 const selection=window.getSelection(),selected=selection?.toString().trim();
 if(selected&&!selection.anchorNode?.parentElement?.closest('#accessibilityPanel'))accessibilitySelection=selected;
});
$('accessibilitySmaller').addEventListener('click',()=>setAccessibilitySize(accessibilitySize-.1));
$('accessibilityLarger').addEventListener('click',()=>setAccessibilitySize(accessibilitySize+.1));
document.querySelectorAll('[data-accessibility-theme]').forEach(button=>button.addEventListener('click',()=>setAccessibilityTheme(button.dataset.accessibilityTheme)));
setAccessibilitySize(accessibilitySize);
setAccessibilityTheme(preference('undc_accessibility_theme',preference('undc_theme','dark')));

const speechAvailable='speechSynthesis' in window&&'SpeechSynthesisUtterance' in window;
const speechEngine=speechAvailable?window.speechSynthesis:null;
let speechVoices=[],speechGeneration=0,speechUtterance=null;
const voiceSelect=$('accessibilityVoice'),rateInput=$('accessibilityRate');
rateInput.value=String(Math.max(.5,Math.min(2,Number(preference('undc_accessibility_rate','1'))||1)));
function updateSpeechRate(){
 $('accessibilityRateValue').textContent=Number(rateInput.value).toFixed(1)+'×';
 rateInput.setAttribute('aria-valuetext',Number(rateInput.value).toFixed(1)+'×');
 savePreference('undc_accessibility_rate',rateInput.value);
}
function setReadingState(value){
 const labels={inactive:['Lectura: inactiva','Reading: inactive'],active:['Lectura: activa','Reading: active'],paused:['Lectura: pausada','Reading: paused']};
 const badge=$('accessibilityReadingState');badge.textContent=labels[value][currentLanguage==='en'?1:0];badge.dataset.reading=value;
 $('accessibilityPause').disabled=value==='inactive';
 $('accessibilityPause').setAttribute('aria-pressed',String(value==='paused'));
 $('accessibilityPauseLabel').textContent=localized(value==='paused'?'Reanudar':'Pausar',value==='paused'?'Resume':'Pause');
}
function speechStatus(es,en){$('accessibilityStatus').textContent=currentLanguage==='en'?en:es}
function stopReading(announce=true){speechGeneration++;speechEngine?.cancel();speechUtterance=null;setReadingState('inactive');if(announce)speechStatus('Lectura detenida.','Reading stopped.')}
function populateVoices(){
 const saved=voiceSelect.value||preference('undc_accessibility_voice','');
 speechVoices=speechEngine?.getVoices()||[];
 voiceSelect.replaceChildren();
 const automatic=document.createElement('option');automatic.value='';automatic.textContent=currentLanguage==='en'?'Automatic (page language)':'Automática (idioma de la página)';voiceSelect.append(automatic);
 speechVoices.forEach(voice=>{const option=document.createElement('option');option.value=voice.voiceURI;option.textContent=voice.name+' ('+voice.lang+')';voiceSelect.append(option)});
 voiceSelect.value=speechVoices.some(voice=>voice.voiceURI===saved)?saved:'';
}
function readText(text){
 if(!speechAvailable)return;
 stopReading(false);
 const clean=String(text||'').replace(/\s+/g,' ').trim();
 if(!clean){speechStatus('Selecciona primero un texto de la página.','Select some page text first.');return}
 // Queue short utterances to avoid long-text truncation in speech engines.
 const chunks=clean.match(/.{1,180}(?:\s|$)|.{1,180}/g)||[clean];
 const generation=speechGeneration,chosen=speechVoices.find(voice=>voice.voiceURI===voiceSelect.value);
 const language=currentLanguage==='en'?'en':'es';
 const voice=chosen||speechVoices.find(item=>item.lang.toLowerCase().startsWith(language));
 let next=0;
 const speakNext=()=>{
  if(generation!==speechGeneration)return;
  if(next>=chunks.length){speechUtterance=null;setReadingState('inactive');speechStatus('Lectura finalizada.','Reading finished.');return}
  const utterance=new window.SpeechSynthesisUtterance(chunks[next++]);
  speechUtterance=utterance;utterance.lang=voice?.lang||(language==='en'?'en-US':'es-PE');
  if(voice)utterance.voice=voice;
  utterance.rate=Number(rateInput.value);
  utterance.onend=speakNext;
  utterance.onerror=event=>{if(generation===speechGeneration&&event.error!=='canceled'&&event.error!=='interrupted'){setReadingState('inactive');speechStatus('No se pudo iniciar la voz. Prueba otra voz disponible.','Could not start speech. Try another available voice.')}};
  speechEngine.speak(utterance);
 };
 setReadingState('active');speechStatus('Leyendo…','Reading…');speakNext();
}
$('accessibilitySelection').addEventListener('click',()=>readText(window.getSelection()?.toString().trim()||accessibilitySelection));
$('accessibilityPage').addEventListener('click',()=>{
 const hero=[...document.querySelectorAll('.hero')].find(element=>!element.hidden);
 readText([hero?.innerText,document.querySelector('main')?.innerText].filter(Boolean).join('. '));
});
$('accessibilityPause').addEventListener('click',()=>{
 if(!speechAvailable||!speechUtterance)return;
 const paused=$('accessibilityReadingState').dataset.reading==='paused';
 if(paused){speechEngine.resume();setReadingState('active');speechStatus('Leyendo…','Reading…')}
 else{speechEngine.pause();setReadingState('paused');speechStatus('Lectura pausada.','Reading paused.')}
});
$('accessibilityStop').addEventListener('click',()=>stopReading());
voiceSelect.addEventListener('change',()=>{savePreference('undc_accessibility_voice',voiceSelect.value);stopReading(false)});
rateInput.addEventListener('input',()=>{updateSpeechRate();stopReading(false)});
$('accessibilityReset').addEventListener('click',()=>{
 stopReading(false);setAccessibilitySize(1);setAccessibilityTheme('light');
 voiceSelect.value='';savePreference('undc_accessibility_voice','');rateInput.value='1';updateSpeechRate();
 speechStatus('Configuración restablecida.','Settings reset.');
});
updateSpeechRate();populateVoices();setReadingState('inactive');
if(speechAvailable){
 speechEngine.addEventListener('voiceschanged',populateVoices);
 window.addEventListener('pagehide',()=>stopReading(false));
}else{
 ['accessibilitySelection','accessibilityPage','accessibilityPause','accessibilityStop','accessibilityVoice','accessibilityRate'].forEach(id=>$(id).disabled=true);
 speechStatus('La lectura en voz alta no está disponible en este navegador.','Read aloud is not available in this browser.');
}
document.querySelectorAll('[data-language]').forEach(button=>button.addEventListener('click',()=>{stopReading(false);populateVoices();if(speechAvailable)$('accessibilityStatus').textContent=''}));
}


document.querySelectorAll('[data-login-trigger]').forEach(link=>link.addEventListener('click',event=>{
 event.preventDefault();closeHeaderMenu();screen('login');$('marketLoginTitle')?.focus({preventScroll:true});
}));
$('marketLoginGoogle')?.addEventListener('click',()=>{if(cartHasConcepts())sessionStorage.setItem('undc_resume_purchase','1')});
document.querySelectorAll('[data-category-nav]').forEach(link=>link.addEventListener('click',event=>{event.preventDefault();closeHeaderMenu();selectCatalogCategory(link.dataset.categoryNav)}));
const requestedCategory=new URLSearchParams(window.location.search).get('category');
if(requestedCategory)selectCatalogCategory(requestedCategory,false);
const requestedView=new URLSearchParams(window.location.search).get('view');
if(marketPage==='catalog'&&['procedures','catalogs','categories'].includes(requestedView))setMainView(requestedView);

const requestedSearch=new URLSearchParams(window.location.search).get('q');
if(marketPage==='catalog'&&requestedSearch!==null&&$('search')){setHeaderSearchOpen(true,false);$('search').value=requestedSearch;searchCatalog(true)}

document.addEventListener('click',event=>{document.querySelectorAll('.account-menu[open]').forEach(menu=>{if(!menu.contains(event.target))menu.open=false})});
document.addEventListener('keydown',event=>{if(event.key==='Escape')document.querySelectorAll('.account-menu[open]').forEach(menu=>{menu.open=false;menu.querySelector('summary')?.focus()})});
document.querySelectorAll('[data-logout-form]').forEach(form=>form.addEventListener('submit',()=>{sessionStorage.removeItem('undc_resume_purchase');sessionStorage.removeItem('undc_cart_token')}));

})();

