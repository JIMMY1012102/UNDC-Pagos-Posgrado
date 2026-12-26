# Pedidos y revisión de pago de Posgrado

## Alcance implementado
Carrito identificado → revisión de tarifas aprobadas → confirmación explícita → pedido pendiente → Mis pedidos y detalle con historial. El código UNDC identifica el pedido, no es una autorización de pago. Generar el pedido o pagar un concepto no inicia automáticamente el trámite académico.

Se reutilizan `tienda_pedidos`, `tienda_detalles_pedido`, `tienda_historial_estados_pedido` y las tablas de carrito existentes. La migración `2026_11_16_000001` añade restricciones de unicidad e índice de vencimiento. No modifica `tm_*`.

- Catalogo cotiza leyendo los importes oficiales publicados mediante el adaptador Sispagos. Si existe una versión PEN aprobada y vigente en `tienda_versiones_tarifas`, la aplica; si no existe, utiliza el importe oficial de `tm_conceptos.costo`, confirmado como fuente institucional del catálogo. No exige registrar una segunda aprobación para ese precio. Bloquea versiones aprobadas ambiguas e importes inválidos o no positivos. Nunca usa montos del navegador. Conceptos que requieren elegibilidad siguen bloqueados hasta implementar esa validación.
- Pedidos autentica y filtra por propietario; no consulta directamente las tablas históricas. Guarda una instantánea del comprador, conceptos, cantidades e importes calculados en centavos. No admite beneficiarios distintos al comprador en esta etapa.
- Generar el pedido convierte el carrito. Una transacción y bloqueo de ese carrito serializan reintentos: el mismo carrito devuelve el mismo pedido, aunque el perfil o las tarifas cambien después.
- Vencimiento inicial: 24 horas. Se materializa el estado `expired` al consultar el pedido o su página de historial; un cambio condicional registra la transición una sola vez. `market:expire` materializa vencimientos cada cinco minutos mediante el scheduler de Laravel; requiere cron en el servidor. No se expira un pedido ya pagado.
- Mis pedidos muestra 10 pedidos por página. Carga líneas, historial y bloqueos de pago por lote, sin consultar el detalle por pedido. Los detalles y cotizaciones se sirven con `Cache-Control: no-store`.

## Rutas
- El carrito activo vinculado permite agregar y quitar conceptos mediante las mismas rutas de carrito, usando la sesión del propietario sin token anónimo. Un token consumido no vuelve a ser válido. Se conserva el límite de 20 unidades y el bloqueo transaccional; carritos vencidos o convertidos no se editan.
- `POST /api/v1/tienda/pedidos/cotizar`: `{cart_id}`; valida carrito activo propio y cotiza.
- `POST /api/v1/tienda/pedidos`: `{cart_id}`; vuelve a verificar tarifas y perfil dentro de la transacción.
- `GET /api/v1/tienda/pedidos?page=1`: historial del propietario.
- `GET /api/v1/tienda/pedidos/{codigoPedido}`: detalle, estado, vencimiento e historial del propietario.
- `GET /tienda/mis-pedidos`: pantalla autenticada.
Todas las API requieren sesión y tienen límite de peticiones; escrituras sujetas al middleware web/CSRF existente.

## Pago con Culqi
El flujo de Culqi está implementado para pagos con tarjeta y Yape desde `/tienda/mis-pedidos`, mediante el botón **Pagar con Culqi**. El formulario de Culqi recibe los datos de la tarjeta y entrega un token al navegador; este lo envía al servidor, que crea el cargo con la llave privada. Si el banco lo solicita, se completa la verificación 3DS y el servidor confirma el cargo antes de marcar el pedido como pagado. Volver a la tienda no acredita un pago.

La integración se habilita con `CULQI_ENABLED=true` y las llaves pública y privada válidas; por defecto queda deshabilitada. `CULQI_TIMEOUT` controla el tiempo límite de comunicación y `CULQI_TITLE` el título del formulario. No están disponibles el pago en efectivo, otras billeteras ni Cuotéalo. La verificación del pago y su aplicación única siguen siendo responsabilidad del servidor.

Los importes publicados en el catálogo son oficiales, según confirmación del responsable del proyecto. Este flujo los utiliza sin insertar aprobaciones ni modificar los maestros. Generar el pedido conserva el estado pendiente de pago y no habilita la pasarela. Mis pedidos y el detalle comparten el diseño del carrito y la revisión; el pedido generado abre su detalle en la misma página, con código, conceptos, total, vencimiento e historial.

## Validación
Pruebas HTTP nuevas: importe adulterado, precio legado distinto, tarifas faltantes/ambiguas, perfil incompleto, elegibilidad pendiente, publicación retirada, carrito vencido, aislamiento de usuarios, reintentos, instantáneas y vencimiento sin marcar pagado. Pruebas JavaScript: cotización del servidor, texto sin HTML, doble clic y bloqueo sin tarifas.

## Modificar desde el paso Pago
El propietario puede usar «Modificar pedido» mientras esté pendiente, vigente, sin confirmación y sin registros de intentos, transacciones ni pagos aplicados. `POST /api/v1/tienda/pedidos/{codigoPedido}/modificar` conserva las instantáneas del pedido anterior, lo anula con motivo y crea un carrito vinculado con sus conceptos y cantidades. La confirmación posterior vuelve a calcular importes en servidor y genera otro código de pedido. No altera pedidos pagados ni elimina historial; respeta la unicidad del carrito activo; retira carritos activos vacíos o vencidos antes de crear el reemplazo.

La operación es transaccional y los reintentos devuelven el mismo carrito mientras siga activo. Si ya hay otra selección activa con conceptos, devuelve 409 sin reemplazarla. El frontend informa la anulación antes de usar el botón. Pagos expone el bloqueo a través de `BuscarPagosDelPedido`; una futura integración deberá serializar el inicio de pago sobre el mismo pedido y comprobar que siga pendiente antes de crear una sesión bancaria.

## Consistencia y unicidad

`EstadoCobroEnLinea` identifica los precios como oficiales y los separa de la habilitación de Culqi. El catálogo informa `orderable` y su motivo; agregar al carrito utiliza la misma cotización que generar pedidos. La vinculación fusiona conceptos/beneficiarios iguales sin superar 20 unidades; ante exceso responde 422 y revierte toda la fusión. La base garantiza un carrito activo por usuario y un pedido por carrito.


## Datos del comprador
El flujo de Culqi utiliza el nombre y correo del comprador para el formulario. La integración documentada no requiere dirección ni teléfono para iniciar el pago. Los datos de la tarjeta se ingresan en el formulario de Culqi y no pasan por UNDC Market.

## Pendientes de seguridad y conciliación

- Definir el tratamiento de intentos abandonados en estado `initiated`: consultar el cargo con Culqi antes de cerrarlos y mantener el estado incierto si no se puede confirmar el resultado.
- Debe definirse con Tesorería el tratamiento de `EXTORNADO` cuando el pedido ya está pagado. No revertir automáticamente el pedido ni eliminar la aplicación sin conciliación y decisión explícita.
- Los avisos de Culqi no acreditan el pago por sí solos. Solo la verificación servidor-servidor puede escribir `verified_at` y `verification_source`; conservar esta autoridad en el núcleo de pagos.
