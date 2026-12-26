| Pantalla (ruta) | Vista | Módulo | JS | Endpoints API que usa |
|---|---|---|---|---|
| / | paginas.inicio | — | undc-hero.js, undc-assistant.js | GET /api/v1/asistente/preguntas, POST /api/v1/asistente/mensajes |
| /tienda | paginas.inicio (o redirige a /tienda/catalogo) | Catalogo | undc-tienda.js | — |
| /tienda/catalogo | modules.catalogo.catalogo | Catalogo | undc-tienda.js, undc-market-home.js, undc-store-motion.js, undc-assistant.js | GET /api/v1/tienda/catalogo, GET /api/v1/tienda/catalogo/oficinas, POST /api/v1/tienda/carritos, GET /api/v1/tienda/carritos/actual, POST /api/v1/tienda/carritos/actual/items, DELETE /api/v1/tienda/carritos/actual/items/{idFilaCarrito}, GET /api/v1/acceso/estado, GET /api/v1/asistente/preguntas, POST /api/v1/asistente/mensajes |
| /tienda/carrito | modules.pedidos.cart | Pedidos | undc-tienda.js, undc-orders.js, undc-assistant.js | GET /api/v1/tienda/carritos/actual, POST /api/v1/tienda/carritos/actual/items, DELETE /api/v1/tienda/carritos/actual/items/{idFilaCarrito}, GET /api/v1/acceso/estado, GET/PUT /api/v1/acceso/perfil, GET /api/v1/tienda/precompra/resumen, POST /api/v1/tienda/precompra/vincular-carrito, POST /api/v1/tienda/pedidos/cotizar, POST /api/v1/tienda/pedidos |
| /tienda/mis-pedidos | modules.pedidos.orders | Pedidos | undc-orders.js, undc-tienda.js | GET /api/v1/tienda/pedidos, GET /api/v1/tienda/pedidos/{codigoPedido}, POST /api/v1/tienda/pedidos/{codigoPedido}/modificar, POST /api/v1/tienda/pedidos/{codigoPedido}/pago (con Culqi habilitada), POST /api/v1/tienda/pedidos/{codigoPedido}/pago/culqi/cargo (recibe token y crea el cargo en el servidor) |
| /tienda/login | modules.usuarios.login | Usuarios | undc-tienda.js | GET /auth/google/redirect (enlace) |
| /tienda/registro | modules.usuarios.register | Usuarios | undc-tienda.js | — (formulario POST /tienda/registro) |
| /tienda/perfil | modules.usuarios.profile | Usuarios | undc-tienda.js | GET/PUT /api/v1/acceso/perfil |
| /tienda/olvide-contrasena (GET/POST) y /tienda/restablecer-contrasena/{token} (GET/POST) — APAGADAS por MARKET_ACCOUNT_MAIL_ENABLED=false (404) | usuarios.password | Usuarios | — | — (formularios; throttle olvide-contrasena) |
| /tienda/verificar-correo, /tienda/verificar-correo/{id}/{hash}, POST /tienda/verificar-correo/reenviar — APAGADAS por MARKET_ACCOUNT_MAIL_ENABLED=false (404, también para invitados) | usuarios.verification | Usuarios | — | — (throttle verificar-correo / reenviar-verificacion) |
| /tienda/accesibilidad | paginas.accesibilidad | — | — | — |

## Contrato de OTIA

- `GET /api/v1/asistente/preguntas` entrega en `data` el nodo del menú. Sin `nodo` devuelve la raíz; con `?nodo={id}` devuelve ese nodo. Cada nodo incluye `id`, `etiqueta`, `respuesta`, `hijos` y metadatos de navegación; las referencias de `hijos` contienen `id` y `etiqueta`. El árbol de `docs/OTIA_MENU.json` permite llegar a una respuesta en un máximo de tres toques.
- `POST /api/v1/asistente/mensajes` con `faq_id` devuelve `data.answer` y `data.nodo` desde la guía, sin llamar a Gemini. El texto libre se procesa con Gemini; si el proveedor no está disponible, la respuesta de respaldo incluye `data.menu` con los temas de la raíz.
- Por tanto, `data.menu` corresponde al respaldo de texto libre, no al contrato de respuesta del GET.
