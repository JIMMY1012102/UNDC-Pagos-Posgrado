const {test}=require('node:test'),assert=require('node:assert/strict'),vm=require('node:vm'),fs=require('node:fs'),path=require('node:path');
function boot({fail=false,order=null,modifyFail=false}={}){
 const callbacks={},calls=[],redirects=[],culqiPayments=[],historyCalls=[],windowEvents={},storage=new Map(),els=new Map();
 class El{constructor(){this.dataset={};this.style={setProperty(){}};this.classList={add(){},remove(){}};this.disabled=false;this.children=[];this.textContent='';this.listeners={};this.attributes={};this.href='';}addEventListener(k,f){this.listeners[k]=f;}append(...e){this.children.push(...e);}replaceChildren(...e){this.children=e;}setAttribute(k,v){this.attributes[k]=v;}focus(){}querySelector(selector){return descendants(this).find(el=>selector.includes('order-success-title')?el.className==='order-success-title':selector.includes('payment-progress')?el.className==='payment-progress-step':false)||null;}}
 for(const id of ['generateOrder','orderQuoteMessage','paymentPreviewItems','paymentPreviewTotal','ordersMessage','ordersTitle',...(order?['orderDetail','ordersListPanel','orderDetailPanel','orderDetailMessage','orderDialogTitle']:[])])els.set(id,new El());
 const document={getElementById:id=>els.get(id)||null,querySelector:()=>({content:'csrf'}),querySelectorAll:()=>[],createElement:()=>new El(),createTextNode:text=>{const el=new El();el.textContent=text;return el;},addEventListener:(k,f)=>callbacks[k]=f};
 let release;const response=new Promise(r=>release=r);
 const fetch=async(url,options)=>{calls.push({url,options});if(order&&options.method==='GET')return {ok:true,json:async()=>({data:order})};if(url.endsWith('/modificar')&&modifyFail)return {ok:false,json:async()=>({message:'Pago en curso'})};if(url.endsWith('/carritos'))return {ok:true,json:async()=>({data:{token:'cart-token'}})};if(url.endsWith('/items'))return {ok:true,json:async()=>({data:{}})};if(url.endsWith('/pago'))return {ok:true,json:async()=>({data:{attempt_id:42,checkout:{provider:'culqi'}}})};if(url.endsWith('/cotizar'))return {ok:!fail,json:async()=>fail?{errors:{tariff:['Tarifa pendiente']}}:{data:{items:[{name:'<script>texto</script>',quantity:2,total_amount:'50.20'}],total_amount:'50.20'}}};await response;return {ok:true,json:async()=>({data:{code:'UNDC-TEST'}})};};
 const source=fs.readFileSync(path.join(__dirname,'../../public/js/undc-orders.js'),'utf8').replace(/\}\)\(\);\s*$/, 'globalThis.orderTest={abrirDetalleDelPedido,volverAPedirLoMismo};})();');const context={};
 const location={href:'http://localhost/tienda/mis-pedidos',search:'',pathname:'/tienda/mis-pedidos',hash:'',assign:p=>redirects.push(p)};
 vm.runInNewContext(source,Object.assign(context,{document,fetch,window:{location,history:{pushState:(state,title,url)=>historyCalls.push(['push',url]),replaceState:(state,title,url)=>historyCalls.push(['replace',url])},addEventListener:(type,fn)=>windowEvents[type]=fn,scrollTo(){},abrirFormularioCulqi:async options=>culqiPayments.push(options)},URL,sessionStorage:{getItem:key=>storage.get(key)||null,setItem:(key,value)=>storage.set(key,value),removeItem:key=>storage.delete(key)},URLSearchParams,Intl,Date}));
 return {callbacks,calls,redirects,culqiPayments,historyCalls,windowEvents,storage,els,release,context};
}
test('approved quote renders server amount as text and double click creates once',async()=>{
 const b=boot();await b.callbacks['undc:payment-review']({detail:{cartId:7}});assert.equal(b.els.get('generateOrder').disabled,false);assert.match(b.els.get('paymentPreviewTotal').textContent,/50[,.]20/);
 assert.equal(b.els.get('paymentPreviewItems').children[0].children[0].textContent,'<script>texto</script>');
 const first=b.els.get('generateOrder').listeners.click();await b.els.get('generateOrder').listeners.click();assert.equal(b.calls.filter(c=>c.url.endsWith('/pedidos')).length,1);
 const body=JSON.parse(b.calls.at(-1).options.body);assert.equal(body.cart_id,7);assert.equal(body.total_amount,undefined);
 b.release();await first;assert.equal(b.redirects[0],'/tienda/mis-pedidos?pedido=UNDC-TEST');
});
test('unapproved quote keeps order button disabled and shows server reason',async()=>{
 const b=boot({fail:true});b.els.get('paymentPreviewTotal').textContent='S/ 260.45';const row={textContent:'Referencia del carrito'};b.els.get('paymentPreviewItems').append(row);await b.callbacks['undc:payment-review']({detail:{cartId:7}});assert.equal(b.els.get('generateOrder').disabled,true);assert.equal(b.els.get('orderQuoteMessage').textContent,'Tarifa pendiente');assert.equal(b.els.get('paymentPreviewTotal').textContent,'S/ 260.45');assert.equal(b.els.get('paymentPreviewItems').children[0],row);
});

