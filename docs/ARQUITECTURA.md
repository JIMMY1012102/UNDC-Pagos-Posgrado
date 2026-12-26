# UNDC Market — arquitectura modular basada en DDD ligero

**Estado: implementación integrada en main; pendiente de despliegue en los entornos.** Un Laravel, una MariaDB y ocho módulos; los siete módulos con persistencia conservan sus **44 tablas** y Asistente no agrega tablas.

| Módulo real (`app/Modules/`) | Tablas | Alcance |
|---|---:|---|
| Sispagos | 6 | Seis maestros históricos de SISPAGOS (sin cambios) |
| Catalogo | 4 | Oficinas publicadas, conceptos y versiones de tarifa |
| Usuarios | 4 | Cuentas web, perfiles, identidades OAuth y beneficiarios |
| Pedidos | 5 | Carrito, líneas, órdenes y sus estados |
| Pagos | 6 | Intentos, transacciones, aplicación, registros de notificación e incidencias |
| Tesoreria | 6 | Conciliación, validación, certificados y auditoría |
| Seguridad | 13 | Roles y permisos Spatie, sesiones y soporte de Laravel |
| Asistente | 0 | API conversacional Laravel + agente FastAPI/Gemini/MCP; sin persistencia |

## Flujo actual y contratos

`Frontend → controlador del módulo → servicio del módulo → tablas propias`.

1. **Catalogo** muestra las publicaciones; usa un **adaptador de solo lectura Sispagos** que une `tienda_conceptos_catalogo` con los conceptos y oficinas maestros `tm_*`.
2. **Usuarios** conserva cuentas y perfiles; las rutas originales `/tienda/login` y `/api/v1/acceso/*` no cambian.
3. **Pedidos** mantiene carrito, precompra y pedidos pendientes con tarifas aprobadas e historial por propietario (ver [flujo de pedidos](./PEDIDOS_Y_PAGO_POSGRADO.md)); para verificar disponibilidad de un producto consume `Catalogo/Contracts/DisponibilidadConcepto`, **sin consultar directamente `tm_*`**.
4. **Pagos** integra Culqi para cobrar con tarjeta y Yape. Solo procesa cargos cuando `CULQI_ENABLED=true` y están configuradas las llaves requeridas; no ofrece efectivo, otras billeteras ni Cuotéalo.
5. **Tesoreria** tiene estructura para conciliación, validación y constancias, todavía sin un flujo funcional institucional validado.
6. **Seguridad** soporta permisos, sesiones, caché y colas sin introducir endpoints administrativos.
7. **Asistente** expone `GET /api/v1/asistente/preguntas` para navegar el menú guiado y `POST /api/v1/asistente/mensajes` para texto libre o preguntas identificadas por `faq_id`. Las rutas usan el middleware web y la protección CSRF de Laravel. El menú se sirve desde `docs/OTIA_MENU.json`, sin IA; `faq_id` responde desde esa guía y no llama a Gemini. El texto libre pasa por Gemini mediante FastAPI/MCP cuando el agente está configurado, o por el adaptador HTTP de respaldo. El servidor MCP consulta el catálogo solo mediante la API pública de Catalogo; no accede directamente a tablas de otros módulos.

Las vistas de módulos están agrupadas en `resources/views/modules/asistente`, `catalogo`, `pedidos`, `pagos` y `usuarios`. Las antiguas carpetas `acceso` y `tienda` ya no existen; no son módulos de backend.

## Regla de datos

- Una única base `tesoreria_dev` con las 44 tablas actuales de los módulos con persistencia. Asistente no agrega tablas.
- Cada módulo administra las tablas asignadas; evitar escrituras directas desde otros módulos.
- **No alterar ninguna de las seis `tm_*`**. Los módulos nuevos que necesiten información de SISPAGOS deben consumir las capacidades públicas del adaptador correspondiente; Asistente no accede a esas tablas.
- No mover, renombrar ni volver a ejecutar migraciones Laravel ya instaladas. Sus nombres están registrados en la tabla `migrations`.
- Mantener las FK físicas que garantizan integridad relacional. Contratos de servicio no sustituyen relaciones SQL.
- Las 24 tablas de negocio usan `tienda_*`; se conserva el historial original y se agrega una migración de renombrado de las 23 originales y otra para `tienda_categorias`. [Equivalencias y despliegue coordinado](./NOMBRES_TABLAS_ESPANOL.md).
- Para funcionalidades futuras, agregar servicios y migraciones nuevas de forma incremental, no reestructurar todo.

## Asistente y evolución

