(()=>{'use strict';
const $=id=>document.getElementById(id), csrf=document.querySelector('meta[name="csrf-token"]').content;
const marketPage=document.body.dataset.marketPage||'catalog';
const isMarketHome=!!document.getElementById('marketHome');
const marketRoutes={catalog:'/tienda/catalogo',cart:'/tienda/carrito',login:'/tienda/login'};
const state={token:sessionStorage.getItem('undc_cart_token'),cart:null,owned:false,profile:null,office:sessionStorage.getItem('undc_office_id')||'',catalog:[],screen:marketPage,authenticated:false};
let currentLanguage=['en','pt'].includes(localStorage.getItem('undc_language'))?localStorage.getItem('undc_language'):'es';
const originalTextNodes=new WeakMap(),originalAttributes=new WeakMap();
const originalDocumentTitle=document.title,originalDescription=document.querySelector('meta[name="description"]')?.content||'';
const englishSourcePairs={
"Tus metas avanzan.":"Your goals move forward.",
"Tus trámites también.":"So do your procedures.",
"Explorar trámites":"Explore services",
"Pausar carrusel":"Pause carousel",
"Reanudar carrusel":"Resume carousel",
"Estándar":"Standard","Cálido":"Warm","Azul oscuro":"Dark blue","Alto contraste":"High contrast","Invertido":"Inverted","Pausar":"Pause","Reanudar":"Resume","Restablecer ajustes":"Reset settings",
"Tienda virtual de pagos de la UNDC":"UNDC virtual payment store",
"Asistente universitario UNDC con birrete y computadora":"UNDC university assistant with graduation cap and laptop",
"Organiza tus trámites":"Organize your services",
"Acceso a tu perfil":"Access your profile",
"Consulta en línea":"Browse online",
"Contraseña":"Password",
"¿Olvidaste tu contraseña?":"Forgot your password?",
"Iniciar sesión":"Sign in",
"¿Aún no tienes una cuenta?":"Don't have an account yet?",
"o":"or",
"Resumen de tu selección":"Selection summary",
"Tu carrito está vacío":"Your cart is empty",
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
'Escudo de la Universidad Nacional de Cañete':'National University of Cañete crest',
'Configuraciones':'Settings',
'Modo oscuro':'Dark mode',
'Modo claro':'Light mode',
'Abrir carrito':'Open cart',
'Inicia sesión':'Sign in',
'Abrir menú':'Open menu',
'Navegación principal':'Main navigation',
'Para ti':'For you',
'Categorías':'Categories',
'Buscar trámites':'Search services',
'Buscar':'Search',
'Configuraciones secundarias':'Secondary settings',
'Consultar':'Search',
'Revisa tu carrito':'Review your cart',
'← Volver al carrito':'← Back to cart',
'¡Ya casi terminamos!':'Almost done!',
'Ingresar con tu cuenta Google':'Sign in with your Google account',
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
'Organiza tus trámites antes de continuar.':'Organize your services before continuing.',
'Aún no has agregado trámites':'You have not added any services yet',
'Universidad Nacional de Cañete · Oficina de Tecnologías de la Información · Versión de desarrollo de la tienda de Posgrado':'National University of Cañete · Information Technology Office · Graduate Store development version',
'Quitar':'Remove',
'¡Trámite agregado al carrito!':'Service added to cart!',
'Trámite retirado.':'Service removed.',
'No se pudo verificar la sesión.':'The session could not be verified.',
'Agrega al menos un trámite para continuar.':'Add at least one service to continue.',
'No hay trámites pendientes en tu carrito.':'There are no pending services in your cart.',
'Tus datos quedaron guardados para próximas compras.':'Your information was saved for future purchases.',
'No se pudo completar la operación.':'The operation could not be completed.',
'Todos los trámites':'All services',
'No encontramos trámites':'No procedures found',
'Prueba otra búsqueda o vuelve a mostrar todas las categorías.':'Try another search or show all categories again.',
'Limpiar filtros':'Clear filters',
'Cerrar detalle':'Close details',
};
const portuguesePairs={'Tus metas avanzan.':'Suas metas avançam.','Tus trámites también.':'Seus serviços também.','Explorar trámites':'Explorar serviços','Pausar carrusel':'Pausar carrossel','Reanudar carrusel':'Retomar carrossel','Estándar':'Padrão','Cálido':'Acolhedor','Azul oscuro':'Azul-escuro','Invertido':'Invertido','Reanudar':'Retomar','Restablecer ajustes':'Restaurar configurações','Tienda virtual de pagos de la UNDC':'Loja virtual de serviços da UNDC','Asistente universitario UNDC con birrete y computadora':'Assistente universitário da UNDC com capelo e computador','Organiza tus trámites':'Organize seus serviços','Acceso a tu perfil':'Acesso ao seu perfil','Consulta en línea':'Consulte on-line','Contraseña':'Senha','¿Olvidaste tu contraseña?':'Esqueceu sua senha?','Iniciar sesión':'Entrar','¿Aún no tienes una cuenta?':'Ainda não tem uma conta?','Resumen de tu selección':'Resumo da sua seleção','Tu carrito está vacío':'Seu carrinho está vazio','Accesibilidad':'Acessibilidade','Cerrar accesibilidad':'Fechar acessibilidade','Tamaño del texto':'Tamanho do texto','Disminuir tamaño del texto':'Diminuir o tamanho do texto','Aumentar tamaño del texto':'Aumentar o tamanho do texto','Tema de color':'Tema de cores','Tema claro':'Tema claro','Tema sepia':'Tema sépia','Tema oscuro':'Tema escuro','Alto contraste blanco':'Alto contraste branco','Alto contraste amarillo':'Alto contraste amarelo','Leer en voz alta':'Ler em voz alta','Selección':'Seleção','Página':'Página','Detener':'Parar','Voz':'Voz','Velocidad de lectura':'Velocidade de leitura','Configuraciones':'Configurações','Modo oscuro':'Modo escuro','Modo claro':'Modo claro','Abrir carrito':'Abrir carrinho','Inicia sesión':'Entrar','Abrir menú':'Abrir menu','Navegación principal':'Navegação principal','Para ti':'Para você','Categorías':'Categorias','Buscar trámites':'Buscar serviços','Buscar':'Buscar','Consultar':'Consultar','Revisa tu carrito':'Revise seu carrinho','¡Ya casi terminamos!':'Está quase tudo pronto!','Ingresar con tu cuenta Google':'Entrar com sua conta do Google','Continuar con Google →':'Continuar com o Google →','Nombres *':'Nome *','Apellidos *':'Sobrenome *','Tipo de documento *':'Tipo de documento *','Carné de extranjería':'Registro de estrangeiro','Pasaporte':'Passaporte','Número de documento *':'Número do documento *','Teléfono':'Telefone','Correo de contacto':'E-mail para contato','Guardar y continuar →':'Salvar e continuar →','Quitar':'Remover','¡Trámite agregado al carrito!':'Serviço adicionado ao carrinho!','Trámite retirado.':'Serviço removido.','No se pudo verificar la sesión.':'Não foi possível verificar a sessão.','Agrega al menos un trámite para continuar.':'Adicione pelo menos um serviço para continuar.','No hay trámites pendientes en tu carrito.':'Não há serviços pendentes no carrinho.','No se pudo completar la operación.':'Não foi possível concluir a operação.','Todos los trámites':'Todos os serviços','No encontramos trámites':'Não encontramos serviços','Prueba otra búsqueda o vuelve a mostrar todas las categorías.':'Tente outra busca ou exiba todas as categorias novamente.','Limpiar filtros':'Limpar filtros','Cerrar detalle':'Fechar detalhes','Admisión':'Admissão','Matrícula y pensiones':'Matrícula e mensalidades','Trámites académicos':'Serviços acadêmicos','Certificados y constancias':'Certificados e comprovantes','Tesis y grados':'Teses e diplomas','Servicios administrativos':'Serviços administrativos','Buscar trámites...':'Buscar serviços...','Abrir buscador':'Abrir busca','Cerrar buscador':'Fechar busca','Inicio':'Início','Mis trámites':'Meus serviços','Mis pedidos':'Meus pedidos','Mi perfil':'Meu perfil','Cerrar sesión':'Sair','Mi carrito':'Meu carrinho','Ocultar':'Ocultar','Ver detalle ▾':'Ver detalhes ▾','Aún no agregaste trámites. Elige uno de la lista para ver el total aquí.':'Você ainda não adicionou serviços. Escolha um item da lista para ver o total aqui.','Revisar carrito':'Revisar carrinho','Ver carrito':'Ver carrinho','Carrito':'Carrinho','Catálogo de trámites':'Catálogo de serviços','Importes según el catálogo institucional de la Escuela de Posgrado.':'Valores conforme o catálogo institucional da Escola de Pós-Graduação.','Buscar por nombre o código':'Buscar por nome ou código','Trámites sugeridos':'Serviços sugeridos','Oficina responsable':'Setor responsável','Cargando oficinas…':'Carregando setores…','Reintentar':'Tentar novamente','Cargando catálogo…':'Carregando catálogo…','Tu carrito':'Seu carrinho','Ver todos los trámites':'Ver todos os serviços','Constancia de pago':'Comprovante de pagamento','Comprador':'Comprador','Documento':'Documento','Código de pedido':'Código do pedido','Fecha y hora de pago':'Data e hora do pagamento','Referencia de la operación':'Referência da operação','Importe total':'Valor total','Imprimir o guardar como PDF':'Imprimir ou salvar como PDF','Volver a Mis pedidos':'Voltar aos meus pedidos','Abrir asistente de ayuda':'Abrir assistente de ajuda','En línea':'On-line','Nueva conversación':'Nova conversa','Cerrar OTIA':'Fechar OTIA','Preguntas sugeridas':'Perguntas sugeridas','Preguntas frecuentes':'Perguntas frequentes','Escribe tu consulta…':'Digite sua dúvida…','Escribe tu consulta':'Digite sua dúvida','Dictar con la voz':'Ditado por voz','Enviar':'Enviar','OTIA puede equivocarse. Verifica los datos importantes.':'A OTIA pode cometer erros. Verifique as informações importantes.','¿En qué trámite te ayudo hoy?':'Como posso ajudar você hoje?','Certificado de estudios':'Certificado de estudos','¿Cuánto cuesta?':'Quanto custa?','Trámites disponibles':'Serviços disponíveis','Pagos y conceptos':'Pagamentos e itens','Por confirmar':'A confirmar','Agregar al carrito':'Adicionar ao carrinho','Agregado':'Adicionado','Total del pedido':'Total do pedido','Seguro y confiable':'Seguro e confiável','Rápido y fácil':'Rápido e fácil','Saltar al contenido':'Pular para o conteúdo','Abrir accesibilidad':'Abrir acessibilidade','Cambiar idioma':'Alterar idioma','Idioma':'Idioma','Español':'Espanhol','Português':'Português','English':'Inglês'};
Object.assign(englishSourcePairs,{'Admisión':'Admission','Matrícula y pensiones':'Enrollment and tuition','Trámites académicos':'Academic procedures','Certificados y constancias':'Certificates and records','Tesis y grados':'Thesis and degrees','Servicios administrativos':'Administrative services','Buscar trámites...':'Search services...','Abrir buscador':'Open search','Cerrar buscador':'Close search','Inicio':'Home','Mi perfil':'My profile','Mis pedidos':'My orders','Mis trámites':'My services','Mi carrito':'My cart','Ocultar':'Hide','Ver detalle ▾':'View details ▾','Revisar carrito':'Review cart','Ver carrito':'View cart','Carrito':'Cart','Catálogo de trámites':'Services catalogue','Constancia de pago':'Payment receipt','Comprador':'Buyer','Documento':'Document','Código de pedido':'Order code','Fecha y hora de pago':'Payment date and time','Importe total':'Total amount','Imprimir o guardar como PDF':'Print or save as PDF','Volver a Mis pedidos':'Back to My orders','Abrir asistente de ayuda':'Open help assistant','En línea':'Online','Nueva conversación':'New conversation','Cerrar OTIA':'Close OTIA','Preguntas sugeridas':'Suggested questions','Preguntas frecuentes':'Frequently asked questions','Escribe tu consulta…':'Type your question…','Escribe tu consulta':'Type your question','Dictar con la voz':'Dictate with voice','Enviar':'Send','Saltar al contenido':'Skip to content','Cambiar idioma':'Change language','Idioma':'Language','Tus metas avanzan.':'Your goals move forward.','Tus trámites también.':'Your services too.','Seguro y confiable':'Safe and reliable','Rápido y fácil':'Fast and easy','Catálogo de trámites':'Services catalogue','Buscar por nombre o código':'Search by name or code','Explorar trámites':'Explore services'});
const languagePairs=Object.fromEntries(Object.entries(englishSourcePairs).map(([es,en])=>[es,{en,pt:portuguesePairs[es]||es}]));
// T102: diccionario ES/EN/PT completo (public/js/undc-i18n.js) sobre el diccionario base de arriba.
const i18nExtra=globalThis.UNDC_I18N||{pairs:{},patterns:[]};
Object.entries(i18nExtra.pairs).forEach(([es,pair])=>{languagePairs[es]={...(languagePairs[es]||{}),...pair}});
const i18nPatterns=(i18nExtra.patterns||[]).map(([source,en,pt])=>({regex:new RegExp(source),en,pt}));
// Texto en inglés o portugués -> español original, para poder cambiar de idioma en cualquier orden.
const reverseTexts=new Map();
Object.entries(languagePairs).forEach(([es,pair])=>['en','pt'].forEach(code=>{const text=pair[code];if(text&&text!==es&&!languagePairs[text]&&!reverseTexts.has(text))reverseTexts.set(text,es)}));

function translatedValue(value,language=currentLanguage){
const match=String(value).match(/^(\s*)([\s\S]*?)(\s*)$/);if(!match)return value;
const [,before,rawCore,after]=match,core=rawCore.replace(/\s+/g,' '),source=languagePairs[core]?core:(reverseTexts.get(core)||core);
if(language==='es')return source===core?value:before+source+after;
let translated=languagePairs[source]?.[language];
if(translated===undefined)for(const rule of i18nPatterns){if(rule.regex.test(source)){translated=source.replace(rule.regex,rule[language]);break}}
return before+(translated??core)+after;
}
function translateAttribute(element,attribute){
if(!element.hasAttribute(attribute)||element.closest('[data-no-translate]'))return;
let state=originalAttributes.get(element);if(!state){state={};originalAttributes.set(element,state)}
const current=element.getAttribute(attribute);let entry=state[attribute];
if(!entry||entry.shown!==current){entry=state[attribute]={source:current,shown:current}}
const next=translatedValue(entry.source);entry.shown=next;if(next!==current)element.setAttribute(attribute,next);
}
const translatableAttributes=['placeholder','aria-label','title','alt'];
function translateNode(root){
const translateText=node=>{
if(node.parentElement?.closest('[data-no-translate],script,style'))return;
let entry=originalTextNodes.get(node);
if(!entry||entry.shown!==node.nodeValue){entry={source:node.nodeValue,shown:node.nodeValue};originalTextNodes.set(node,entry)}
const next=translatedValue(entry.source);entry.shown=next;if(next!==node.nodeValue)node.nodeValue=next;
};
if(root.nodeType===Node.TEXT_NODE){translateText(root);return}
if(root.nodeType!==Node.ELEMENT_NODE&&root.nodeType!==Node.DOCUMENT_NODE)return;
const walker=document.createTreeWalker(root,NodeFilter.SHOW_TEXT);let node;while((node=walker.nextNode()))translateText(node);
if(root.nodeType===Node.ELEMENT_NODE)translatableAttributes.forEach(attribute=>translateAttribute(root,attribute));
if(root.querySelectorAll)root.querySelectorAll('[placeholder],[aria-label],[title],[alt]').forEach(element=>translatableAttributes.forEach(attribute=>translateAttribute(element,attribute)));
}
function updateLanguageControls(){document.querySelectorAll('[data-language-picker]').forEach(picker=>{const flag=picker.querySelector('.language-button .language-flag'),label=picker.querySelector('.language-label'),code=picker.querySelector('.portada-language-code');if(!flag||!label)return;['peru-flag','usa-flag','brazil-flag'].forEach(name=>flag.classList.remove(name));flag.classList.add(({es:'peru-flag',en:'usa-flag',pt:'brazil-flag'})[currentLanguage]);label.textContent=({es:'Español',en:'English',pt:'Português'})[currentLanguage];if(code)code.textContent=currentLanguage.toUpperCase();picker.querySelectorAll('[data-language]').forEach(option=>{const selected=option.dataset.language===currentLanguage;option.setAttribute('aria-selected',String(selected));option.tabIndex=selected?0:-1})})}
function setLanguage(next){if(!['es','en','pt'].includes(next))return;currentLanguage=next;localStorage.setItem('undc_language',next);translateNode(document.body);document.title=translatedValue(originalDocumentTitle);const description=document.querySelector('meta[name="description"]');if(description)description.content=translatedValue(originalDescription);document.documentElement.lang=next==='pt'?'pt-BR':next;applyTheme(document.body.classList.contains('light-mode')?'light':'dark');updateLanguageControls();if(typeof renderTusneCatalog==='function')renderTusneCatalog()}
const themeButtons=document.querySelectorAll('[data-theme-toggle]');
function applyTheme(theme){const light=theme==='light';document.body.classList.toggle('light-mode',light);document.querySelectorAll('[data-theme-light-src][data-theme-dark-src]').forEach(image=>{const lightSrc=image.dataset.themeLightSrc,darkSrc=image.dataset.themeDarkSrc;image.onerror=()=>{image.onerror=null;image.src=lightSrc};image.src=light?lightSrc:darkSrc});themeButtons.forEach(button=>{button.setAttribute('aria-pressed',String(!light));const label=button.querySelector('.theme-label');if(label)label.textContent=translatedValue(light?'Modo claro':'Modo oscuro')});}
applyTheme(document.body.classList.contains('ux-page')||localStorage.getItem('undc_theme')==='light'?'light':'dark');
themeButtons.forEach(button=>button.addEventListener('click',()=>{const theme=document.body.classList.contains('light-mode')?'dark':'light';localStorage.setItem('undc_theme',theme);applyTheme(theme)}));
document.querySelectorAll('[data-language-picker]').forEach(picker=>{const button=picker.querySelector('.language-button'),menu=picker.querySelector('.language-menu'),options=[...picker.querySelectorAll('[data-language]')];if(!button||!menu)return;button.addEventListener('click',()=>{const opening=menu.hidden;document.querySelectorAll('.language-menu').forEach(other=>other.hidden=true);document.querySelectorAll('.language-button').forEach(other=>other.setAttribute('aria-expanded','false'));menu.hidden=!opening;button.setAttribute('aria-expanded',String(opening));if(opening)options.find(option=>option.dataset.language===currentLanguage)?.focus()});menu.addEventListener('keydown',event=>{const index=options.indexOf(event.target);if(event.key==='Escape'){menu.hidden=true;button.setAttribute('aria-expanded','false');button.focus()}else if(event.key==='ArrowDown'||event.key==='ArrowUp'){event.preventDefault();options[(index+(event.key==='ArrowDown'?1:-1)+options.length)%options.length].focus()}else if(event.key==='Home'||event.key==='End'){event.preventDefault();options[event.key==='Home'?0:options.length-1].focus()}else if(event.key==='Enter'||event.key===' '){event.preventDefault();event.target.click()}});options.forEach(option=>option.addEventListener('click',()=>{setLanguage(option.dataset.language);menu.hidden=true;button.setAttribute('aria-expanded','false');button.focus()}))});
document.addEventListener('click',event=>{if(!event.target.closest('[data-language-picker]'))document.querySelectorAll('[data-language-picker]').forEach(picker=>{const menu=picker.querySelector('.language-menu'),button=picker.querySelector('.language-button');if(menu)menu.hidden=true;if(button)button.setAttribute('aria-expanded','false')})});
if(currentLanguage!=='es'){translateNode(document.body);document.title=translatedValue(originalDocumentTitle);const description=document.querySelector('meta[name="description"]');if(description)description.content=translatedValue(originalDescription);document.documentElement.lang=currentLanguage==='pt'?'pt-BR':'en';applyTheme(document.body.classList.contains('light-mode')?'light':'dark')}
updateLanguageControls();
function syncLanguageOptions(){document.querySelectorAll('[data-lang-option]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.langOption===currentLanguage)));}
document.querySelectorAll('[data-lang-option]').forEach(button=>button.addEventListener('click',()=>setLanguage(button.dataset.langOption)));
document.querySelectorAll('.export-lang').forEach(button=>button.addEventListener('click',()=>setLanguage(({es:'en',en:'pt',pt:'es'})[currentLanguage])));
new MutationObserver(mutations=>mutations.forEach(mutation=>{if(mutation.type==='attributes')translateAttribute(mutation.target,mutation.attributeName);else if(mutation.type==='characterData')translateNode(mutation.target);else mutation.addedNodes.forEach(translateNode)})).observe(document.body,{childList:true,subtree:true,characterData:true,attributes:true,attributeFilter:translatableAttributes});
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
const localized=(es,en)=>currentLanguage==='en'?en:(currentLanguage==='pt'?translatedValue(es,'pt'):es);
const categoryById=id=>tusneCategories.find(category=>category.id===String(id||''))||null;
const categoryForItem=item=>categoryById(item.category)||{id:'',name:'',en:'',color:'#6f8f77'};
// Los nombres del catálogo institucional llegan en MAYÚSCULAS: se muestran en formato de oración.
function displayName(value){const text=String(value??'').trim();if(!text||text!==text.toLocaleUpperCase('es-PE'))return text;const lower=text.toLocaleLowerCase('es-PE');return lower.charAt(0).toLocaleUpperCase('es-PE')+lower.slice(1)}
function rebuildCatalogCategories(items){
 const names=new Map();
 items.forEach(item=>{if(item.category&&item.category_name&&!names.has(item.category))names.set(item.category,item.category_name)});
 const palette=['#287a55','#276b91','#8060a8','#9a7130','#8b4f59','#527c80'];
 tusneCategories=Array.from(names,([id,name],index)=>({id,name,en:name,color:palette[index%palette.length]}));
}
function conceptDescription(item,category=categoryById(item.category)){const description=currentLanguage==='en'?(item.descriptionEn||item.description):(item.description||item.descriptionEn);return description||''}
function cartGlyph(){return '<svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="9" cy="20" r="1.5"/><circle cx="19" cy="20" r="1.5"/><path d="M3 4h2l2.5 11h11l2-8H6"/></svg>'}
function catalogReferencePrice(item){
 const amount=item.reference_amount;
 if(typeof amount!=='string'||!/^\d+(?:\.\d{1,2})?$/.test(amount))return localized('Por confirmar','To be confirmed');
 const value=Number(amount);
 return Number.isFinite(value)?'S/ '+value.toLocaleString(currentLanguage==='en'?'en-US':(currentLanguage==='pt'?'pt-BR':'es-PE'),{minimumFractionDigits:2,maximumFractionDigits:2}):localized('Por confirmar','To be confirmed');
}
const categoryArt={admision:'admision',admission:'admision',matricula_pensiones:'matricula-y-pensiones',tuition:'matricula-y-pensiones',tramites:'tramites-academicos',tramites_academicos:'tramites-academicos',transfers:'tramites-academicos',certificates:'certificados-y-constancias',degrees:'tesis-y-grados',administrative:'servicios-administrativos',certificados_constancias:'certificados-y-constancias',tesis_grados:'tesis-y-grados',servicios_administrativos:'servicios-administrativos'};
const categoryIcons={admision:'M2 9l10-5 10 5-10 5zM6 11.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-4.5',matricula_pensiones:'M4 6h16v14H4zM4 10h16M8 3v5M16 3v5',tramites:'M7 3h8l4 4v14H7zM15 3v4h4M10 12h6M10 16h6',certificados_constancias:'M12 3a5 5 0 1 0 0 10 5 5 0 0 0 0-10zM8.5 12.5L7 21l5-3 5 3-1.5-8.5',tesis_grados:'M4 5.5C4 4.7 4.7 4 5.5 4H20v14H5.5A1.5 1.5 0 0 0 4 19.5zM4 19.5A1.5 1.5 0 0 0 5.5 21H20',servicios_administrativos:'M4 21V8l8-5 8 5v13zM9 21v-6h6v6'};
function categoryArtSrc(id){return '/assets/portada/'+(categoryArt[id]||'servicios-administrativos')+'.svg'}
function renderConceptCard(item,category=categoryForItem(item)){
 const name=localized(item.name,item.en);
 const added=(state.cart?.items||[]).some(line=>String(line.catalog_item_id)===String(item.id));
 const code=item.code&&String(item.code)!==String(item.id)?'<span class="store-card-code">'+esc(localized('Cód. ','Code '))+esc(item.code)+'</span>':'';
 return '<article class="tusne-concept catalog-product'+(added?' is-in-cart':'')+'"><button class="catalog-product-link" type="button" data-concept-detail="'+esc(item.id)+'" aria-haspopup="dialog" aria-label="'+esc(localized('Ver detalles de ','View details for ')+name)+'"><span class="catalog-product-image"><img src="'+esc(categoryArtSrc(category.id||item.category))+'" alt="" width="140" height="112" loading="lazy" decoding="async"></span><span class="catalog-product-copy"><span class="store-card-meta">'+(category.name?'<span class="store-card-category" data-no-translate>'+esc(category.name)+'</span>':'<span></span>')+code+'</span><span class="catalog-product-name">'+esc(name)+'</span></span></button><div class="store-card-bottom"><span class="catalog-product-price">'+esc(item.price)+'</span><button class="store-card-add" type="button" data-store-cart="'+esc(item.id)+'" aria-label="'+esc(localized(added?'Quitar ':'Agregar ',added?'Remove ':'Add ')+name)+'" aria-pressed="'+String(added)+'"><span aria-hidden="true">'+(added?'✓':'+')+'</span> '+esc(localized(added?'Quitar':'Agregar',added?'Remove':'Add'))+'</button></div></article>';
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
 const category=categoryForItem(item);
 const normalized=String(item.name||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase();
 const band=!category.id?'c':(category.id==='matricula_pensiones'?(normalized.includes('pension')?'p':'m'):(category.id==='certificados_constancias'||category.id==='tesis_grados'||category.id==='servicios_administrativos'?'c':'m'));
 const label=category.name;
 const added=(state.cart?.items||[]).some(line=>String(line.catalog_item_id)===String(item.id));
 const li=document.createElement('li');li.style.animationDelay=(index*.06)+'s';
 const article=document.createElement('article');article.className='pay prod';article.style.cssText='display:flex;flex-direction:column;width:100%;border-radius:24px;background:#fff;border:1px solid #dbe7d8;overflow:hidden';
 const panel=document.createElement('div');panel.className='pv '+band;
 if(label){const tag=document.createElement('span');tag.className='pv-label';tag.dataset.noTranslate='';tag.textContent=label;panel.append(tag);}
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
 const title=document.createElement('h3');title.className='disp';title.dataset.noTranslate='';title.textContent=item.name;
 const office=document.createElement('span');office.className='card-office';office.textContent=item.office?.name||localized('Oficina responsable no especificada','Responsible office not specified');
 copy.append(title,office);
 const facts=document.createElement('div');facts.className='card-facts';
 const price=document.createElement('span');price.className='card-price';price.textContent=item.price||localized('Por confirmar','To be confirmed');
 if(item.code){const code=document.createElement('span');code.className='card-code';code.textContent='Cód. '+item.code;facts.append(price,code);}else{facts.append(price);}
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
const groups=(tusneCategory==='all'?tusneCategories:[categoryById(tusneCategory)]).filter(Boolean).map(category=>({category,items:visible.filter(item=>item.category===category.id)})).filter(group=>group.items.length);
const uncategorized=tusneCategory==='all'?visible.filter(item=>!categoryById(item.category)):[];
// Solo se anima la entrada cuando cambia lo que se muestra (filtro, búsqueda, idioma); al agregar o quitar del carrito no.
const resultsKey=[tusneCategory,query,currentLanguage,catalogLoading,catalogFailed,visible.map(item=>item.id).join(',')].join('|');
$('tusneResults').classList.toggle('is-refresh',renderTusneCatalog.lastKey===resultsKey);renderTusneCatalog.lastKey=resultsKey;
if($('tusneResults').classList.contains('is-refresh')&&$('tusneResults').children.length){
 // Mismo contenido: solo se actualiza el estado del botón de cada tarjeta, sin volver a crear imágenes (evita el parpadeo).
 const fresh=document.createElement('div');fresh.innerHTML=groups.map(({category,items})=>items.map(item=>renderConceptCard(item,category)).join('')).join('');
 fresh.querySelectorAll('.catalog-product').forEach(card=>{const id=card.querySelector('[data-store-cart]')?.dataset.storeCart;const old=id&&$('tusneResults').querySelector('[data-store-cart="'+CSS.escape(id)+'"]')?.closest('.catalog-product');if(!old)return;old.classList.toggle('is-in-cart',card.classList.contains('is-in-cart'));const oldBtn=old.querySelector('.store-card-add'),newBtn=card.querySelector('.store-card-add');if(oldBtn&&newBtn&&oldBtn.outerHTML!==newBtn.outerHTML)oldBtn.replaceWith(newBtn);});
} else {
$('tusneResults').innerHTML=groups.map(({category,items})=>'<section class="category-result-group" style="--category-color:'+category.color+'"><div class="concept-grid">'+items.map(item=>renderConceptCard(item,category)).join('')+'</div></section>').join('')+(uncategorized.length?'<section class="category-result-group"><div class="concept-grid">'+uncategorized.map(item=>renderConceptCard(item)).join('')+'</div></section>':'');
}
$('tusneResults').hidden=!visible.length;$('tusneEmpty').hidden=!!visible.length||catalogLoading||catalogFailed;
document.querySelectorAll('#tusneResults .catalog-product').forEach((card,index)=>card.style.setProperty('--catalog-card-index',String(index)));
$('visibleConceptCount').textContent=localized('Mostrando '+visible.length+' de '+tusneConcepts.length+' trámites','Showing '+visible.length+' of '+tusneConcepts.length+' services');
 if(catalogLoading||catalogFailed)$('visibleConceptCount').textContent=localized(catalogFailed?'Catálogo no disponible':'Cargando catálogo…',catalogFailed?'Catalogue unavailable':'Loading catalogue…');
 if($('storeShowAll'))$('storeShowAll').textContent=localized('Ver los '+tusneConcepts.length+' trámites','View all '+tusneConcepts.length+' services');
const selected=tusneCategory==='all'?null:categoryById(tusneCategory);$('catalogResultsTitle').textContent=selected?localized(selected.name,selected.en):localized('Todos los trámites','All services');
}
function openConceptDetail(id){const item=tusneConcepts.find(concept=>concept.id===id);if(!item)return;const category=categoryForItem(item),name=localized(item.name,item.en),unit=item.unit?localized(item.unit,item.unitEn):'',note=item.note?localized(item.note,item.noteEn):localized('Esta tarifa referencial no constituye aprobación académica ni está habilitada para pago.','This reference fee does not constitute academic approval and is not enabled for payment.');const added=(state.cart?.items||[]).some(line=>String(line.catalog_item_id)===String(item.id));$('conceptDialogContent').innerHTML=(category.name?'<span class="dialog-category" data-no-translate>'+esc(category.name)+'</span>':'')+'<h2 id="conceptDialogTitle" data-no-translate>'+esc(item.name)+'</h2>'+(conceptDescription(item,category)?'<p class="dialog-description">'+esc(conceptDescription(item,category))+'</p>':'')+'<div class="dialog-facts"><div class="dialog-fact"><small>'+esc(localized('Código del trámite','Service code'))+'</small><strong>'+esc(item.code||item.id)+'</strong></div><div class="dialog-fact"><small>'+esc(localized('Importe referencial','Reference amount'))+'</small><strong>'+esc(item.price+(unit?' '+unit:''))+'</strong></div><div class="dialog-fact"><small>'+esc(localized('Oficina responsable','Responsible office'))+'</small><strong>'+esc(item.office?.name||localized('Por confirmar','To be confirmed'))+'</strong></div><div class="dialog-fact"><small>'+esc(localized('Disponibilidad','Availability'))+'</small><strong>'+esc(localized('No habilitado para pago','Not enabled for payment'))+'</strong></div></div><p class="dialog-note">'+esc(note)+'</p><button class="reference-add-button dialog-add-button" type="button" data-catalog-cart="'+esc(item.id)+'" aria-pressed="'+String(added)+'">'+cartGlyph()+'<span>'+esc(localized(added?'Agregado al carrito':'Agregar al carrito',added?'Added to cart':'Add to cart'))+'</span></button>';const dialog=$('conceptDialog');dialog.style.setProperty('--dialog-color',category.color);dialog.showModal()}
function screen(name){const page=['identity','review','payment'].includes(name)?'cart':name;if(page!==marketPage){window.location.assign(marketRoutes[page]||marketRoutes.catalog);return}state.screen=name;document.body.classList.toggle('market-cart-stage',name==='cart');document.body.classList.toggle('market-payment-view',name==='payment');document.body.classList.toggle('market-login-view',name==='login');document.body.classList.toggle('commerce-view',name!=='catalog');document.querySelectorAll('.screen').forEach(x=>x.classList.toggle('visible',x.dataset.screen===name));document.querySelector('.page-grid')?.classList.toggle('cart-view',name==='cart');document.querySelectorAll('.step').forEach((step,i)=>{const order=['catalog','cart','identity','review'];step.classList.toggle('active',order[i]===name);step.classList.toggle('done',order.indexOf(name)>i)});window.scrollTo({top:0,behavior:'smooth'});}
function updateCategoryNavigation(){
 const slots=document.querySelectorAll('#homeCatalogCategories,#storeCategoryChips,#storeCategoryTiles,#storeHeaderCategories,.nav-links');
 slots.forEach(slot=>{const all=document.createElement('a');all.href='/tienda/catalogo';all.dataset.categoryNav='all';all.textContent=localized('Todos','All');slot.replaceChildren(all);tusneCategories.forEach(category=>{const link=document.createElement('a');link.href='/tienda/catalogo?category='+encodeURIComponent(category.id);link.dataset.categoryNav=category.id;const total=tusneConcepts.filter(item=>item.category===category.id).length;const path=categoryIcons[category.id];if(path){const icon=document.createElementNS?document.createElementNS('http://www.w3.org/2000/svg','svg'):null;if(icon&&icon.setAttribute){icon.setAttribute('viewBox','0 0 24 24');icon.setAttribute('aria-hidden','true');icon.innerHTML='<path d="'+path+'"/>';link.append(icon);}}const label=document.createElement('span');label.textContent=category.name;label.dataset.noTranslate='';link.append(label);if(total){const count=document.createElement('span');count.className='chip-count';count.textContent=String(total);link.append(count);}slot.append(link);});});
 document.querySelectorAll('[data-category-nav]').forEach(link=>{const active=link.dataset.categoryNav===tusneCategory;link.classList.toggle('active',active);if(active)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');});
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
 category=String(category||'');
 if(marketPage!=='catalog'){window.location.assign('/tienda/catalogo?category='+encodeURIComponent(category));return;}
 if(category!=='all'&&!tusneCategories.some(item=>item.id===category))return;
 tusneCategory=category;if($('search'))$('search').value='';closeSearchSuggestions();
 setMainView(category==='all'?'procedures':'catalogs');renderTusneCatalog();
 if(reveal){
  if(category==='all'){if($('tusneCatalog'))$('tusneCatalog').style.minHeight='';window.scrollTo({top:0,behavior:'smooth'})}
  else if(window.requestAnimationFrame)window.requestAnimationFrame(scrollCatalogBelowHeader);
  else scrollCatalogBelowHeader();
 }
}
function setMainView(name){document.querySelectorAll('[data-main-view]').forEach(view=>{view.hidden=view.dataset.mainView!==name});document.querySelectorAll('[data-main-view-link]').forEach(link=>{const active=link.dataset.mainViewLink===name;link.classList.toggle('active',active);if(active)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current')})}
function badge(){const n=(state.cart?.items_count||0);$('cartBadge').textContent=n;const cartLink=document.querySelector('.export-cart');if(cartLink)cartLink.setAttribute('aria-label',n===1?localized('Mi carrito, 1 trámite','My cart, 1 service'):localized('Mi carrito, '+n+' trámites','My cart, '+n+' services'));if($('drawerCartBadge'))$('drawerCartBadge').textContent=n;const mobileBadge=$('mobileCartBadge');if(mobileBadge)mobileBadge.textContent=n;if($('emptyBadge'))$('emptyBadge').textContent=n?localized(n===1?'1 trámite seleccionado':'{n} trámites seleccionados',n===1?'1 service selected':'{n} services selected').replace('{n}',n):localized('Aún no has agregado trámites','You have not added any services yet');}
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

// Importe animado: al cambiar el total (por ejemplo al quitar un trámite) la cifra sube o baja contando, en vez de saltar.
const amountTweens=new WeakMap();
function setAmount(element,text){
 if(!element)return;
 const running=amountTweens.get(element);if(running)cancelAnimationFrame(running.frame);
 const parse=value=>{const match=/^S\/\s*([\d.,]+)$/.exec(String(value).trim());return match?Number(match[1].replace(/,/g,'')):null};
 const from=parse(element.textContent),to=parse(text);
 if(from===null||to===null||from===to||typeof requestAnimationFrame!=='function'||window.matchMedia?.('(prefers-reduced-motion: reduce)').matches){element.textContent=text;amountTweens.delete(element);return}
 const format=value=>'S/ '+value.toLocaleString(currentLanguage==='en'?'en-US':(currentLanguage==='pt'?'pt-BR':'es-PE'),{minimumFractionDigits:2,maximumFractionDigits:2});
 const start=performance.now(),tween={frame:0};amountTweens.set(element,tween);
 const step=now=>{
  const progress=Math.min(1,(now-start)/700);
  element.textContent=progress===1?text:format(from+(to-from)*(1-Math.pow(1-progress,3)));
  if(progress<1)tween.frame=requestAnimationFrame(step);else amountTweens.delete(element);
 };
 tween.frame=requestAnimationFrame(step);
}

function renderStoreCart(){
 const list=$('storeCartLines');if(!list)return;
 const items=state.cart?.items||[];list.replaceChildren();
 $('storeCartCount').textContent=String(items.length);
 if($('storeCartTabCount'))$('storeCartTabCount').textContent=String(items.length);
 if($('storeCartTab'))$('storeCartTab').setAttribute('aria-label',items.length===1?'Mostrar carrito, 1 concepto':'Mostrar carrito, '+items.length+' conceptos');
 $('storeCartEmpty').hidden=items.length>0;
 setAmount($('storeCartTotal'),items.length?referenceEstimate(items):formatCents(0));
 $('storeCartContinue').disabled=!items.length;
 $('storeCartSummaryText').textContent=items.length===1?localized('1 concepto','1 item'):localized(items.length+' conceptos',items.length+' items');
 for(const line of items){
  const row=document.createElement('div');row.className='store-cart-line';
  const copy=document.createElement('div'),title=document.createElement('strong'),amount=document.createElement('span');
  title.textContent=line.name||tusneConcepts.find(item=>String(item.id)===String(line.catalog_item_id))?.name||line.slug||'Trámite';
  const cents=referenceCents(line);amount.textContent=cents===null?localized('Por confirmar','To be confirmed'):formatCents(cents);
  copy.append(title,amount);
  const remove=document.createElement('button');remove.type='button';remove.className='store-cart-remove';remove.textContent=localized('Quitar','Remove');remove.setAttribute('aria-label',localized('Quitar ','Remove ')+title.textContent);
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
 setAmount($('cartSummaryEstimate'),estimate);
 $('cartSummaryCount').textContent=String(count);
 const cartSummaryLabel=$('cartPurchaseSummary')?.querySelector('span');
 if(cartSummaryLabel)cartSummaryLabel.textContent=localized(count===1?'1 trámite seleccionado':'{n} trámites seleccionados',count===1?'1 service selected':'{n} services selected').replace('{n}',count);
 $('cartTotalCount').textContent=localized(count===1?'1 trámite':count+' trámites',count===1?'1 service':count+' services');
 $('sideCartSummary').textContent=cartIsEmpty?localized('Organiza tus trámites antes de continuar.','Organize your services before continuing.'):'';$('sideCartSummary').hidden=!cartIsEmpty;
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
 for(const [index,line] of items.entries())appendRow({name:displayName(line.name)||tusneConcepts.find(item=>item.id===String(line.catalog_item_id))?.name||line.slug||localized('Trámite ','Service ')+line.catalog_item_id,detail:localized('Posgrado · Cantidad ','Graduate School · Quantity ')+line.quantity,price:referenceCents(line)===null?localized('Por confirmar','To be confirmed'):formatCents(referenceCents(line)),icon:String(index+1).padStart(2,'0'),remove:()=>removeItem(line.id)});
 updateCartAction();
}
function catalogMessage(message,error=false){
 const status=$('catalogStatus');if(status){status.textContent=message;status.hidden=!message;status.setAttribute('role',error?'alert':'status')}
 if($('catalogRetry'))$('catalogRetry').hidden=!error;
}
async function loadCatalog(){
 const request=++catalogRequest;
 catalogLoading=true;catalogFailed=false;
 tusneConcepts=[];tusneCategories=[];renderTusneCatalog();closeSearchSuggestions();
 const office=state.office;
 if(!office){catalogMessage(localized('Selecciona una oficina para ver sus trámites.','Select an office to view its services.'));return}
 catalogMessage(localized('Cargando catálogo…','Loading catalog…'));
 try{
  const data=await api('/api/v1/tienda/catalogo?office_id='+encodeURIComponent(office));
  if(request!==catalogRequest)return;
  if(!Array.isArray(data))throw new Error('Respuesta de catálogo no válida.');
  tusneConcepts=data.filter(item=>Number.isSafeInteger(item.id)&&item.id>0).map(item=>({
   ...item,id:String(item.id),name:displayName(item.name),en:displayName(item.name),category:String(item.category||'').trim(),category_name:String(item.category_name||'').trim(),
   descriptionEn:item.description,price:catalogReferencePrice(item),
   note:item.requirements||localized('Importe oficial. Pago aún no disponible.','Official amount. Payment unavailable.'),
   noteEn:item.requirements||'Official amount. Payment unavailable.'
  }));
  rebuildCatalogCategories(tusneConcepts);
  catalogLoading=false;catalogFailed=false;
  renderTusneCatalog();renderCart();
  renderSearchSuggestions();
  catalogMessage(tusneConcepts.length?'':localized('Esta oficina no tiene trámites publicados disponibles.','This office has no available published services.'));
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
function setCatalogCartDrawer(open,focus=true){
 const drawer=$('storeCartDrawer'),tab=$('storeCartTab');if(!drawer||!tab)return;
 try{localStorage.setItem('carritoVisible',open?'1':'0')}catch(_){}
 if(open){drawer.hidden=false;drawer.inert=false;drawer.setAttribute('aria-hidden','false');drawer.classList.remove('is-closing');tab.hidden=true;tab.setAttribute('aria-expanded','true');if(focus)$('storeCartHide')?.focus({preventScroll:true});return;}
 drawer.setAttribute('aria-hidden','true');drawer.inert=true;drawer.classList.add('is-closing');tab.hidden=false;tab.setAttribute('aria-expanded','false');
 setTimeout(()=>{if(drawer.classList.contains('is-closing'))drawer.hidden=true},320);
 if(focus)tab.focus({preventScroll:true});
}
function initializeCatalogCartDrawer(){
 const drawer=$('storeCartDrawer'),tab=$('storeCartTab');if(!drawer||!tab)return;
 let saved=null;try{saved=localStorage.getItem('carritoVisible')}catch(_){}
 const open=saved===null?window.innerWidth>=700:saved==='1';
 drawer.hidden=!open;drawer.inert=!open;drawer.setAttribute('aria-hidden',String(!open));tab.hidden=open;
 $('storeCartHide')?.addEventListener('click',()=>setCatalogCartDrawer(false));
 tab.addEventListener('click',()=>setCatalogCartDrawer(true));
}
function flyCatalogItem(id){
 const flyer=$('storeCartFlyer'),button=[...document.querySelectorAll('[data-store-cart]')].find(item=>String(item.dataset.storeCart)===String(id)),image=button?.closest('article')?.querySelector('.catalog-product-image img');
 const target=!$('storeCartDrawer')?.hidden?$('storeCartDrawer'):$('storeCartTab');
 if(!flyer||!image||!target||window.matchMedia?.('(prefers-reduced-motion: reduce)').matches||typeof flyer.animate!=='function')return;
 const from=image.getBoundingClientRect(),to=target.getBoundingClientRect(),img=flyer.querySelector('img');
 img.src=image.currentSrc||image.src;flyer.hidden=false;flyer.style.visibility='visible';
 const x0=from.left+from.width/2-42,y0=from.top+from.height/2-42,x1=to.left+to.width/2-42,y1=to.top+Math.min(to.height,120)/2-42;
 const run=flyer.animate([{transform:'translate('+x0+'px,'+y0+'px) scale(1)',opacity:1},{transform:'translate('+((x0+x1)/2)+'px,'+(Math.min(y0,y1)-72)+'px) scale(1.08)',opacity:1,offset:.45},{transform:'translate('+x1+'px,'+y1+'px) scale(.22)',opacity:.4}],{duration:720,easing:'cubic-bezier(.45,.05,.35,1)'});
 run.onfinish=()=>{flyer.style.visibility='hidden';target.animate?.([{scale:'1'},{scale:'1.06'},{scale:'1'}],{duration:360,easing:'ease-out'})};
}
async function addItem(id){
 if(pendingItems.has(id))return;
 pendingItems.add(id);
 try{
  if(!tusneConcepts.some(item=>item.id===String(id)))return;
  if(!state.owned)await ensureCart();
  state.cart=await api('/api/v1/tienda/carritos/actual/items','POST',{catalog_item_id:Number(id),quantity:1},!state.owned);
  flyCatalogItem(id);renderCart();renderTusneCatalog();toast('¡Trámite agregado al carrito!');
 }catch(e){toast(e.message,true)}finally{pendingItems.delete(id)}
}
async function removeItem(id){try{state.cart=await api('/api/v1/tienda/carritos/actual/items/'+id,'DELETE',null,!state.owned);renderCart();renderTusneCatalog();toast('Trámite retirado.')}catch(e){toast(e.message,true)}}
function cartHasConcepts(){return (state.cart?.items?.length||0)>0}
function updateCartAction(){
 const hasItems=cartHasConcepts();
 const label=state.authenticated?localized('Revisar mi precompra','Review my selection'):localized('Iniciar sesión para continuar','Sign in to continue');
 for(const id of ['cartContinue','sideContinue']){const button=$(id);if(!button)continue;button.disabled=!hasItems;button.textContent=label+' →'}
}
async function authState(){const res=await fetch('/api/v1/acceso/estado',{headers:{Accept:'application/json'},credentials:'same-origin'});if(res.status===401){state.authenticated=false;updateCartAction();return false}if(!res.ok)throw new Error('No se pudo verificar la sesión.');state.authenticated=true;const account=await res.json();state.profileComplete=account.data?.profile_complete!==false;if(!state.profileComplete&&!['profile','register'].includes(marketPage))window.location.assign('/tienda/perfil');updateCartAction();return true}
async function purchase(){if(!cartHasConcepts()){toast('Agrega al menos un trámite para continuar.',true);return}screen('cart');await continuePurchase()}
async function continuePurchase(){
try{
 if(!cartHasConcepts()){toast(localized('Agrega al menos un trámite para continuar.','Add at least one service to continue.'),true);return}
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
 for(const item of institutional){const row=document.createElement('div');row.className='payment-preview-line';const name=document.createElement('strong');name.textContent=item.name||tusneConcepts.find(concept=>concept.id===String(item.catalog_item_id))?.name||item.slug||'Trámite';const meta=document.createElement('small');meta.textContent=localized('Posgrado · Cantidad ','Graduate School · Quantity ')+item.quantity;name.append(meta);const price=document.createElement('span');price.className=referenceCents(item)===null?'is-pending':'';price.textContent=referenceCents(item)===null?localized('Por confirmar','To be confirmed'):formatCents(referenceCents(item));row.append(name,price);box.append(row)}
 $('paymentPreviewCount').textContent=String(institutional.length);
 if($('paymentPreviewCountLabel'))$('paymentPreviewCountLabel').textContent=localized(institutional.length===1?'concepto seleccionado':'conceptos seleccionados',institutional.length===1?'concept selected':'concepts selected');
 $('paymentSelectionCount').textContent=localized(institutional.length===1?'1 trámite':institutional.length+' trámites',institutional.length===1?'1 service':institutional.length+' services');
 $('paymentTotalLabel').textContent=localized('Total del pedido','Order total');
 $('paymentPreviewTotal').textContent=referenceEstimate(institutional);
 screen('payment');$('paymentPreviewTitle').focus({preventScroll:true});
 document.dispatchEvent(new CustomEvent('undc:payment-review',{detail:{cartId:state.cart?.id}}));
}

async function refreshReview(){
const data=await api('/api/v1/tienda/precompra/resumen');state.owned=!!data.cart;state.cart=data.cart;state.profile=data.profile;renderCart();
if(!data.profile_complete){screen('identity');$('loginBox').hidden=true;$('profileBox').hidden=false;
if(data.profile)for(const [key,value] of Object.entries(data.profile)){const el=$('profileForm').elements.namedItem(key);if(el&&typeof value==='string')el.value=value}return;}
if(data.next_step!=='review'){screen('catalog');toast('No hay trámites pendientes en tu carrito.');return}
await showPaymentPreview(data.profile);}

async function restore(){
if(['profile','register','orders'].includes(marketPage))return;
try{if(await authState()){if(state.profileComplete===false)return;const owned=await api('/api/v1/tienda/precompra/resumen');if(owned.cart){state.owned=true;state.cart=owned.cart;state.token=null;sessionStorage.removeItem('undc_cart_token');renderCart()}}
if(!state.owned)await ensureCart();
if(state.authenticated&&sessionStorage.getItem('undc_resume_purchase')==='1'){if(marketPage!=='cart'){screen('cart');return}sessionStorage.removeItem('undc_resume_purchase');await continuePurchase();}
}catch(e){toast(e.message,true)}}

const searchInput=$('search'),searchSuggestions=$('searchSuggestions');
// Una sola lógica de sugerencias para el buscador de la cabecera y el grande de la portada.
const suggestBoxes=[];
function createSuggestBox(input,list,onInput){
 if(!input||!list)return null;
 const box={input,list,items:[],active:-1};
 // Float suggestions outside the hero's clipped decorative box.
 if(isMarketHome){document.body.append(list);list.classList.add('home-search-overlay');}
 box.position=()=>{
  if(!isMarketHome||list.hidden)return;
  const rect=input.closest('form').getBoundingClientRect();
  const below=window.innerHeight-rect.bottom-16,above=rect.top-16;
  const up=below<150&&above>below,height=Math.min(280,Math.max(80,up?above:below));
  Object.assign(list.style,{position:'fixed',left:rect.left+'px',width:rect.width+'px',maxHeight:height+'px',top:up?'auto':(rect.bottom+8)+'px',bottom:up?(window.innerHeight-rect.top+8)+'px':'auto'});
 };
 box.close=()=>{list.hidden=true;input.setAttribute('aria-expanded','false');input.removeAttribute('aria-activedescendant');box.active=-1};
 box.render=()=>{
  box.items=catalogSuggestions(input.value);box.active=-1;
  input.removeAttribute('aria-activedescendant');
  if(!input.value.trim()){box.close();return}
  if(catalogLoading||catalogFailed){list.textContent=localized(catalogFailed?'No se pudo cargar el catálogo. Reintenta.':'Cargando trámites…',catalogFailed?'Could not load the catalogue. Retry.':'Loading services…');list.hidden=false;input.setAttribute('aria-expanded','true');box.position();return;}
  list.innerHTML=box.items.length?box.items.map((item,index)=>'<div class="search-suggestion" id="'+list.id+'Option'+index+'" role="option" aria-selected="false" data-search-suggestion="'+index+'"><strong>'+esc(localized(item.name,item.en))+'</strong><small>'+esc(categoryForItem(item).name)+' · '+esc(item.price)+'</small></div>').join(''):'<div class="search-no-results">'+esc(localized('No encontramos productos. Prueba otro nombre.','No products found. Try another name.'))+'</div>';
  list.hidden=false;input.setAttribute('aria-expanded','true');box.position();
 };
 box.choose=index=>{
  const item=box.items[index];if(!item)return;
  input.value=localized(item.name,item.en);closeSearchSuggestions();
  if(input===searchInput)searchCatalog(true);else window.location.assign('/tienda/catalogo?q='+encodeURIComponent(input.value.trim()));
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
function scheduleSearchPosition(){if(searchPositionFrame)return;searchPositionFrame=requestAnimationFrame(()=>{searchPositionFrame=0;suggestBoxes.forEach(box=>box.position());});}
if(isMarketHome){window.addEventListener('scroll',scheduleSearchPosition,{passive:true});window.addEventListener('resize',scheduleSearchPosition,{passive:true});}
function closeSearchSuggestions(){suggestBoxes.forEach(box=>box.close())}
function renderSearchSuggestions(){suggestBoxes.forEach(box=>{if(document.activeElement===box.input&&box.input.value.trim())box.render()})}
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
createSuggestBox(searchInput,searchSuggestions,()=>{if(!isMarketHome)searchCatalog();});
createSuggestBox($('heroSearchInput'),$('heroSearchSuggestions'));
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
initializeCatalogCartDrawer();
(()=>{const toggle=$('storeCartToggle'),detail=$('storeCartDetail');if(!toggle||!detail)return;
 const set=open=>{detail.hidden=!open;toggle.setAttribute('aria-expanded',String(open));toggle.textContent=localized(open?'Ocultar ▴':'Ver detalle ▾',open?'Hide ▴':'View details ▾');try{sessionStorage.setItem('undc_store_cart_open',open?'1':'0')}catch(_){}};
 let saved='0';try{saved=sessionStorage.getItem('undc_store_cart_open')||'0'}catch(_){}
 set(saved==='1');toggle.addEventListener('click',()=>set(detail.hidden));})();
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
// Por defecto la página abre en modo normal (claro); solo se guarda el tema cuando el usuario lo elige.
// La clave es nueva (_v2) para ignorar el «dark» que la versión anterior guardaba sola al abrir la portada.
const THEME_KEY='undc_accessibility_theme_v2';
function setAccessibilityTheme(value,save=true){
 accessibilityTheme=['light','sepia','dark','contrast','yellow'].includes(value)?value:'light';
 delete document.body.dataset.accessibilityColor;
 // Pantallas nuevas (estilo de la portada): el tema se aplica solo con data-ux-theme y las variables --ux-* de undc-base.css.
 // El login antiguo del robot sigue usando el sistema viejo (light-mode + data-accessibility-color).
 const legacyTheme=document.body.classList.contains('market-login-view')&&!document.body.classList.contains('ux-access-page');
 const newTheme=!legacyTheme&&(document.body.classList.contains('ux-page')||document.body.classList.contains('market-reference-home'));
 document.body.dataset.uxTheme=accessibilityTheme;
 const base=newTheme||['light','sepia'].includes(accessibilityTheme)?'light':'dark';
 applyTheme(base);savePreference('undc_theme',base);
 if(!newTheme&&!['light','dark'].includes(accessibilityTheme))document.body.dataset.accessibilityColor=accessibilityTheme;
 document.querySelectorAll('[data-accessibility-theme]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.accessibilityTheme===accessibilityTheme)));
 if(save)savePreference(THEME_KEY,accessibilityTheme);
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
setAccessibilityTheme(preference(THEME_KEY,'light'),false);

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
 const badge=$('accessibilityReadingState');badge.textContent=translatedValue(labels[value][0]);badge.dataset.reading=value;
 $('accessibilityPause').disabled=value==='inactive';
 $('accessibilityPause').setAttribute('aria-pressed',String(value==='paused'));
 $('accessibilityPauseLabel').textContent=localized(value==='paused'?'Reanudar':'Pausar',value==='paused'?'Resume':'Pause');
}
function speechStatus(es){$('accessibilityStatus').textContent=translatedValue(es)}
function stopReading(announce=true){speechGeneration++;speechEngine?.cancel();speechUtterance=null;setReadingState('inactive');if(announce)speechStatus('Lectura detenida.','Reading stopped.')}
function populateVoices(){
 const saved=voiceSelect.value||preference('undc_accessibility_voice','');
 speechVoices=speechEngine?.getVoices()||[];
 voiceSelect.replaceChildren();
 const automatic=document.createElement('option');automatic.value='';automatic.textContent=translatedValue('Automática (idioma de la página)');voiceSelect.append(automatic);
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
 const language=currentLanguage==='en'?'en':(currentLanguage==='pt'?'pt-BR':'es');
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
document.addEventListener('click',event=>{
 const link=event.target.closest('[data-category-nav]');
 if(!link)return;
 event.preventDefault();
 closeHeaderMenu();
 selectCatalogCategory(link.dataset.categoryNav);
});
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