const exampleOrder={code:'UNDC-TEST',status:'pending',can_modify:true,buyer_name:'Persona Demo',buyer_email:'demo@example.test',items:[{concept_name:'Concepto',quantity:1,total_amount:'25.10'}],total_amount:'25.10',history:[]};
const descendants=el=>[el,...el.children.flatMap(descendants)];
test('modify order submits once and returns to cart after success',async()=>{
 const b=boot({order:exampleOrder});await b.context.orderTest.abrirDetalleDelPedido(exampleOrder.code);
 const edit=descendants(b.els.get('orderDetail')).find(el=>el.textContent==='Modificar pedido');assert.ok(edit);
 const first=edit.listeners.click();await edit.listeners.click();assert.equal(b.calls.filter(c=>c.url.endsWith('/modificar')).length,1);
 assert.equal(b.calls.at(-1).options.method,'POST');assert.equal(b.calls.at(-1).options.headers['X-CSRF-TOKEN'],'csrf');
 b.release();await first;assert.equal(b.redirects.at(-1),'/tienda/carrito');
});
test('modification failure remains on order and allows retry',async()=>{
 const b=boot({order:exampleOrder,modifyFail:true});await b.context.orderTest.abrirDetalleDelPedido(exampleOrder.code);
 const edit=descendants(b.els.get('orderDetail')).find(el=>el.textContent==='Modificar pedido');await edit.listeners.click();
 assert.equal(edit.disabled,false);assert.equal(b.els.get('orderDetailMessage').textContent,'Pago en curso');assert.equal(b.redirects.length,0);
});

test('payment review status has a visible label and prevents another charge',async()=>{
 const reviewOrder={...exampleOrder,status:'payment_in_review',can_modify:false};
 const b=boot({order:reviewOrder});await b.context.orderTest.abrirDetalleDelPedido(reviewOrder.code);
 const text=descendants(b.els.get('orderDetail')).map(el=>el.textContent);
 assert.ok(text.includes('En revisión de pago'));
 assert.ok(text.includes('Estamos verificando tu pago; no inicies otro cobro'));
 assert.equal(text.includes('Modificar pedido'),false);
});

test('pending order renders the payment design and preserves disabled-provider feedback',async()=>{
 const b=boot({order:{...exampleOrder,payment_provider:'culqi',payment_enabled:false,created_at:'2026-12-18 14:30:00',expires_at:'2026-12-19 14:30:00'}});await b.context.orderTest.abrirDetalleDelPedido(exampleOrder.code);
 const elements=descendants(b.els.get('orderDetail')),pay=elements.find(el=>el.className==='pending-pay-button'&&el.children.some(child=>child.textContent==='Pagar con Culqi'));assert.ok(pay);
 for(const label of ['Pedido por pagar','Pendiente de pago','Conceptos del pedido','Total del pedido','Total a pagar','Se abrirá la ventana de pago de Culqi. Tu pedido no cambia si la cierras sin pagar.','Volver a Mis pedidos','Tu pedido está generado. Solo falta pagarlo','Copiar'])assert.ok(elements.some(el=>el.textContent===label),label);
 for(const label of ['Seguimiento del pedido','Pedido generado','Esperando tu pago'])assert.equal(elements.some(el=>el.textContent===label),false,label);
 assert.ok(fs.readFileSync(path.join(__dirname,'../../public/js/undc-orders.js'),'utf8').includes('Tu pedido está generado. Solo falta pagarlo'));
 assert.equal(elements.find(el=>el.className==='pending-back').href,'/tienda/mis-pedidos');
 const before=b.calls.length;await pay.listeners.click();
 assert.equal(b.calls.length,before);
 assert.equal(b.els.get('orderDetailMessage').textContent,'El formulario de Culqi no está disponible en este momento. Inténtalo más tarde.');
});

