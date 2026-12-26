const {test}=require('node:test'),assert=require('node:assert/strict'),vm=require('node:vm'),fs=require('node:fs'),path=require('node:path');
const source=fs.readFileSync(path.join(__dirname,'../../public/js/undc-culqi.js'),'utf8');
const tick=()=>new Promise(resolve=>setImmediate(resolve));
function boot(responses=[]){
 const calls=[],scripts=[],listeners={},messages=[],done=[],retry=[],opened=[],charging=[];let instance;
 const threeDS={resetCalls:0,auth:[],reset(){this.resetCalls++;},async generateDevice(){return 'device-1';},async initAuthentication(token){this.auth.push(token);}};
 class Checkout{constructor(key,config){this.key=key;this.config=config;instance=this;}open(){this.opened=true;}close(){this.closed=true;}}
 const document={createElement:()=>({remove(){}}),head:{append(script){scripts.push(script.src);script.onload();}},querySelector:()=>({content:'csrf'})};
 const window={Culqi3DS:threeDS,CulqiCheckout:Checkout,addEventListener:(name,fn)=>listeners[name]=fn,removeEventListener:(name,fn)=>{if(listeners[name]===fn)delete listeners[name];}};
 const fetch=async(url,options)=>{calls.push({url,options});const item=responses.shift()||{status:200,data:{status:'paid',order_status:'paid'}};if(item.error)throw new Error(item.error);return {status:item.status,ok:item.status>=200&&item.status<300,json:async()=>item.data};};
 const context={window,document,fetch,location:{href:'https://shop.example/orders/1',origin:'https://shop.example'},Object,Promise,Map,Error};vm.runInNewContext(source,context);
 const config={code:'ORDER-1',attemptId:42,checkout:{public_key:'pk_test_demo',checkout_script:'https://js.culqi.com/checkout-js',three_ds_script:'https://3ds.culqi.com',title:'UNDC Posgrado',currency:'PEN',amount:15000,client:{email:'student@example.test',firstName:'Demo',lastName:'Student'},payment_methods:{tarjeta:true,yape:true},charge_url:'/api/v1/tienda/pedidos/ORDER-1/pago/culqi/cargo'},onDone:()=>done.push(true),onMessage:text=>messages.push(text),onRetry:()=>retry.push(true)};
 config.onOpen=()=>opened.push(true);config.onCharging=()=>charging.push(true);
 return {context,window,listeners,threeDS,calls,scripts,messages,done,retry,opened,charging,config,get instance(){return instance;}};
}
async function open(b){await b.context.window.abrirFormularioCulqi(b.config);}
function tokenize(b){b.instance.token={id:'tkn_test_token'};b.instance.culqi();}
test('Culqi abre checkout, genera dispositivo y envía token con CSRF; 200 refresca',async()=>{
 const b=boot();await open(b);assert.equal(b.instance.opened,true);assert.deepEqual(b.scripts,['https://3ds.culqi.com','https://js.culqi.com/checkout-js']);assert.equal(b.threeDS.resetCalls,1);assert.equal(b.instance.config.settings.amount,15000);tokenize(b);await tick();
 assert.equal(b.calls.length,1);assert.equal(b.calls[0].url,b.config.checkout.charge_url);assert.equal(b.calls[0].options.headers['X-CSRF-TOKEN'],'csrf');assert.deepEqual(JSON.parse(b.calls[0].options.body),{attempt_id:42,token_id:'tkn_test_token',device_fingerprint_id:'device-1'});assert.deepEqual(b.done,[true]);
});
test('Culqi 202 inicia 3DS y reenvía el mismo token y dispositivo al recibir origen propio',async()=>{
 const b=boot([{status:202,data:{data:{action:'3ds'}}},{status:200,data:{data:{status:'paid'}}}]);await open(b);tokenize(b);await tick();await tick();assert.deepEqual(b.threeDS.auth,['tkn_test_token']);
 b.listeners.message?.({origin:'https://evil.example',data:{parameters3DS:{eci:'bad'}}});await tick();assert.equal(b.calls.length,1);
 const auth={eci:'05',xid:'x',cavv:'c',protocolVersion:'2.1.0',directoryServerTransactionId:'ds'};b.listeners.message?.({origin:'https://shop.example',data:{parameters3DS:auth}});await tick();await tick();await tick();
 assert.equal(b.calls.length,2);assert.deepEqual(JSON.parse(b.calls[1].options.body),{attempt_id:42,token_id:'tkn_test_token',device_fingerprint_id:'device-1',authentication_3ds:auth});assert.deepEqual(b.done,[true]);assert.equal(b.listeners.message,undefined);
});
test('402 informa y habilita un nuevo intento; 503 refresca sin reintento',async()=>{
 const declined=boot([{status:402,data:{message:'Tarjeta rechazada',reason:'card_declined'}}]);await open(declined);tokenize(declined);await tick();assert.ok(declined.messages.includes('Tarjeta rechazada'));assert.deepEqual(declined.retry,[true]);
 const unknown=boot([{status:503,data:{message:'Resultado incierto',reason:'unknown_result'}}]);await open(unknown);tokenize(unknown);await tick();assert.ok(unknown.messages.includes('Resultado incierto'));assert.deepEqual(unknown.done,[true]);assert.deepEqual(unknown.retry,[]);
});
test('al abrir se notifica; token y retorno 3DS notifican el inicio de cada cargo',async()=>{
 const b=boot([{status:202,data:{data:{action:'3ds'}}},{status:200,data:{data:{status:'paid'}}}]);await open(b);
 assert.deepEqual(b.opened,[true]);assert.deepEqual(b.charging,[]);tokenize(b);await tick();await tick();assert.deepEqual(b.charging,[true]);
 b.listeners.message?.({origin:'https://shop.example',data:{parameters3DS:{eci:'05'}}});await tick();await tick();assert.deepEqual(b.charging,[true,true]);
});
test('la espera es una sola pantalla: avisa la verificación del banco y no usa el fondo de carga de Culqi',async()=>{
 const b=boot([{status:202,data:{data:{action:'3ds'}}},{status:200,data:{data:{status:'paid'}}}]),pasos=[];
 b.config.onCharging=bancoYaVerifico=>pasos.push('cobro:'+bancoYaVerifico);b.config.onBankCheck=()=>pasos.push('banco');
 await open(b);tokenize(b);await tick();await tick();assert.deepEqual(pasos,['cobro:false','banco']);
 assert.equal(b.threeDS.options.showLoading,false);assert.equal(b.threeDS.options.showModal,true);
 b.listeners.message?.({origin:'https://shop.example',data:{parameters3DS:{eci:'05'}}});await tick();await tick();assert.deepEqual(pasos,['cobro:false','banco','cobro:true']);
});
test('fallo de red tiene resultado desconocido y no habilita reintento',async()=>{
 const b=boot([{error:'offline'}]);await open(b);tokenize(b);await tick();
 assert.deepEqual(b.done,[true]);assert.deepEqual(b.retry,[]);assert.match(b.messages.at(-1),/No se pudo confirmar el resultado/);
});
