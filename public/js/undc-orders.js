(() => {
'use strict';
const SUPPORT_EMAIL = 'sistemas@undc.edu.pe';
const $=id=>document.getElementById(id);
const money=value=>'S/ '+Number(value).toLocaleString('es-PE',{minimumFractionDigits:2,maximumFractionDigits:2});
const date=value=>value?new Date(String(value).replace(' ','T')+(/Z$|[+-]\d\d:\d\d$/.test(value)?'':'Z')).toLocaleString('es-PE'):'—';
const limaDate=value=>value?new Intl.DateTimeFormat('es-PE',{timeZone:'America/Lima',day:'2-digit',month:'2-digit',year:'numeric',hour:'numeric',minute:'2-digit'}).format(new Date(String(value).replace(' ','T')+(/Z$|[+-]\d\d:\d\d$/.test(value)?'':'Z'))):'—';
const labels={pending:'Pendiente de pago',payment_in_review:'En revisión de pago',expired:'Vencido',paid:'Pagado',cancelled:'Anulado',confirmed:'Confirmado'};
const node=(tag,text,cls)=>{const el=document.createElement(tag);if(text!==undefined)el.textContent=text;if(cls)el.className=cls;return el;};
async function api(path,method='GET',body){
 const res=await fetch('/api/v1/tienda/'+path,{method,credentials:'same-origin',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},...(body?{body:JSON.stringify(body)}:{})});
 const json=await res.json();
 if(!res.ok)throw new Error(Object.values(json.errors||{}).flat().join(' ')||json.message||'No se pudo consultar el pedido.');
 return json.data;
}
let cartId=null,quoteGeneration=0,creating=false,page=1;
function paidDetail(order,code,justPaid,box){
 const page=node('div',undefined,'paid-order-page');
 const hero=node('section',undefined,'paid-order-hero');
 const steps=node('ol',undefined,'paid-order-steps');steps.setAttribute('aria-label','Pasos de compra');
 for(const label of ['Elige tu trámite','Identifícate','Genera tu pedido','Paga en línea']){const item=node('li');item.append(node('span','✓','paid-step-check'),document.createTextNode?document.createTextNode(label):node('span',label));steps.append(item);}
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
async function detail(code,{justPaid=false}={}){
 const order=await api('pedidos/'+encodeURIComponent(code)),box=$('orderDetail');box.replaceChildren();$('orderDetailPanel').dataset.orderStatus=order.status;
 if(order.status==='paid'){
  paidDetail(order,code,justPaid,box);const breadcrumb=document.querySelector('.payment-breadcrumb');if(breadcrumb&&typeof breadcrumb.replaceChildren==='function'){breadcrumb.replaceChildren();const link=node('a','Mis trámites');link.href='/tienda/mis-pedidos';breadcrumb.append(link,node('span','/'),node('span','Pedido '+order.code));}
  $('ordersListPanel').hidden=true;$('orderDetailPanel').hidden=false;$('orderDetailMessage').textContent='';$('orderDialogTitle').textContent='¡Pago aprobado!';
  box.querySelector?.('.paid-order-hero h1')?.focus({preventScroll:true});window.scrollTo?.({top:0,behavior:'instant'});return;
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
 const tracking=node('details',undefined,'order-tracking');tracking.open=false;tracking.append(node('summary','Seguimiento del pedido'));
 const history=node('ol',undefined,'order-timeline');
 for(const [index,item] of order.history.entries()){
  const entry=node('li');entry.style.setProperty('--order-history-index',Math.min(index,8));
  const title=index===0&&item.to_status==='pending'?'Pedido generado':(labels[item.to_status]||item.to_status);
  entry.append(node('strong',title),node('time',date(item.occurred_at)));
  if(item.reason && item.reason !== 'Pedido generado con importes oficiales verificados. No acredita pago ni inicia trámite académico.')entry.append(node('small',item.reason));
  history.append(entry);
 }
 const current=node('li');current.setAttribute('aria-current','step');current.style.setProperty('--order-history-index',Math.min(order.history.length,8));
 current.append(node('strong',labels[order.status]||order.status),node('small','Estado actual de tu pedido.'));history.append(current);
 if(order.status==='pending' && order.payment_enabled===true){
  const future=node('li',undefined,'is-future');future.style.setProperty('--order-history-index',Math.min(order.history.length+1,8));
  future.append(node('strong','Pago verificado'));history.append(future);
 }
 tracking.append(history);selection.append(tracking);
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
 const paymentStep=$('orderDetailPanel').querySelector?.('.payment-progress li[aria-current]');
 if(paymentStep){const step=paymentStep.querySelector('span');if(step){step.textContent=order.status==='paid'?'✓':'3';if(order.status==='paid')step.setAttribute('aria-label','Completado');}}
 (order.status==='paid'?box.querySelector?.('.order-success-title'):$('orderDialogTitle'))?.focus({preventScroll:true});window.scrollTo?.({top:0,behavior:'instant'});
}
async function list(append=false){
 const message=$('ordersMessage');if(!message)return;
 message.textContent='Consultando pedidos…';$('refreshOrders').disabled=true;
 try{const data=await api('pedidos?page='+page);if(!append)$('ordersList').replaceChildren();
 for(const order of data.items){const row=node('article',undefined,'order-row'),info=node('div');info.append(node('strong',order.code),node('p',date(order.created_at)),node('p',money(order.total_amount)),node('span',labels[order.status]||order.status,'order-status'));const button=node('button','Ver detalle →','payment-text-button');button.type='button';button.addEventListener('click',()=>detail(order.code).catch(error=>message.textContent=error.message));row.append(info,button);$('ordersList').append(row);}
 $('moreOrders').hidden=!data.has_more;message.textContent=$('ordersList').children.length?'Estados consultados.':'Todavía no tienes pedidos. Genera uno desde tu carrito.';
 }catch(error){message.textContent=error.message;}finally{$('refreshOrders').disabled=false;}
}
$('refreshOrders')?.addEventListener('click',()=>{page=1;list();});
$('moreOrders')?.addEventListener('click',async()=>{$('moreOrders').disabled=true;page++;await list(true);$('moreOrders').disabled=false;});
$('closeOrderDialog')?.addEventListener('click',()=>{$('orderDetailPanel').hidden=true;$('ordersListPanel').hidden=false;$('ordersTitle').focus({preventScroll:true});window.history?.replaceState(null,'','/tienda/mis-pedidos');});
if($('ordersList')){list().then(()=>{const code=new URLSearchParams(window.location.search).get('pedido');if(code)detail(code).catch(error=>$('ordersMessage').textContent=error.message);});}
})();