test('paid and expired orders have no payment button',async()=>{
 for(const status of ['paid','expired']){
  const b=boot({order:{...exampleOrder,status,can_modify:false,payment_enabled:false}});await b.context.orderTest.abrirDetalleDelPedido(exampleOrder.code);
  assert.equal(descendants(b.els.get('orderDetail')).some(el=>el.textContent==='Pagar con Culqi'),false);
  assert.equal(descendants(b.els.get('orderDetail')).some(el=>el.className==='paid-order-page'),status==='paid');
 }
});

test('paid order uses approved confirmation design, real order data and correct links',async()=>{
 const paidOrder={...exampleOrder,status:'paid',can_modify:false,total_amount:'125.50',paid_en:'2026-12-18 14:30:00',items:[{concept_name:'Concepto de prueba',quantity:2,total_amount:'125.50'}]};
 const b=boot({order:paidOrder});await b.context.orderTest.abrirDetalleDelPedido(paidOrder.code);
 const elements=descendants(b.els.get('orderDetail'));
 for(const label of ['Pago confirmado','¡Pago aprobado!','Recibimos tu pago y tu pedido ya está registrado. Descarga tu constancia y sigue el avance de tu trámite desde Mis trámites.','Monto pagado','Código de pedido','Copiar','Fecha','Titular','Conceptos del pedido','Total pagado','Qué sigue','Descarga tu constancia','Sigue tu trámite','Guarda tu código de pedido','Ir a Mis trámites'])assert.ok(elements.some(el=>el.textContent===label),label);
 assert.ok(elements.some(el=>el.textContent==='Concepto de prueba'));assert.ok(elements.some(el=>el.textContent==='Persona Demo'));assert.ok(elements.some(el=>el.textContent.includes('18/12/2026')));
 const receipt=elements.find(el=>el.textContent==='Descargar constancia'),explore=elements.find(el=>el.textContent==='Seguir explorando trámites');
 assert.equal(receipt.href,'/tienda/mis-pedidos/UNDC-TEST/constancia');assert.equal(explore.href,'/tienda/catalogo');
 assert.equal(elements.find(el=>el.className==='order-success'),undefined);
 assert.equal(elements.find(el=>el.className==='paid-order-summary').children[0].children[0].children[1].textContent,'S/ 125.50');
 assert.equal(elements.find(el=>el.className==='paid-copy-button').attributes['aria-label'],'Copiar código de pedido');
 const steps=elements.find(el=>el.className==='payment-progress paid-order-steps');assert.ok(steps);assert.equal(steps.children.length,4);
 assert.deepEqual(steps.children.map(item=>[item.className,item.children[0].textContent,item.children[1].textContent]),[
  ['is-complete','✓','Elige tu trámite'],['is-complete','✓','Identifícate'],['is-complete','✓','Genera tu pedido'],['is-complete','✓','Paga en línea']
 ]);
 assert.equal(b.els.get('orderDialogTitle').textContent,'¡Pago aprobado!');
});

