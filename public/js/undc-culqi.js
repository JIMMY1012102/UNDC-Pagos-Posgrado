(() => {
'use strict';
const loaded=new Map();
function loadAsset(url){
 if(!loaded.has(url))loaded.set(url,new Promise((resolve,reject)=>{
  const script=document.createElement('script');script.src=url;script.async=true;
  script.onload=resolve;script.onerror=()=>{loaded.delete(url);script.remove();reject(new Error('No se pudo cargar el formulario de pago.'));};document.head.append(script);
 }));
 return loaded.get(url);
}
function api(path,body){
 return fetch(path,{method:'POST',credentials:'same-origin',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify(body)});
}
window.payWithCulqi=async function({code,attemptId,checkout,onDone,onMessage,onRetry,onOpen,onCharging}){
 let checkoutInstance,deviceId=null,tokenId=null,finished=false,authenticating=false;
 const message=text=>onMessage?.(text);
 const retry=text=>{finished=true;window.removeEventListener('message',handle3DSMessage);message(text);onRetry?.();};
 const refresh=()=>{if(finished)return;finished=true;window.removeEventListener('message',handle3DSMessage);onDone?.();};
 async function charge(authentication3ds){
  onCharging?.();
  const payload={attempt_id:attemptId,token_id:tokenId,...(deviceId?{device_fingerprint_id:deviceId}:{}),...(authentication3ds?{authentication_3ds:authentication3ds}:{})};
  let response,data;
  try{response=await api(checkout.charge_url,payload);data=await response.json();}catch(error){finished=true;window.removeEventListener('message',handle3DSMessage);message('No se pudo confirmar el resultado. Revisa el estado del pedido antes de volver a pagar.');onDone?.();return;}
  if(response.status===200){refresh();return;}
  if(response.status===202&&data.data?.action==='3ds'&&!authentication3ds){
   if(authenticating)return;authenticating=true;
   const threeDS=window.Culqi3DS;
   if(!threeDS){retry('No se pudo iniciar la verificación del banco.');return;}
   threeDS.settings={charge:{totalAmount:checkout.amount,returnUrl:location.href,currency:checkout.currency},card:{email:checkout.client.email}};
   threeDS.options={showModal:true,showLoading:true};
   window.addEventListener('message',handle3DSMessage);
   try{await threeDS.initAuthentication(tokenId);}catch(error){retry('No se pudo completar la verificación del banco.');}
   return;
  }
  if(response.status===402){retry(data.message||'El pago fue rechazado. Puedes probar con otro medio de pago.');return;}
  if(response.status===503||data.reason==='unknown_result'){
   finished=true;window.removeEventListener('message',handle3DSMessage);message(data.message||'No pudimos confirmar el resultado. Verifica el estado del pedido antes de intentar otro pago.');onDone?.();return;
  }
  if([404,409,422].includes(response.status)){message(data.message||'No se pudo procesar el pago. Actualizando el pedido…');refresh();return;}
  retry(data.message||'No se pudo procesar el pago. Revisa el estado del pedido antes de reintentar.');
 }
 function handle3DSMessage(event){
  if(event.origin!==location.origin||finished)return;
  const result=event.data;
  if(result?.parameters3DS){window.removeEventListener('message',handle3DSMessage);charge(result.parameters3DS);}
  else if(result?.error){retry(result.error.user_message||result.error.message||'No se pudo verificar la tarjeta con el banco.');}
 }
 try{
  await loadAsset(checkout.three_ds_script);await loadAsset(checkout.checkout_script);
  const threeDS=window.Culqi3DS;threeDS.reset();threeDS.publicKey=checkout.public_key;
  try{deviceId=await threeDS.generateDevice();}catch(error){deviceId=null;}
  checkoutInstance=new window.CulqiCheckout(checkout.public_key,{settings:{title:checkout.title,currency:checkout.currency,amount:checkout.amount},client:checkout.client,options:{lang:'auto',installments:false,modal:true,paymentMethods:checkout.payment_methods,paymentMethodsSort:Object.keys(checkout.payment_methods)},appearance:{menuType:'sidebar'}});
  checkoutInstance.culqi=()=>{
   const token=checkoutInstance.token||window.Culqi?.token,error=checkoutInstance.error||window.Culqi?.error;
   if(token){tokenId=token.id;checkoutInstance.close?.();charge();}
   else if(error){message(error.user_message||'No se pudo generar el pago. Revisa los datos e inténtalo de nuevo.');}
  };
  checkoutInstance.open();onOpen?.();message('Completa el formulario seguro de Culqi.');
 }catch(error){retry(error.message||'No se pudo abrir Culqi. Inténtalo de nuevo.');}
};
})();
