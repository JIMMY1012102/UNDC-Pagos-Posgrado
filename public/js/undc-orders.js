(() => {
'use strict';
const $=id=>document.getElementById(id);
const money=value=>'S/ '+Number(value).toLocaleString('es-PE',{minimumFractionDigits:2,maximumFractionDigits:2});
const date=value=>value?new Date(String(value).replace(' ','T')+(/Z$|[+-]\d\d:\d\d$/.test(value)?'':'Z')).toLocaleString('es-PE'):'—';
const labels={pending:'Pendiente de pago',payment_in_review:'En revisión de pago',expired:'Vencido',paid:'Pagado',cancelled:'Anulado',confirmed:'Confirmado'};
const node=(tag,text,cls)=>{const el=document.createElement(tag);if(text!==undefined)el.textContent=text;if(cls)el.className=cls;return el;};
async function api(path,method='GET',body){
 const res=await fetch('/api/v1/tienda/'+path,{method,credentials:'same-origin',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},...(body?{body:JSON.stringify(body)}:{})});
 const json=await res.json();
 if(!res.ok)throw new Error(Object.values(json.errors||{}).flat().join(' ')||json.message||'No se pudo consultar el pedido.');
 return json.data;
}
let cartId=null,quoteGeneration=0,creating=false,page=1;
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
 if(order.status==='paid'){
  const success=node('section',undefined,'order-success');success.setAttribute('role','status');success.setAttribute('aria-live','polite');
  const sparkle=node('span','✦','order-success-sparkle');sparkle.setAttribute('aria-hidden','true');
  const copy=node('div',undefined,'order-success-copy');
  const title=node('h2','¡Pago aprobado!','order-success-title');title.tabIndex=-1;
  const paidAt=order.paid_at||order.payment_confirmed_at||order.confirmed_at;
  const description=node('p','Tu pago de '+money(order.total_amount)+' fue confirmado. Pedido '+order.code+(paidAt?' · '+date(paidAt):'.'),'order-success-description');
  const actions=node('div',undefined,'order-success-actions');
  const receipt=node('a',undefined,'btn order-success-primary');receipt.href='/tienda/mis-pedidos/'+encodeURIComponent(code)+'/constancia';
  receipt.innerHTML='<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3.75h7l4 4v12.5H7z"/><path d="M14 3.75v4h4M10 12h5M10 16h5"/></svg><span>Ver mi constancia</span>';
  const explore=node('a','Seguir explorando trámites','btn order-success-secondary');explore.href='/tienda/catalogo';
  actions.append(receipt,explore);copy.append(title,description,actions);
  const mark=node('span',undefined,'order-success-mark'+(justPaid?' is-animated':''));mark.setAttribute('aria-hidden','true');
  mark.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';
  success.append(sparkle,mark,copy);box.append(success);
 }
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