test('purchase stages use the shared four-step partial and current positions',()=>{
 const root=path.join(__dirname,'../../resources/views');
 const shared=fs.readFileSync(path.join(root,'partials/pasos-compra.blade.php'),'utf8');
 const cart=fs.readFileSync(path.join(root,'modules/pedidos/cart.blade.php'),'utf8');
 const review=fs.readFileSync(path.join(root,'modules/pedidos/partials/payment-preview.blade.php'),'utf8');
 const orders=fs.readFileSync(path.join(root,'modules/pedidos/orders.blade.php'),'utf8');
 assert.match(shared,/\['Elige tu trámite', 'Identifícate', 'Genera tu pedido', 'Paga en línea'\]/);
 assert.match(shared,/aria-current="step"/);assert.match(shared,/is-upcoming/);assert.match(shared,/\$completo/);
 assert.match(cart,/partials\.pasos-compra', \['actual' => 1\]/);assert.match(review,/partials\.pasos-compra', \['actual' => 3\]/);
 assert.match(orders,/partials\.pasos-compra', \['actual' => 4\]/);assert.match(review,/aria-current="page">Genera tu pedido/);
 for(const view of [cart,review,orders])assert.doesNotMatch(view,/class="payment-progress[^\"]*"[^>]*>\s*<li/);
 const styles=fs.readFileSync(path.join(__dirname,'../../public/css/undc-pedidos.css'),'utf8');
 assert.match(styles,/@media\(max-width:600px\)[^\n]*\.payment-progress-label\{white-space:normal/);
});

test('orders blocked by server do not offer modification',async()=>{
 const b=boot({order:{...exampleOrder,status:'paid',can_modify:false}});await b.context.orderTest.abrirDetalleDelPedido(exampleOrder.code);
 assert.equal(descendants(b.els.get('orderDetail')).some(el=>el.textContent==='Modificar pedido'),false);
});
test('pending Culqi button uses the existing Culqi checkout handler',async()=>{
 const b=boot({order:{...exampleOrder,payment_provider:'culqi',payment_enabled:true}});await b.context.orderTest.abrirDetalleDelPedido(exampleOrder.code);
 const elements=descendants(b.els.get('orderDetail')),pay=elements.find(el=>el.className==='pending-pay-button'&&el.children.some(child=>child.textContent==='Pagar con Culqi'));assert.ok(pay);
 pay.listeners.click();await new Promise(resolve=>setImmediate(resolve));assert.equal(b.culqiPayments.length,1);assert.equal(b.culqiPayments[0].attemptId,42);assert.equal(b.culqiPayments[0].checkout.provider,'culqi');
});
test('Culqi button re-enables on open and stays disabled while charging or result is unknown',async()=>{
 const b=boot({order:{...exampleOrder,payment_provider:'culqi',payment_enabled:true}});await b.context.orderTest.abrirDetalleDelPedido(exampleOrder.code);
 const pay=descendants(b.els.get('orderDetail')).find(el=>el.className==='pending-pay-button');pay.listeners.click();await new Promise(resolve=>setImmediate(resolve));
 assert.equal(pay.disabled,true);const callbacks=b.culqiPayments[0];callbacks.onOpen();assert.equal(pay.disabled,false);
 callbacks.onCharging();assert.equal(pay.disabled,true);callbacks.onRetry();assert.equal(pay.disabled,false);
 callbacks.onCharging();assert.equal(pay.disabled,true);
});

test('orders list implements live filters, status actions and safe re-order requirements',()=>{
 const source=fs.readFileSync(path.join(__dirname,'../../public/js/undc-orders.js'),'utf8');
 const view=fs.readFileSync(path.join(__dirname,'../../resources/views/modules/pedidos/orders.blade.php'),'utf8');
 const styles=fs.readFileSync(path.join(__dirname,'../../public/css/undc-pedidos.css'),'utf8');
 for(const filter of ['all','pending','paid','expired'])assert.ok(view.includes('data-order-filter="'+filter+'"'));
 for(const label of ['Constancia','Pagar ahora','Volver a pedir','Ver detalle','Mostrando '])assert.ok(source.includes(label));
 assert.ok(source.includes("api('carritos/actual/items','POST'"));
 assert.ok(source.includes('catalog_item_id:Number(item.catalog_item_id)'));
 assert.ok(styles.includes('.orders-table tbody tr{display:grid'));
});

test('opening a listed order pushes its URL and browser navigation restores list or detail',async()=>{
 const b=boot({order:exampleOrder});await b.context.orderTest.abrirDetalleDelPedido(exampleOrder.code,{updateHistory:true});
 assert.deepEqual(b.historyCalls[0],['push','/tienda/mis-pedidos?pedido=UNDC-TEST']);assert.equal(typeof b.windowEvents.popstate,'function');
 b.els.get('orderDetailPanel').hidden=false;b.els.get('ordersListPanel').hidden=true;b.windowEvents.popstate();
 assert.equal(b.els.get('orderDetailPanel').hidden,true);assert.equal(b.els.get('ordersListPanel').hidden,false);
 b.windowEvents.popstate();
});

test('reorder sends available catalog IDs and warns when some order lines have no ID',async()=>{
 const b=boot();await b.context.orderTest.volverAPedirLoMismo({items:[{catalog_item_id:27,quantity:2,concept_name:'Disponible'},{catalog_item_id:null,quantity:1,concept_name:'Retirado'}]});
 const add=b.calls.find(call=>call.url.endsWith('/items'));assert.ok(add);assert.deepEqual(JSON.parse(add.options.body),{catalog_item_id:27,quantity:2});
 assert.equal(b.storage.get('undc_cart_notice'),'Algunos trámites ya no están disponibles');assert.equal(b.redirects.at(-1),'/tienda/carrito');
});
test('reorder with no catalog IDs does not create an empty cart',async()=>{
 const b=boot();await b.context.orderTest.volverAPedirLoMismo({items:[{catalog_item_id:null,concept_name:'Retirado'}]});
 assert.equal(b.calls.length,0);assert.equal(b.els.get('ordersMessage').textContent,'Algunos trámites ya no están disponibles');
});
