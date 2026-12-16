# Reunión con Pay-me (Giancarlo): hoja de preparación

Fecha de preparación: 2026-12-15. Tienda: UNDC Market, Escuela de Posgrado (`market.undc.edu.pe`).

## 1. Lo que ya tenemos listo

- Integración con **Checkout Web Flex** programada y apagada hasta tener credenciales.
- Token, nonce, payload, notificación firmada (SHA512withRSA) y API de Consulta implementados según la documentación pública.
- Corregido el 15/12: `audience` con barra final, nonce en `auth.../nonce` con sus 4 campos.
- Web con HTTPS válido.
- El pago se confirma solo desde el servidor (notificación + consulta), nunca por la redirección del navegador.

## 2. Datos que nos pidieron

| Dato | Respuesta |
|---|---|
| Ticket promedio | Estimado **S/ 350 a 450** (aún no hay historial de pagos en línea; el pago más frecuente sería la pensión: S/ 400 maestría, S/ 600 doctorado) |
| Volumen mensual | **Pendiente de Tesorería** (pedido enviado). Estimado: estudiantes activos + 10 a 20 % por trámites |
| Rango de precios | De S/ 5 a S/ 1 000 |

## 3. Preguntas comerciales

> Debajo de cada pregunta, «Lo que tenemos» resume lo que ya sabemos. En **Respuesta de Pay-me** se anota lo que digan en la reunión.

1. ¿Cuál es la comisión por transacción (porcentaje y monto fijo) para tarjeta, Yape/QR y PagoEfectivo?
   > 🟢 **Lo que tenemos:** Pay-me no publica sus tarifas. Como referencia del mercado peruano, Culqi, Izipay y Openpay (BBVA) cobran alrededor de **3,44 % + IGV** por pago con tarjeta nacional (dato de artículos de 2025, por confirmar).
   - 🔵 **Respuesta de Pay-me:** 
2. ¿Hay costo de afiliación, mensualidad o mínimo de transacciones?
   > 🟢 **Lo que tenemos:** el dueño cree que Pay-me **no cobra afiliación**, pero no está en la documentación ni en su web. Otras pasarelas peruanas (Culqi, Izipay, Openpay) tampoco cobran afiliación. **Solo confirmar** y preguntar si hay mensualidad.
   - 🔵 **Respuesta de Pay-me:** 
3. ¿En cuántos días se abona a la cuenta de la universidad? ¿Debe ser una cuenta de un banco en particular?
   > 🟢 **Lo que tenemos:** la documentación solo pide una **cuenta bancaria a nombre de la razón social**. La UNDC todavía no la ha indicado (Tesorería).
   - 🔵 **Respuesta de Pay-me:** 
4. Requisitos para una **universidad pública**: ¿ficha RUC, vigencia de poder, quién firma el contrato?
   > 🟢 **Lo que tenemos:** la documentación pide RUC que empiece con 20 o 10 (el nuestro, 20491363402, cumple), sitio web (market.undc.edu.pe), certificado SSL (lo tenemos), cuenta bancaria a nombre de la universidad (pendiente) y una persona para la integración (pendiente). Falta saber qué piden a una **entidad pública** y quién firma.
   - 🔵 **Respuesta de Pay-me:** 
5. ¿Qué medios de pago incluye el contrato?
   > 🟢 **Lo que tenemos:** el formulario Flex admite tarjeta, Yape, QR, transferencia bancaria, Cuotéalo y PagoEfectivo, pero solo muestra los que el comercio tenga habilitados. Nuestro sistema no limita los medios: muestra los que Pay-me habilite.
   - 🔵 **Respuesta de Pay-me:** 
6. ¿Cómo se manejan devoluciones y contracargos? ¿Quién asume el costo?
   > 🟢 **Lo que tenemos:** si llega un `EXTORNADO`, el sistema lo registra y **no** desmarca el pedido pagado de forma automática. El trámite contable lo definiría Tesorería.
   - 🔵 **Respuesta de Pay-me:** 
## 4. Preguntas técnicas

1. ¿Cómo y cuándo nos entregan las credenciales de sandbox (`client_id`, `client_secret`, `merchant_code`)?
   > 🟢 **Lo que tenemos:** el código ya las espera en la configuración del servidor. Apenas lleguen, solo hay que cargarlas y encender el pago.
   - 🔵 **Respuesta de Pay-me:** 
2. ¿Dónde se obtiene la **llave pública** para validar las notificaciones, por ambiente?
   > 🟢 **Lo que tenemos:** la página de notificaciones publica dos llaves, una para preproducción (`Publickey-6f031bb8…pem`) y otra para producción (`Publickey-4e68a306…pem`). Falta confirmar que esas son las vigentes para nuestro comercio.
   - 🔵 **Respuesta de Pay-me:** 
