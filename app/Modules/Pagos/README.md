# Pagos

Propietario de seis tablas: `tienda_intentos_pago`, `tienda_transacciones_pago`, `tienda_pagos_aplicados_pedidos`, `tienda_eventos_notificacion_pago`, `tienda_incidencias_pago`, `tienda_reembolsos`.

La base está preparada para intentos, verificaciones, incidencias y reembolsos, **no significa que Pay-me o cobros reales estén habilitados**. No exponer rutas hasta completar la integración autorizada y las verificaciones servidor-servidor.


## Núcleo de estados y aplicación (Fase 1)

- `AttemptStatus` distingue intentos abiertos de los terminales conocidos. Un estado desconocido nunca se considera terminal.
- Cada adaptador de proveedor traduce sus estados a `TransactionStatus`; un valor no reconocido llega como `uncertain` y nunca habilita la aplicación. El núcleo no contiene nombres de estados del proveedor.
- `ApplyVerifiedPaymentService` bloquea transacción y pedido dentro de una transacción DB. Exige estado autorizable, referencia externa, fuente de verificación servidor-servidor y la columna física `verificado_en`; la fuente se almacena en `fuente_verificacion`; compara monto en centavos y moneda; inserta una sola aplicación por pedido y solo entonces establece `pagado_en` y `estado=paid`.
- Repeticiones de la misma transacción son idempotentes. Un segundo cobro verificado, un importe/moneda distinto o un pago de un pedido vencido se registra como incidencia abierta para Tesorería, sin marcar pagado.
- `OrderService::expireDue()` omite pedidos con intentos/transacciones no terminales o con pago aplicado. Los estados desconocidos se conservan como pendientes de resolución.
- Esto es lógica de dominio y pruebas; no habilita Pay-me, callbacks, rutas públicas ni cobros reales. `PAYME_ENABLED=false` permanece como valor predeterminado.


## Pendientes obligatorios antes de habilitar cobros

- **Intentos abandonados `initiated` (Fase 3):** definir cuándo reconciliarlos y cuándo cerrarlos. Consultar Pay-me servidor-servidor antes de marcar un intento terminal; el timeout por sí solo no demuestra ausencia de cargo. Si sigue incierto, no liberar el pedido para vencimiento ni iniciar otro cobro.
- **`EXTORNADO` sobre pedido pagado:** definir tratamiento contable/operativo con Tesorería, estado del pedido, historial, conciliación y eventual reembolso. No desmarcar `paid` ni borrar la aplicación automáticamente.
- **Escritura de evidencia:** solo el manejador de verificación servidor-servidor podrá persistir `verificado_en` y `fuente_verificacion`. La Fase 3 debe encapsular esta escritura y probar que callbacks de navegador, formularios y procesos no verificadores no pueden establecerla.

## Conector Pay-me Flex (T100, apagado por defecto)

- Se activa con `PAYME_ENABLED=true` + `PAYME_CLIENT_ID`, `PAYME_CLIENT_SECRET`, `PAYME_MERCHANT_CODE`, `PAYME_PUBLIC_KEY_PATH` (PEM del ambiente). Si falta algo, sigue apagado.
- Sandbox: `PAYME_ENV=preprod`, pegar credenciales y PEM, registrar `https://<dominio>/api/v1/pagos/notificaciones/payme` como `callback_url`, `php artisan config:cache` y probar con las tarjetas de prueba.
- Opcionales: `PAYME_METHODS`, `PAYME_API_VERSION`, `PAYME_TIMEOUT`, `PAYME_NONCE_BODY`, `PAYME_CSP_{CONNECT,FRAME,IMG}_SRC` y `PAYME_DEFAULT_*` (teléfono/dirección cuando el comprador no los registró).
- El pedido solo se paga tras consultar a Pay-me. El `transaction_id` llega en la notificación firmada: sin `callback_url` el pedido queda pendiente.
- Un formulario cerrado sin pagar deja el intento `initiated` (se puede reabrir el pago, pero no modificar el pedido): falta decidir cuándo cerrarlo.
- Validar en sandbox: monto/moneda en la Consulta (si no vienen en centavos queda incierto) y que se acepte reabrir el mismo número de operación.

Preguntas abiertas para equipo.integraciones@pay-me.com: 1) método de `/token` y body de `/nonce`; 2) formato de `merchant_operation_number`;
3) vigencia del nonce; 4) estados finales por método; 5) dominios para CSP; 6) IPs y reintentos del webhook;
7) headers de `POST /charges`; 8) PagoEfectivo en Flex; 9) formato de `country`/`country_code`.