El módulo Asistente es stateless: no guarda conversaciones ni agrega tablas. Su código Laravel y Python se agrupa en `app/Modules/Asistente/`; FastAPI se ejecuta como proceso independiente. Laravel conserva la validación, los límites de frecuencia y las rutas públicas. El menú del GET entrega en `data` un nodo con sus referencias `hijos`; el parámetro `?nodo={id}` permite recorrerlo. Un `faq_id` en POST devuelve la respuesta de la guía y su nodo sin invocar Gemini. El texto libre usa Gemini mediante FastAPI/MCP cuando está configurado, o el adaptador HTTP existente; cuando el proveedor no responde, se entrega una respuesta de respaldo con `data.menu` (temas raíz). La cadena de modelos usa `GEMINI_MODEL`, `GEMINI_FALLBACK_MODELS` y la variable singular heredada `GEMINI_FALLBACK_MODEL`. Las herramientas MCP iniciales son de solo lectura y llaman a `GET /api/v1/tienda/catalogo/oficinas` y `GET /api/v1/tienda/catalogo?office_id=N`. No acceden a MariaDB ni a `tm_*`, ni crean pedidos o procesan pagos. El servicio Python requiere `fastapi`, `uvicorn`, `google-genai`, `mcp` y `httpx`, aislados en su propio entorno virtual; no se agregan dependencias Composer. El proceso interno debe escuchar en loopback y exigir el token compartido `ASSISTANT_AGENT_TOKEN`. Por ahora Gemini usa la clave del dueño; el cambio a una clave institucional con facturación configurada queda pendiente para el cierre final. No se documentan ni versionan claves.

Para la Fase 2, cualquier herramienta `consultar_tarifa` deberá reutilizar `Catalogo/Services/CalcularPrecioOficialConcepto`, de modo que presente exactamente la misma cotización que Pedidos. No debe consultar `tm_*` ni duplicar reglas de precios.

## Pruebas y despliegue

La CI de GitHub Actions usa PHP/Laravel, SQLite para pruebas unitarias, **MariaDB 10.11 efímera** con seis tablas SISPAGOS ficticias y migraciones reales, y pruebas de navegador. El test MariaDB comprueba **44 tablas**, 13 FK a maestros históricos y que la firma del DDL original `tm_*` no cambie. Nunca se conecta a la instancia personal de pruebas anterior ni a datos reales institucionales.

Antes del merge o del despliegue del dueño con Dokploy en pre-producción, revisar pruebas, documentos, aprobación OTI/Tesorería y el estado real de la rama. No declarar pagos ni validaciones operativas.

[Mapa general de 44 tablas y 8 módulos](./modelo-datos/00_MAPA_GENERAL_44_TABLAS.md) · [Diagramas específicos](./modelo-datos/README.md).

## Convenciones de nombres y textos

- Clases: en español, y el nombre dice directo qué hacen (T175):
  - si hace un trabajo, verbo + objeto exacto: `CrearCargoEnCulqi`, `MarcarPedidoPagado`; sin verbos vagos (administrar, procesar, gestionar);
  - si atiende peticiones HTTP, termina en `Controller`: `CrearCargoEnCulqiController`;
  - si es un dato, estado, error o contrato, se nombra como cosa: `EstadoIntentoPago`, `PasarelaPago`;
  - sin los sufijos `Service`, `Query` ni `Provider`; se conservan los nombres que exige Laravel (`AppServiceProvider`).
- La lista «nombre anterior → nombre actual → qué hace» está en [GLOSARIO_NOMBRES.md](GLOSARIO_NOMBRES.md).
- Funciones: en español, verbo + de qué se trata: `crearCargo`, `vencerPedidosCaducados` (T182). Las que responden sí o no se leen como pregunta: `sePuedeModificar`, `tienePagoSinResolver`, `esEstadoFinal`. Se conservan los nombres que exigen PHP y Laravel (`__construct`, `__invoke`, `handle`, `register`, `boot`, `casts`).
- Funciones de JavaScript: la misma regla (T186): `iniciarPagoDelPedido`, `mostrarCarrito`. Lo técnico y corto queda en inglés: `api`, `toast`, `parse`.
- Variables del backend: en español lo que es del negocio (`$pedido`, `$idUsuario`, `$intentoPago`); en inglés lo técnico y corto (`$request`, `$query`, `$token`, `$e`). Los objetos que entrega Laravel llevan el nombre de su clase: `$this->marcarPedidoPagado` (T187).
- Variables, claves del JSON y códigos de resultado: todavía en inglés.
- Tablas, columnas, rutas URL y textos de interfaz: en español. La tienda se mantiene solo en español.
- Lo que ya existe solo se renombra con una tarea aprobada por el dueño.
