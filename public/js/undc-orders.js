(() => {
'use strict';
const SUPPORT_EMAIL = 'sistemas@undc.edu.pe';
const $=id=>document.getElementById(id);
const money=value=>'S/ '+Number(value).toLocaleString('es-PE',{minimumFractionDigits:2,maximumFractionDigits:2});
const date=value=>value?new Date(String(value).replace(' ','T')+(/Z$|[+-]\d\d:\d\d$/.test(value)?'':'Z')).toLocaleString('es-PE'):'—';
const limaDate=value=>value?new Intl.DateTimeFormat('es-PE',{timeZone:'America/Lima',day:'2-digit',month:'2-digit',year:'numeric',hour:'numeric',minute:'2-digit'}).format(new Date(String(value).replace(' ','T')+(/Z$|[+-]\d\d:\d\d$/.test(value)?'':'Z'))):'—';
const labels={pending:'Pendiente de pago',payment_in_review:'En revisión de pago',expired:'Vencido',paid:'Pagado',cancelled:'Anulado',confirmed:'Confirmado'};
const node=(tag,text,cls)=>{const el=document.createElement(tag);if(text!==undefined)el.textContent=text;if(cls)el.className=cls;return el;};
async function api(path,method='GET',body,token=null){
 const headers={Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content};if(token)headers.Authorization='Bearer '+token;
 const res=await fetch('/api/v1/tienda/'+path,{method,credentials:'same-origin',headers,...(body?{body:JSON.stringify(body)}:{})});
 const json=await res.json();
 if(!res.ok)throw new Error(Object.values(json.errors||{}).flat().join(' ')||json.message||'No se pudo consultar el pedido.');
 return json.data;
}
let cartId=null,quoteGeneration=0,creating=false,page=1;
function paidDetail(order,code,justPaid,box){
 const page=node('div',undefined,'paid-order-page');
 const hero=node('section',undefined,'paid-order-hero');
 const steps=node('ol',undefined,'payment-progress paid-order-steps');steps.setAttribute('aria-label','Etapas de la compra');
 for(const label of ['Elige tu trámite','Identifícate','Genera tu pedido','Paga en línea']){const item=node('li',undefined,'is-complete'),check=node('span','✓');check.setAttribute('aria-hidden','true');item.append(check,node('span',label,'payment-progress-label'));steps.append(item);}
 hero.append(steps);
 const content=node('div',undefined,'paid-order-hero-content'),copy=node('div',undefined,'paid-order-copy'),badge=node('span',undefined,'paid-order-badge');badge.append(node('span','✓','paid-order-badge-check'),document.createTextNode?document.createTextNode('Pago confirmado'):node('span','Pago confirmado'));copy.append(badge);
 copy.append(node('h1','¡Pago aprobado!'));
 const description=node('p','Recibimos tu pago y tu pedido ya está registrado. Descarga tu constancia y sigue el avance de tu trámite desde Mis trámites.');copy.append(description);
 const actions=node('div',undefined,'paid-order-actions'),receipt=node('a','Descargar constancia','paid-order-primary');receipt.href='/tienda/mis-pedidos/'+encodeURIComponent(code)+'/constancia';const explore=node('a','Seguir explorando trámites','paid-order-secondary');explore.href='/tienda/catalogo';actions.append(receipt,explore);copy.append(actions);content.append(copy);
 const summary=node('section',undefined,'paid-order-summary'),summaryTop=node('div',undefined,'paid-summary-top'),amount=node('div',undefined,'paid-amount');amount.append(node('span','Monto pagado'),node('strong',money(order.total_amount)));summaryTop.append(amount,node('span','✓ Pagado','paid-pill'));summary.append(summaryTop,node('div',undefined,'paid-divider'));
 const codeBlock=node('div',undefined,'paid-code-block');codeBlock.append(node('span','Código de pedido','paid-field-label'));const codeRow=node('div',undefined,'paid-code-row'),codeText=node('code',order.code);const copyButton=node('button','Copiar','paid-copy-button');copyButton.type='button';copyButton.setAttribute('aria-label','Copiar código de pedido');copyButton.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(order.code);copyButton.textContent='Copiado';}catch(_){copyButton.textContent='No se pudo copiar';}});codeRow.append(codeText,copyButton);codeBlock.append(codeRow);summary.append(codeBlock);
 const facts=node('dl',undefined,'paid-order-facts'),paidAt=order.pagado_en||order.paid_en||order.paid_at||order.payment_confirmed_at||order.confirmed_at;for(const [label,value] of [['Fecha',limaDate(paidAt)],['Titular',order.buyer_name||'—']]){const fact=node('div'),term=node('dt',label),definition=node('dd',value);fact.append(term,definition);facts.append(fact);}summary.append(facts);content.append(summary);hero.append(content);page.append(hero);
 const below=node('div',undefined,'paid-order-below'),conceptsCard=node('section',undefined,'paid-concepts-card'),buyer=node('div',undefined,'paid-buyer');buyer.append(node('span',String(order.buyer_name||'').trim().split(/\s+/).slice(0,2).map(word=>Array.from(word)[0]||'').join('').toUpperCase(),'paid-buyer-avatar'));const buyerInfo=node('div',undefined,'paid-buyer-info');buyerInfo.append(node('strong',order.buyer_name||'—'),node('span',order.buyer_email||''));buyer.append(buyerInfo);conceptsCard.append(buyer);const conceptBody=node('div',undefined,'paid-concepts-body');conceptBody.append(node('h2','Conceptos del pedido'));const list=node('div',undefined,'paid-concepts');for(const item of order.items||[]){const row=node('div',undefined,'paid-concept-row');row.append(node('span','▤','paid-concept-icon'));const info=node('div',undefined,'paid-concept-info');info.append(node('strong',item.concept_name),node('span','Posgrado · Cantidad '+item.quantity));row.append(info,node('strong',money(item.total_amount),'paid-concept-price'));list.append(row);}conceptBody.append(list);const total=node('div',undefined,'paid-total');total.append(node('strong','Total pagado'),node('strong',money(order.total_amount)));conceptBody.append(total);conceptsCard.append(conceptBody);below.append(conceptsCard);
 const aside=node('aside',undefined,'paid-order-aside'),next=node('section',undefined,'paid-next-card');next.append(node('h2','Qué sigue'));const nextSteps=node('ol',undefined,'paid-next-steps');for(const [n,title,text] of [['1','Descarga tu constancia','Es tu comprobante del pago. Guárdala o imprímela.'],['2','Sigue tu trámite','En Mis trámites verás el estado de cada concepto.'],['3','Guarda tu código de pedido','Te lo pedirán si consultas por tu trámite.']]){const li=node('li'),number=node('span',n,'paid-next-number'),copy=node('div');copy.append(node('strong',title),node('span',text));li.append(number,copy);nextSteps.append(li);}next.append(nextSteps);const myOrders=node('a','Ir a Mis trámites','paid-my-orders');myOrders.href='/tienda/mis-pedidos';next.append(myOrders);aside.append(next);
 if(SUPPORT_EMAIL){const help=node('p',undefined,'paid-help');help.append(document.createTextNode('¿Tienes dudas sobre tu pedido? Escríbenos a '));const email=node('a',SUPPORT_EMAIL);email.href='mailto:'+SUPPORT_EMAIL;help.append(email,document.createTextNode(' e indica tu código de pedido.'));aside.append(help);}below.append(aside);page.append(below);box.append(page);
}
const PENDING_ICONS={doc:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg>',cal:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M8 3v4M16 3v4M3.5 10h17"/></svg>',card:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19M6.5 15h4"/></svg>',clock:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg>',copy:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="8.5" y="8.5" width="12" height="12" rx="2"/><path d="M15.5 8.5V5.5a2 2 0 0 0-2-2h-8a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h3"/></svg>'};
const pendingIcon=(name,cls)=>{const el=node('span',undefined,cls);el.setAttribute('aria-hidden','true');el.innerHTML=PENDING_ICONS[name];return el;};
function purchaseSteps(current){const list=node('ol',undefined,'payment-progress pending-progress');list.setAttribute('aria-label','Etapas de la compra');['Elige tu trámite','Identifícate','Genera tu pedido','Paga en línea'].forEach((text,index)=>{const step=index+1,done=step<current,item=node('li',undefined,done?'is-complete':step===current?'is-current':'is-upcoming');if(step===current)item.setAttribute('aria-current','step');const mark=node('span',done?'✓':String(step));mark.setAttribute('aria-hidden','true');item.append(mark,node('span',text,'payment-progress-label'));list.append(item);});return list;}
function pendingDetail(order,code,box){
 const page=node('div',undefined,'pending-order-page'),crumb=node('nav',undefined,'pending-breadcrumb');crumb.setAttribute('aria-label','Ruta');const back=node('a','Mis pedidos');back.href='/tienda/mis-pedidos';crumb.append(back,node('span','/'),node('span','Pedido por pagar'));const top=node('div',undefined,'pending-top');top.append(crumb,purchaseSteps(4));page.append(top);
 const badge=node('span',undefined,'pending-badge'),buyer=node('div',undefined,'pending-order-buyer'),avatar=node('span',String(order.buyer_name||'').trim().split(/\\s+/).slice(0,2).map(word=>Array.from(word)[0]||'').join('').toUpperCase(),'pending-avatar'),identity=node('div',undefined,'pending-identity');identity.append(node('strong',order.buyer_name||'—'),node('span',order.buyer_email||''));buyer.append(avatar,identity);badge.append(pendingIcon('clock','pending-badge-icon'),node('span','Pendiente de pago'));
 const codeBox=node('div',undefined,'pending-code-box');const codeRow=node('div',undefined,'pending-code-row');codeRow.append(node('code',code));const copy=node('button',undefined,'pending-copy'),copyLabel=node('span','Copiar');copy.append(pendingIcon('copy','pending-copy-icon'),copyLabel);copy.type='button';copy.setAttribute('aria-label','Copiar código de pedido');copy.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(code);copyLabel.textContent='Copiado';}catch(_){copyLabel.textContent='No se pudo copiar';}});codeRow.append(copy);codeBox.append(codeRow);const codeCol=node('div',undefined,'pending-code-col');codeCol.append(codeBox,node('time','Creado el '+limaDate(order.created_at),'pending-created'));buyer.append(codeCol);
 const main=node('div',undefined,'pending-order-layout'),concepts=node('section',undefined,'pending-order-card pending-concepts');const conceptsBody=node('div',undefined,'pending-concepts-body');concepts.append(buyer,conceptsBody);conceptsBody.append(node('h2','Conceptos del pedido'));for(const item of order.items||[]){const row=node('div',undefined,'pending-concept-row'),info=node('div',undefined,'pending-concept-info');info.append(node('strong',item.concept_name),node('span','Posgrado · Cantidad '+item.quantity));row.append(pendingIcon('doc','pending-concept-icon'),info,node('strong',money(item.total_amount),'pending-concept-price'));conceptsBody.append(row);}const subtotal=node('div',undefined,'pending-total');subtotal.append(node('strong','Total del pedido'),node('strong',money(order.total_amount)));conceptsBody.append(subtotal);
 const aside=node('aside',undefined,'pending-order-card pending-payment'),payHeader=node('div');payHeader.append(node('h2','Total a pagar'),node('strong',money(order.total_amount),'pending-amount'));aside.append(payHeader);const expiry=limaDate(order.expires_at),notice=node('div',undefined,'pending-expiry');const noticeText=node('div');noticeText.append(node('strong','Vence el '+expiry),node('span','Después de esa hora tendrás que generar un pedido nuevo.'));notice.append(pendingIcon('cal','pending-expiry-icon'),noticeText);aside.append(notice);
 const provider=order.payment_provider==='culqi'?'Culqi':'Pay-me',button=node('button','Pagar con '+provider,'pending-pay-button');button.type='button';button.textContent='';button.append(pendingIcon('card','pending-pay-icon'),node('span','Pagar con '+provider));const container=node('div');container.id='paymeFlexContainer';button.addEventListener('click',()=>{if(order.payment_enabled!==true){$('orderDetailMessage').textContent='El formulario de '+provider+' no está disponible en este momento. Inténtalo más tarde.';return;}pay(code,button,container);});aside.append(button,container,node('p','Se abrirá la ventana de pago de Culqi. Tu pedido no cambia si la cierras sin pagar.','pending-pay-note'),node('hr',undefined,'pending-sep'));const backLink=node('a',undefined,'pending-back');backLink.href='/tienda/mis-pedidos';backLink.append(node('span','←'),node('span','Volver a Mis pedidos'));aside.append(backLink);if(order.can_modify){const edit=node('button','Modificar pedido','payment-text-button payment-modify');edit.type='button';edit.addEventListener('click',async()=>{if(edit.disabled)return;edit.disabled=true;$('orderDetailMessage').textContent='Preparando tu carrito…';try{const token=sessionStorage.getItem('undc_cart_token');await api('pedidos/'+encodeURIComponent(code)+'/modificar','POST',token?{cart_token:token}:{});sessionStorage.removeItem('undc_cart_token');sessionStorage.removeItem('undc_resume_purchase');window.location.assign('/tienda/carrito');}catch(error){$('orderDetailMessage').textContent=error.message;edit.disabled=false;}});aside.append(edit);}const orders=node('a','Volver a Mis pedidos','pending-back');orders.href='/tienda/mis-pedidos';aside.append(orders);
 main.append(concepts,aside);const head=node('div',undefined,'pending-head'),title=node('h1','Tu pedido está generado. Solo falta pagarlo','pending-title');title.tabIndex=-1;head.append(badge,title,node('p','Revisa los conceptos y paga en línea para completar tu pedido.','pending-subtitle'));page.append(head,main);box.append(page);
}
document.addEventListener('undc:payment-review',async event=>{
 cartId=event.detail.cartId;const generation=++quoteGeneration,button=$('generateOrder');if(!button)return;
 button.disabled=true;$('orderQuoteMessage').classList.remove('is-approved');$('orderQuoteMessage').textContent='Verificando las tarifas vigentes…';
 try{const quote=await api('pedidos/cotizar','POST',{cart_id:cartId});if(generation!==quoteGeneration)return;
 $('paymentPreviewItems').replaceChildren(...quote.items.map(item=>{const row=node('div',undefined,'payment-preview-line');const name=node('strong',item.name);name.append(node('small','Posgrado · Cantidad '+item.quantity));row.append(name,node('span',money(item.total_amount)));return row;}));
 $('paymentPreviewTotal').textContent=money(quote.total_amount);if($('paymentTotalLabel'))$('paymentTotalLabel').textContent='Total del pedido';$('orderQuoteMessage').classList.add('is-approved');$('orderQuoteMessage').textContent='';button.disabled=false;
 }catch(error){if(generation===quoteGeneration){const message=$('orderQuoteMessage');message.textContent=error.message;message.title=error.message;}}
});
$('generateOrder')?.addEventListener('click',async()=>{
 if(creating||!cartId)return;creating=true;$('generateOrder').disabled=true;
 try{const order=await api('pedidos','POST',{cart_id:cartId});window.location.assign('/tienda/mis-pedidos?pedido='+encodeURIComponent(order.code));}
 catch(error){$('orderQuoteMessage').textContent=error.message;$('generateOrder').disabled=false;creating=false;}
});
const assets=new Map();
function loadAsset(tag,url){
 if(!assets.has(url))assets.set(url,new Promise((resolve,reject)=>{
  const el=document.createElement(tag);
  if(tag==='link'){el.rel='stylesheet';el.href=url;}else el.src=url;
  el.onload=()=>resolve();
  el.onerror=()=>{assets.delete(url);el.remove();reject(new Error('No se pudo cargar el formulario de pago.'));};
  document.head.append(el);
 }));
 return assets.get(url);
}
// La respuesta del navegador nunca acredita: solo se consulta el estado a nuestro servidor.
async function refreshAfterPayment(code){
 const message=$('orderDetailMessage');message.textContent='Verificando tu pago…';
 for(let i=0;i<5;i++){
  await new Promise(resolve=>setTimeout(resolve,3000));
  try{const order=await api('pedidos/'+encodeURIComponent(code));if(order.status!=='pending'){await detail(code,{justPaid:order.status==='paid'});return;}}catch(error){break;}
 }
 message.textContent='Todavía no tenemos la confirmación. Revisa el estado en unos minutos antes de volver a pagar.';
}
async function pay(code,button,container){
 if(button.disabled)return;button.disabled=true;
 const message=$('orderDetailMessage');message.textContent='Abriendo el formulario de pago…';
 try{
  const {checkout,attempt_id:attemptId}=await api('pedidos/'+encodeURIComponent(code)+'/pago','POST');
  if(checkout.provider==='culqi'){
   await window.payWithCulqi({code,attemptId,checkout,onDone:()=>refreshAfterPayment(code),onMessage:text=>{message.textContent=text;},onRetry:()=>{button.disabled=false;}});
   return;
  }
  await loadAsset('link',checkout.flex_css);await loadAsset('script',checkout.flex_js);
  const form=new FlexPaymentForms({nonce:checkout.nonce,payload:checkout.payload,settings:{display_result_screen:true,show_close_button:true},...(checkout.methods?{display_settings:{methods:checkout.methods}}:{}),i18n:{mode:'multi',default_language:'es',languages:['es','en']}});
  message.textContent='';
  form.init(container,()=>refreshAfterPayment(code),()=>{},error=>{
   if(String(error?.message??error).toLowerCase().replace('cerró','cerro').includes('cerro el carrito')){
    form.terminate?.();detail(code).catch(failure=>message.textContent=failure.message);return;
   }
   message.textContent='El formulario de pago tuvo un problema. Revisa el estado del pedido antes de reintentar.';button.disabled=false;
  });
 }catch(error){message.textContent=error.message;button.disabled=false;}
}
async function detail(code,{justPaid=false,updateHistory=false}={}){
 const order=await api('pedidos/'+encodeURIComponent(code)),box=$('orderDetail');box.replaceChildren();$('orderDetailPanel').dataset.orderStatus=order.status;
 if(updateHistory){const url=new URL(window.location.href);url.searchParams.set('pedido',code);window.history.pushState({pedido:code},'',url.pathname+url.search+url.hash);}
 if(order.status==='paid'){
  paidDetail(order,code,justPaid,box);const breadcrumb=document.querySelector('.payment-breadcrumb');if(breadcrumb&&typeof breadcrumb.replaceChildren==='function'){breadcrumb.replaceChildren();const link=node('a','Mis trámites');link.href='/tienda/mis-pedidos';breadcrumb.append(link,node('span','/'),node('span','Pedido '+order.code));}
  $('ordersListPanel').hidden=true;$('orderDetailPanel').hidden=false;$('orderDetailMessage').textContent='';$('orderDialogTitle').textContent='¡Pago aprobado!';
  box.querySelector?.('.paid-order-hero h1')?.focus({preventScroll:true});window.scrollTo?.({top:0,behavior:'instant'});return;
 }
 if(order.status==='pending'){
  pendingDetail(order,code,box);$('ordersListPanel').hidden=true;$('orderDetailPanel').hidden=false;$('orderDetailMessage').textContent='';$('orderDialogTitle').textContent='Tu pedido está generado. Solo falta pagarlo';
  $('orderDetailPanel').classList.add('pending-detail-heading');const heading=$('orderDialogTitle').parentElement?.parentElement;if(heading){const title=heading.querySelector('h1');if(title)title.textContent='Tu pedido está generado. Solo falta pagarlo';const p=heading.querySelector('p');if(p)p.textContent='Revisa los conceptos y paga en línea para completar tu pedido.';const mark=heading.querySelector('.order-ready-mark');if(mark)mark.hidden=true;}
  (box.querySelector?.('.pending-title')||$('orderDialogTitle')).focus({preventScroll:true});window.scrollTo?.({top:0,behavior:'instant'});return;
 }
 const grid=node('div',undefined,'payment-preview-grid order-detail-grid');
 const selection=node('section',undefined,'payment-selection-card order-selection');
 const buyer=node('div',undefined,'payment-buyer');
 const avatar=node('span',String(order.buyer_name||'').trim().split(/\s+/).slice(0,2).map(word=>Array.from(word)[0]||'').join('').toUpperCase(),'payment-buyer-avatar');
 const buyerCopy=node('div',undefined,'payment-buyer-copy');buyerCopy.append(node('h2',order.buyer_name),node('p',order.buyer_email));buyer.append(avatar,buyerCopy);selection.append(buyer);
 const heading=node('div',undefined,'payment-selection-heading');heading.append(node('h2','Conceptos del pedido'));selection.append(heading);
 const concepts=node('div',undefined,'order-concepts');
 for(const item of order.items){const row=node('div',undefined,'payment-preview-line'),name=node('strong',item.concept_name);name.append(node('small','Posgrado · Cantidad '+item.quantity));row.append(name,node('span',money(item.total_amount)));concepts.append(row);}selection.append(concepts);
 const dates=node('div',undefined,'order-dates');dates.append(node('p','Creado: '+date(order.created_at)),node('p','Vence: '+date(order.expires_at)));selection.append(dates);
 const column=node('div',undefined,'payment-summary-column'),summary=node('aside',undefined,'payment-preview-summary');
 summary.append(node('h2','Resumen del pedido'),node('span',labels[order.status]||order.status,'order-status'+(order.status==='paid'?' is-paid':'')));
 const total=node('div',undefined,'payment-total-block');total.append(node('p','Total del pedido'),node('strong',money(order.total_amount),'payment-preview-total'));summary.append(total);
 if(order.status==='pending'){
  const provider=order.payment_provider==='culqi'?'Culqi':'Pay-me';
  summary.append(node('p','Paga tu pedido de forma segura con '+provider+' antes de su fecha de vencimiento.','payment-quote-message'));
 }else summary.append(node('p',order.status==='payment_in_review'?'Estamos verificando tu pago; no inicies otro cobro':order.status==='expired'?'Este pedido venció. Puedes volver al catálogo para realizar una nueva selección.':'Consulta el seguimiento para conocer el estado de tu pedido.','payment-quote-message'));
 if(order.status==='pending'){
  const provider=order.payment_provider==='culqi'?'Culqi':'Pay-me';
  const button=node('button','Pagar con '+provider,'btn block'),container=node('div');button.type='button';container.id='paymeFlexContainer';
  button.addEventListener('click',()=>{
   if(order.payment_enabled!==true){$('orderDetailMessage').textContent='El formulario de '+provider+' no está disponible en este momento. Inténtalo más tarde.';return;}
   pay(code,button,container);
  });
  summary.append(button,container);
 }
 if(order.can_modify){
  const edit=node('button','Modificar pedido','payment-text-button payment-modify');edit.type='button';
  edit.addEventListener('click',async()=>{
   if(edit.disabled)return;edit.disabled=true;$('orderDetailMessage').textContent='Preparando tu carrito…';
   try{const token=sessionStorage.getItem('undc_cart_token');await api('pedidos/'+encodeURIComponent(code)+'/modificar','POST',token?{cart_token:token}:{});sessionStorage.removeItem('undc_cart_token');sessionStorage.removeItem('undc_resume_purchase');window.location.assign('/tienda/carrito');}
   catch(error){$('orderDetailMessage').textContent=error.message;edit.disabled=false;}
  });
  summary.append(edit);
 }
 column.append(summary);grid.append(selection,column);box.append(grid);
 $('ordersListPanel').hidden=true;$('orderDetailPanel').hidden=false;$('orderDetailMessage').textContent='';
 $('orderDialogTitle').textContent=order.status==='paid'?'¡Pago aprobado!':order.status==='pending'?'Tu pedido está listo.':'Detalle de tu pedido.';
 (order.status==='paid'?box.querySelector?.('.order-success-title'):$('orderDialogTitle'))?.focus({preventScroll:true});window.scrollTo?.({top:0,behavior:'instant'});
}
let allOrders=[],activeFilter='all';
function renderOrders(){
 const tbody=$('ordersList'),query=($('ordersSearch')?.value||'').trim().toLocaleLowerCase('es');tbody.replaceChildren();
 const matches=allOrders.filter(order=>(activeFilter==='all'||order.status===activeFilter)&&String(order.code).toLocaleLowerCase('es').includes(query));
 const counts={all:allOrders.length,pending:allOrders.filter(o=>o.status==='pending').length,paid:allOrders.filter(o=>o.status==='paid').length,expired:allOrders.filter(o=>o.status==='expired').length};
 document.querySelectorAll('[data-order-count]').forEach(el=>el.textContent=String(counts[el.dataset.orderCount]||0));
 $('ordersEmpty').hidden=matches.length>0;$('ordersCount').textContent='Mostrando '+matches.length+' pedidos';
 for(const order of matches){
  const row=node('tr',undefined,'orders-table-row'+(order.status==='pending'?' is-pending':'')),pedido=node('th',undefined,'orders-pedido');pedido.scope='row';const code=node('a',order.code);code.href='/tienda/mis-pedidos?pedido='+encodeURIComponent(order.code);code.className='order-code';code.addEventListener('click',event=>{event.preventDefault();detail(order.code,{updateHistory:true}).catch(error=>$('ordersMessage').textContent=error.message);});pedido.append(code,node('time',date(order.created_at),'orders-date'));
  const conceptCell=node('td',undefined,'orders-concepts-cell'),items=order.items||[];conceptCell.append(node('strong',items[0]?.concept_name||'Concepto del pedido'));if(items.length>1)conceptCell.append(node('span','y '+(items.length-1)+' conceptos más'));
  const amount=node('td',money(order.total_amount),'orders-amount');const statusName=order.status==='pending'?'Pendiente':order.status==='paid'?'Pagado':order.status==='expired'?'Vencido':labels[order.status]||order.status;const status=node('td',undefined,'orders-status-cell');status.append(node('span',statusName,'orders-badge is-'+order.status));
  const actions=node('td',undefined,'orders-actions'),primary=node('a',order.status==='paid'?'Constancia':order.status==='pending'?'Pagar ahora':'Volver a pedir','orders-action'+(order.status==='pending'?' is-primary':''));
  if(order.status==='paid'){primary.href='/tienda/mis-pedidos/'+encodeURIComponent(order.code)+'/constancia';}
  else if(order.status==='pending'){primary.href='#';primary.addEventListener('click',event=>{event.preventDefault();detail(order.code,{updateHistory:true}).then(()=>{$('orderDetail')?.querySelector('.payment-preview-summary .btn')?.click();}).catch(error=>$('ordersMessage').textContent=error.message);});}
  else{primary.href='#';primary.addEventListener('click',event=>{event.preventDefault();reorder(order).catch(error=>$('ordersMessage').textContent=error.message);});}
  const view=node('a','Ver detalle','orders-view-link');view.href='/tienda/mis-pedidos?pedido='+encodeURIComponent(order.code);view.addEventListener('click',event=>{event.preventDefault();detail(order.code,{updateHistory:true}).catch(error=>$('ordersMessage').textContent=error.message);});actions.append(primary,view);row.append(pedido,conceptCell,amount,status,actions);tbody.append(row);
 }
 const pending=allOrders.filter(o=>o.status==='pending').sort((a,b)=>new Date(b.created_at)-new Date(a.created_at))[0],notice=$('pendingNotice');notice.replaceChildren();notice.hidden=!pending;
 if(pending){const copy=node('div');copy.append(node('strong','Tienes '+counts.pending+' pedido'+(counts.pending===1?'':'s')+' pendiente'+(counts.pending===1?'':'s')+' de pago'),node('span',pending.code+' · '+money(pending.total_amount)+' · Generado el '+date(pending.created_at)));const pay=node('a','Pagar '+money(pending.total_amount),'orders-action is-primary');pay.href='#';pay.addEventListener('click',event=>{event.preventDefault();detail(pending.code).then(()=>$('orderDetail')?.querySelector('.payment-preview-summary .btn')?.click()).catch(error=>$('ordersMessage').textContent=error.message);});notice.append(node('span','◷','orders-notice-icon'),copy,pay);}
 $('ordersMessage').textContent=allOrders.length?'':'Todavía no tienes pedidos. Genera uno desde tu carrito.';$('ordersUpdated').textContent='Actualizado: '+new Intl.DateTimeFormat('es-PE',{dateStyle:'short',timeStyle:'short'}).format(new Date());
}
async function list(){
 const message=$('ordersMessage');if(!message)return;message.textContent='Consultando pedidos…';$('refreshOrders').disabled=true;
 try{const orders=[];let next=1,data;do{data=await api('pedidos?page='+next);orders.push(...(data.items||[]));next++;}while(data.has_more&&next<=1000);allOrders=orders;renderOrders();}
 catch(error){message.textContent=error.message;}finally{$('refreshOrders').disabled=false;}
}
async function reorder(order){
 const items=(order.items||[]).filter(item=>item.catalog_item_id!==null&&item.catalog_item_id!==undefined&&Number.isInteger(Number(item.catalog_item_id))&&Number(item.catalog_item_id)>0),missing=items.length<(order.items||[]).length;
 if(!items.length){$('ordersMessage').textContent='Algunos trámites ya no están disponibles';return;}
 let token=sessionStorage.getItem('undc_cart_token');if(!token){const created=await api('carritos','POST',{});token=created.token;sessionStorage.setItem('undc_cart_token',token);}
 let unavailable=missing;for(const item of items){try{await api('carritos/actual/items','POST',{catalog_item_id:Number(item.catalog_item_id),quantity:Number(item.quantity)||1},token);}catch(_){unavailable=true;}}
 sessionStorage.setItem('undc_cart_notice',unavailable?'Algunos trámites ya no están disponibles':'Se agregaron al carrito los conceptos disponibles del pedido.');window.location.assign('/tienda/carrito');
}
$('refreshOrders')?.addEventListener('click',()=>{activeFilter='all';document.querySelectorAll?.('[data-order-filter]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.orderFilter==='all')));list();});
$('ordersSearch')?.addEventListener('input',renderOrders);
document.querySelectorAll?.('[data-order-filter]').forEach(button=>button.addEventListener('click',()=>{activeFilter=button.dataset.orderFilter;document.querySelectorAll('[data-order-filter]').forEach(item=>item.setAttribute('aria-pressed',String(item===button)));renderOrders();}));
$('moreOrders')?.addEventListener('click',async()=>{$('moreOrders').disabled=true;page++;await list(true);$('moreOrders').disabled=false;});
const showList=()=>{$('orderDetailPanel').hidden=true;$('ordersListPanel').hidden=false;$('ordersTitle').focus({preventScroll:true});};
window.addEventListener?.('popstate',()=>{const code=new URLSearchParams(window.location.search).get('pedido');if(code)detail(code).catch(error=>$('ordersMessage').textContent=error.message);else showList();});
$('closeOrderDialog')?.addEventListener('click',()=>{showList();window.history?.replaceState(null,'','/tienda/mis-pedidos');});
if($('ordersList')){list().then(()=>{const params=new URLSearchParams(window.location.search),code=params.get('pedido');if(code)detail(code).catch(error=>$('ordersMessage').textContent=error.message);const notice=params.get('aviso');if(notice==='pedido-repetido')$('ordersMessage').textContent='Se agregaron los conceptos disponibles al carrito.';});}
})();

