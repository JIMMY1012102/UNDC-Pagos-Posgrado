Archivado el 2026-12-17: la UNDC eligió Culqi. La versión con Pay-me está en la rama `payme`.

# Requisitos a solicitar a Pay-me (Alignet)

Lista cerrada para la reunión con Alignet. Este documento no contiene datos de Alignet: todo lo que no consta en el repositorio se plantea como **pregunta**. Estado actual: sin contrato ni credenciales autorizadas para UNDC; `PAYME_ENABLED=false` y `UnavailablePaymentGateway` por defecto.

## a) Lo que ya tenemos

| Pieza | Dónde | Estado |
|---|---|---|
| Contrato de pasarela independiente del proveedor | `app/Modules/Pagos/Contracts/PaymentGateway.php` (`createSession`, `queryStatus`, `parseNotification`) | Listo; falta el adaptador Pay-me |
| Inicio de pago idempotente | Núcleo de Pagos; `OrderPaymentGuard` serializa el inicio sobre el pedido | Listo |
| Verificación servidor-servidor | `VerifyPaymentService`: única autoridad para `verified_at` / `verification_source` | Listo; la notificación solo dispara la consulta |
| Conciliación de intentos | `ReconcilePaymentAttemptsService`, cada 10 minutos; lo no resuelto queda incierto | Listo |
| Constancia de pago | `PaymentReceiptController` y vista `modules/pagos/constancia` | Lista |
| Pedido con código, importes en centavos, vencimiento de 24 h | Módulo Pedidos | Listo |
| Datos de facturación (dirección y teléfono) en la instantánea del pedido | Exigidos con `PAYME_ENABLED=true` | Listo; longitudes provisionales |

Pendiente que depende de Alignet: adaptador real en `app/Integrations/Payme/`, checkout del frontend y página de retorno.

## b) Lo que debemos pedir

| # | Tema | Pregunta concreta |
|---|---|---|
| 1 | Credenciales y sandbox | ¿Cómo se obtienen las credenciales de integración y de producción? ¿Hay ambiente sandbox con tarjetas/billeteras de prueba? |
| 2 | Documentación técnica oficial | ¿Cuál es la documentación vigente (API, SDK o formulario embebido) y su versión? |
| 3 | Firma / hash | ¿Qué método de firma o hash protege solicitudes y respuestas? ¿Qué campos se firman y cómo se rota la clave? |
| 4 | Notificación (IPN/webhook) | ¿Formato, método HTTP, cabeceras y campos de la notificación? ¿Cómo se autentica? ¿Política de reintentos? |
| 5 | IPs de origen | ¿Desde qué IPs o rangos se envían las notificaciones? ¿Cambian y cómo se avisa? |
| 6 | URL de retorno | ¿Qué parámetros recibe el navegador al volver? (Para nosotros el retorno nunca confirma un pago.) |
| 7 | Consulta de estado | ¿Existe API servidor-servidor para consultar una transacción por referencia? ¿Lista completa de estados y su significado (incluido `EXTORNADO`)? |
| 8 | Reembolsos / anulaciones | ¿Se hacen por API o por consola? ¿Plazos y estados resultantes? |
| 9 | Medios de pago | ¿Qué medios incluye el contrato (tarjetas, billeteras, QR)? ¿Requisitos de cada uno? |
| 10 | Comisiones | ¿Comisión por medio de pago y quién la asume? |
| 11 | Tiempos de abono | ¿Plazo de liquidación a la cuenta de la UNDC y reporte de liquidación disponible? |
| 12 | Certificación / pase a producción | ¿Pruebas obligatorias, checklist de certificación y plazo estimado? |
| 13 | Límites de campos | ¿Longitudes máximas de dirección (`line_1`), ciudad (`city`) y región (`state`), y formato del teléfono? |
| 14 | Expiración de sesión | ¿Cuánto dura una sesión de pago? ¿Puede alinearse con el vencimiento de 24 h del pedido? |
| 15 | Idempotencia | ¿Qué ocurre si se crea dos veces una sesión con la misma referencia de comercio? |

## c) Lo que debemos entregarles

- Se requiere una URL pública **HTTPS** de notificación. La preproducción `https://market.undc.edu.pe` tiene HTTPS con certificado válido. Gustavo verificó con `curl -I https://market.undc.edu.pe` el 06/12/2026 HSTS y cookies `secure`. En local, `SESSION_SECURE_COOKIE=false` porque se usa `http://127.0.0.1`; en preproducción y producción debe ser `true` (y desde T079 `config/session.php` lo usa por defecto con `APP_ENV=production`). Esto no significa que el endpoint de notificación esté implementado ni que Pay-me esté habilitado.
- URL pública **HTTPS** de retorno.
- RUC de la UNDC y razón social.
- Datos del comercio: nombre comercial, contacto técnico y administrativo, cuenta de abono (a cargo de Tesorería).
- Otros que Alignet exija: **por confirmar** en la reunión.

## d) Riesgos y dudas abiertas

- **HTTPS:** preproducción verificada con certificado válido; confirmar HTTPS en producción antes de publicar las URL de notificación y retorno.
- **Intentos abandonados en `initiated`:** definir plazo y reintentos; cerrar solo tras consulta servidor-servidor.
- **`EXTORNADO` con pedido pagado:** definir con Tesorería; no revertir automáticamente.
- **Datos oficiales:** Fernando verificó en la base local que el concepto demo tiene `esta_publicado=0` y no se muestra en el catálogo; se retirará. Confirmar el catálogo oficial antes de habilitar cobros.
- **Privacidad:** no registrar dirección ni teléfono en logs; confirmar qué datos personales exige Alignet.
- **Responsable del contrato** y aprobación institucional para habilitar `PAYME_ENABLED=true`: por definir.
