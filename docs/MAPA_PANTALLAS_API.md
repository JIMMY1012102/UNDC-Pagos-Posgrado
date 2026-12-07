| Pantalla (ruta) | Vista | Módulo | JS | Endpoints API que usa |
|---|---|---|---|---|
| / | paginas.inicio | — | undc-hero.js, undc-assistant.js | POST /api/v1/asistente/mensajes |
| /tienda | paginas.inicio (o redirige a /tienda/catalogo) | Catalogo | undc-tienda.js | — |
| /tienda/catalogo | modules.catalogo.catalogo | Catalogo | undc-tienda.js, undc-market-home.js, undc-store-motion.js, undc-assistant.js | GET /api/v1/tienda/catalogo, GET /api/v1/tienda/catalogo/oficinas, POST /api/v1/tienda/carritos, GET /api/v1/tienda/carritos/actual, POST /api/v1/tienda/carritos/actual/items, DELETE /api/v1/tienda/carritos/actual/items/{line}, GET /api/v1/acceso/estado, POST /api/v1/asistente/mensajes |
| /tienda/carrito | modules.pedidos.cart | Pedidos | undc-tienda.js, undc-orders.js, undc-assistant.js | GET /api/v1/tienda/carritos/actual, POST /api/v1/tienda/carritos/actual/items, DELETE /api/v1/tienda/carritos/actual/items/{line}, GET /api/v1/acceso/estado, GET/PUT /api/v1/acceso/perfil, GET /api/v1/tienda/precompra/resumen, POST /api/v1/tienda/precompra/vincular-carrito, POST /api/v1/tienda/pedidos/cotizar, POST /api/v1/tienda/pedidos |
| /tienda/mis-pedidos | modules.pedidos.orders | Pedidos | undc-orders.js, undc-tienda.js | GET /api/v1/tienda/pedidos, GET /api/v1/tienda/pedidos/{code}, POST /api/v1/tienda/pedidos/{code}/modificar, POST /api/v1/tienda/pedidos/{code}/pago (solo con Pay-me habilitado) |
| /tienda/login | modules.usuarios.login | Usuarios | undc-tienda.js | GET /auth/google/redirect (enlace) |
| /tienda/registro | modules.usuarios.register | Usuarios | undc-tienda.js | — (formulario POST /tienda/registro) |
| /tienda/perfil | modules.usuarios.profile | Usuarios | undc-tienda.js | GET/PUT /api/v1/acceso/perfil |
| /tienda/accesibilidad | paginas.accesibilidad | — | — | — |
