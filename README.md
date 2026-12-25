# UNDC Market — Pagos de Posgrado

Tienda virtual de pagos para Posgrado de la Universidad Nacional de Cañete (UNDC), vinculada al trabajo de Tesorería/SISPAGOS.

**Estado del proyecto:** monolito modular con ocho módulos en una aplicación Laravel y un esquema MariaDB compartido. Hay implementación parcial del catálogo, cuentas y perfiles, carrito, precompra y pedidos. Los pedidos se crean pendientes; el flujo de Culqi para tarjeta y Yape está implementado, mientras que la validación institucional de Tesorería y la habilitación de cobros en producción siguen pendientes. La pre-producción se despliega en el servidor de la universidad mediante Dokploy, con apoyo de OTI; no implica aprobación institucional.

## Ocho módulos de backend

| Módulo | Carpeta | Responsabilidad y avance |
|---|---|---|
| Sispagos | `app/Modules/Sispagos` | Adaptador de solo lectura de conceptos y oficinas históricos para el catálogo; integración institucional completa pendiente. |
| Catalogo | `app/Modules/Catalogo` | Publicación del catálogo, cálculo y validación de precios en servidor; contrato `DisponibilidadConcepto`. |
| Usuarios | `app/Modules/Usuarios` | Registro e inicio de sesión, perfiles e identidades Google OAuth; iniciar sesión no acredita identidad académica. |
| Pedidos | `app/Modules/Pedidos` | Carrito, precompra y pedidos; API para cotizar, crear, consultar y modificar pedidos, y vista `/tienda/mis-pedidos`. Se crean en estado pendiente. |
| Pagos | `app/Modules/Pagos` | Flujo de pago con Culqi para tarjeta y Yape; se habilita solo con la configuración requerida. |
| Tesoreria | `app/Modules/Tesoreria` | Estructura de datos para conciliación, validación, constancias y auditoría; flujo institucional completo pendiente. |
| Seguridad | `app/Modules/Seguridad` | Agrupación de responsabilidades de permisos Spatie y soporte Laravel; sin endpoints administrativos implementados en el módulo. |
| Asistente | `app/Modules/Asistente` | Endpoint API y agente Python FastAPI/Gemini/MCP de solo lectura del catálogo; sin tablas ni cobros. |

Las siete carpetas web se registran desde [`routes/web.php`](routes/web.php); Asistente se registra desde `routes/api.php`. El reparto de tablas y las relaciones están documentados en el [mapa del modelo de datos](docs/modelo-datos/00_MAPA_GENERAL_44_TABLAS.md).

Las vistas actuales de módulos están en `resources/views/modules/asistente`, `catalogo`, `pedidos`, `pagos` y `usuarios`. `acceso` y `tienda` no son carpetas actuales ni módulos adicionales de backend.

Los directorios `app/Integrations/Sispagos` y `app/Integrations/Interbank` contienen documentación de integración. Su existencia no significa que haya una API institucional autorizada o un canal de cobro operativo.

## Recorrido implementado y límites

- Consulta de catálogo mediante API; creación, consulta y modificación del carrito.
- Registro e inicio de sesión, perfil del comprador y rutas de Google OAuth sujetas a configuración autorizada.
- Vinculación del carrito a una cuenta y consulta del resumen de precompra. Pedidos permite cotizar, crear, consultar y modificar pedidos; se crean en estado pendiente.
- Los precios son oficiales (`pricing_status=official`); la cotización definitiva se calcula en el servidor. Culqi admite pagos con tarjeta y Yape cuando `CULQI_ENABLED=true` y están configuradas las llaves pública y privada. El servidor confirma el cargo antes de marcar el pedido como pagado; volver desde el formulario no acredita el pago. Efectivo, otras billeteras y Cuotéalo no están disponibles.

## Tecnologías

El manifiesto [`composer.json`](composer.json) declara PHP `^8.3`, Laravel `^13.17`, Laravel Socialite `^5.0` y Spatie Laravel Permission `^8.0`. La presentación utiliza Blade, CSS y JavaScript; [`package.json`](package.json) declara Vite y Tailwind CSS. Livewire no figura como dependencia en el manifiesto revisado.

Estas declaraciones describen las dependencias del proyecto; no certifican las versiones instaladas en el servidor.

## Documentación

- [Arquitectura del sistema UNDC Market — F-A06](docs/institucional/3.1-Arquitectura-UNDC-Market.md)
- [Arquitectura](docs/ARQUITECTURA.md)
- [Ocho módulos y estado](docs/MODULOS.md)
- [Modelo de datos y diagramas por módulo](docs/modelo-datos/README.md)
- [Diseño de base de datos](docs/BASE_DE_DATOS.md)
- [API del catálogo](docs/API_CATALOGO.md)
- [API del carrito](docs/API_CARRITO.md)
- [Bitácora de avances](docs/BITACORA_AVANCES_UNDC_MARKET.md)
- [Desarrollo local con Codex](docs/DESARROLLO_LOCAL.md)
- [Despliegue en el servidor de la universidad (pre-producción)](docs/DESPLIEGUE.md)
- [Proceso del trámite de pago (diagramas)](docs/FLUJO_PAGO_PROCESO.md)
- [Instrucciones a Codex](AGENTS.md)

## Flujo de trabajo y validación

**Rama Git → Pull Request → pruebas → merge a `main` → despliegue del dueño con Dokploy en pre-producción, coordinado con OTI.** GitHub Actions ejecuta CI: comprueba Laravel, integración con MariaDB y navegación con Chromium, además de validar Composer y compilar el frontend. Los datos del servidor y los detalles de Dokploy están por confirmar con OTI. Los resultados de pruebas no sustituyen la aceptación del área usuaria.

Mantener los entornos de prueba con datos ficticios, las tablas históricas de SISPAGOS sin alteraciones y los pagos reales deshabilitados hasta contar con autorizaciones y validaciones institucionales. No versionar credenciales, llaves ni datos personales reales.
