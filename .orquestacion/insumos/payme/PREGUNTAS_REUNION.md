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

1. ¿Cuál es la comisión por transacción (porcentaje y monto fijo) para tarjeta, Yape/QR y PagoEfectivo?
2. ¿Hay costo de afiliación, mensualidad o mínimo de transacciones?
3. ¿En cuántos días se abona a la cuenta de la universidad? ¿Debe ser una cuenta de un banco en particular?
4. Requisitos para una **universidad pública**: ¿ficha RUC, vigencia de poder, quién firma el contrato?
5. ¿Qué medios de pago incluye el contrato?
6. ¿Cómo se manejan devoluciones y contracargos? ¿Quién asume el costo?

## 4. Preguntas técnicas

1. ¿Cómo y cuándo nos entregan las credenciales de sandbox (`client_id`, `client_secret`, `merchant_code`)?
2. ¿Dónde se obtiene la **llave pública** para validar las notificaciones, por ambiente?
3. ¿Desde qué **IPs** llegan las notificaciones? ¿Cuántos reintentos y en qué ventana de tiempo?
4. La consulta exige `transaction_id`. Si la notificación no llega, ¿cómo lo obtenemos? ¿Figura en su panel de comercio o hay reportes?
5. Los estados: la documentación menciona 9 y lista 7. ¿Cuáles son **finales**?
6. ¿El `merchant_operation_number` debe ser único para siempre? ¿Se puede reutilizar si el pago falla?
7. Confirmar formatos de billing: enviamos `line_2`, `country` = `Peru` y `country_code` = `+51`. ¿Es correcto?
8. Si la notificación llega con firma inválida, ¿basta con consultar la API y no acreditar?
9. ¿Cómo se trata un `EXTORNADO` sobre un pedido ya pagado?
10. Medios QR y PagoEfectivo: ¿hay datos de prueba en sandbox?
11. ¿Qué pruebas o evidencias piden para **certificar** y pasar a producción?

## 5. Pendientes de la UNDC (no de Pay-me)

- **Ficha RUC** en PDF (descargar de SUNAT). RUC 20491363402, Universidad Nacional de Cañete (ya figura en el pie de la web).
- Cuenta bancaria a nombre de la universidad (Tesorería).
- Persona responsable de la integración (nombre y contacto).
- Volumen real de pagos (Tesorería).
