/*
 * Pantalla fija «Estamos confirmando tu pago», con el pingüino.
 * Se muestra desde que el comprador termina el formulario de Culqi hasta saber el resultado.
 * Solo informa: no cobra ni decide si el pedido está pagado.
 * Queda por debajo de la ventana del banco (3DS), que se abre encima si pide un código.
 */
(() => {
'use strict';
const pantalla=document.getElementById('confirmandoPago');
if(!pantalla)return;
const titulo=document.getElementById('confirmandoPagoTitulo'),paso=document.getElementById('confirmandoPagoPaso');
const aviso=document.getElementById('confirmandoPagoAviso'),demora=document.getElementById('confirmandoPagoDemora');
const TITULO='Estamos confirmando tu pago',AVISO='Puede tardar unos segundos. No cierres esta página ni vuelvas a pagar.';
const SEGUNDOS_PARA_AVISAR_DEMORA=45,MILISEGUNDOS_DE_CELEBRACION=1800;
let temporizadorDemora=null;
const bloquearResto=bloquear=>document.querySelectorAll('body > header, body > main, body > footer, body > .undc-assistant').forEach(parte=>{parte.inert=bloquear;});

function mostrar(textoDelPaso){
 paso.textContent=textoDelPaso;
 if(!pantalla.hidden)return;
 document.body.append(pantalla); // fuera de <main>, que queda bloqueado mientras tanto
 pantalla.dataset.estado='esperando';titulo.textContent=TITULO;aviso.textContent=AVISO;demora.hidden=true;
 pantalla.hidden=false;bloquearResto(true);document.documentElement.classList.add('confirmando-pago-abierto');
 pantalla.focus({preventScroll:true});
 temporizadorDemora=setTimeout(()=>{demora.hidden=false;},SEGUNDOS_PARA_AVISAR_DEMORA*1000);
}
function ocultar(){
 clearTimeout(temporizadorDemora);
 if(pantalla.hidden)return;
 pantalla.hidden=true;bloquearResto(false);document.documentElement.classList.remove('confirmando-pago-abierto');
}
async function celebrar(){
 if(pantalla.hidden)return;
 clearTimeout(temporizadorDemora);demora.hidden=true;
 pantalla.dataset.estado='aprobado';titulo.textContent='¡Pago aprobado!';paso.textContent='Tu pedido ya está pagado.';aviso.textContent='Ahora verás el detalle y tu constancia.';
 await new Promise(resolve=>setTimeout(resolve,MILISEGUNDOS_DE_CELEBRACION));
}
window.pantallaConfirmandoPago={mostrar,ocultar,celebrar};
})();