3. ¿Desde qué **IPs** llegan las notificaciones? ¿Cuántos reintentos y en qué ventana de tiempo?
   > 🟢 **Lo que tenemos:** la documentación dice que hay que responder HTTP 200 en menos de 10 s y que reintentan, pero no da las IPs ni cuántas veces reintentan. Nuestra dirección para recibir avisos sería `https://market.undc.edu.pe/api/v1/pagos/notificaciones/payme`.
   - 🔵 **Respuesta de Pay-me:** 
4. Si no nos llega la notificación de un pago, ¿lo podemos ver en su **panel de comercio** o pedir un **reporte**? ¿Hay alguna forma de consultar solo con nuestro número de pedido (`merchant_operation_number`)?
   > 🟢 **Lo que tenemos:** hoy el `transaction_id` solo lo obtenemos de la notificación con firma válida. Con él, el sistema consulta a Pay-me y, cada 30 minutos, vuelve a revisar los pagos sin confirmar. **Si la notificación nunca llega, no podemos consultar.** Esta es la pregunta técnica más importante. Revisado el 16/12: su API **no** permite consultar sin `transaction_id`, así que la salida tendría que ser su panel o sus reportes. Idea nuestra: guardar también el `transaction_id` que devuelve el formulario en el navegador, solo para poder consultar (la confirmación seguiría saliendo del servidor).
   - 🔵 **Respuesta de Pay-me:** 
5. Los estados: la documentación menciona 9 y lista 7. ¿Cuáles son **finales**?
   > 🟢 **Lo que tenemos:** tratamos `AUTORIZADO`, `LIQUIDADO` y `DEPOSITADO` como pagado; `DENEGADO`, `CANCELADO`, `EXPIRADO` y `EXTORNADO` como terminados sin pago; `REGISTRADO` y `PENDIENTE` como en espera. Falta confirmar si `AUTORIZADO` ya es dinero seguro.
   - 🔵 **Respuesta de Pay-me:** 
6. ¿El `merchant_operation_number` debe ser único para siempre? ¿Se puede reutilizar si el pago falla?
   > 🟢 **Lo que tenemos:** generamos un número aleatorio de **12 dígitos**, nuevo en cada intento, y no lo reutilizamos. Una página de la documentación dice «6 a 12 dígitos» y otra dice «alfanumérico».
   - 🔵 **Respuesta de Pay-me:** 
7. Confirmar formatos de billing: enviamos `line_2`, `country` = `Peru` y `country_code` = `+51`. ¿Es correcto?
   > 🟢 **Lo que tenemos:** ya lo enviamos así (corregido el 15/12). En los ejemplos de la documentación aparecen tanto `+51` como `51`.
   - 🔵 **Respuesta de Pay-me:** 
8. Si la notificación llega con firma inválida, ¿basta con consultar la API y no acreditar?
   > 🟢 **Lo que tenemos:** el aviso con firma inválida se descarta (queda en el log) y no acredita nada. El pago se confirma solo consultando a Pay-me desde el servidor, como pide la documentación.
   - 🔵 **Respuesta de Pay-me:** 
9. ¿Cómo se trata un `EXTORNADO` sobre un pedido ya pagado?
   > 🟢 **Lo que tenemos:** se registra como «devuelto» sin borrar el pago. Falta saber si Pay-me lo avisa por notificación y cómo se devuelve el dinero.
   - 🔵 **Respuesta de Pay-me:** 
10. Medios QR y PagoEfectivo: ¿hay datos de prueba en sandbox?
    > 🟢 **Lo que tenemos:** hay datos de prueba de tarjetas (Visa, Mastercard, Amex y Diners) y de Yape. No hay de QR ni de PagoEfectivo.
    - 🔵 **Respuesta de Pay-me:** 
11. ¿Qué pruebas o evidencias piden para **certificar** y pasar a producción?
    > 🟢 **Lo que tenemos:** según la documentación, como mínimo una compra aprobada, una rechazada con buen mensaje y el mismo estado en la página, el servidor y Pay-me, con evidencias de sandbox.
    - 🔵 **Respuesta de Pay-me:** 
12. ¿Qué dominios debemos permitir en la política de seguridad de la página (CSP: `connect-src`, `frame-src`, `img-src`)?
    > 🟢 **Lo que tenemos:** ya permitimos los scripts y estilos de Flex. La configuración tiene espacio para los demás dominios, pero la documentación no los dice.
    - 🔵 **Respuesta de Pay-me:** 
## 5. Pendientes de la UNDC (no de Pay-me)

- **Ficha RUC** en PDF (descargar de SUNAT). RUC 20491363402, Universidad Nacional de Cañete (ya figura en el pie de la web).
- Cuenta bancaria a nombre de la universidad (Tesorería).
- Persona responsable de la integración (nombre y contacto).
- Volumen real de pagos (Tesorería).
