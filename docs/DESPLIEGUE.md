# Despliegue en el servidor de la universidad (pre-producción)

El destino es un servidor de la Universidad Nacional de Cañete administrado por OTI, para revisión en pre-producción. El dueño realizará el despliegue mediante Dokploy; los detalles de configuración quedan por confirmar con OTI. Esta guía no inventa pasos de instalación. GitHub Actions ejecuta CI y no despliega.

El sistema no está en producción y no procesa cobros reales: `PAYME_ENABLED=false`. No se documentan rutas, recursos, servicios ni credenciales del servidor: por confirmar con OTI.

## Entornos

| Entorno | Uso y datos | Cobros |
|---|---|---|
| Local | Laptop; datos DEMO; `DemoSeeder` permitido solo aquí. | Simulados; sin cobro real. |
| Pre-producción | Servidor UNDC administrado por OTI; catálogo oficial; no ejecutar `DemoSeeder`. | Deshabilitados (`PAYME_ENABLED=false`). |
| Producción | Posterior a integrar y validar Alignet; HTTPS requerido. | `PAYME_ENABLED=true` solo después de validar la integración. |

## Qué pedir a OTI

- Mecanismo y acceso para Dokploy; el dueño realizará el despliegue.
- Usuario, permisos y acceso SSH o mecanismo equivalente, si corresponde.
- Sistema operativo y versiones de PHP, MariaDB y Nginx o Apache.
- Memoria y recursos disponibles.
- Nombre y usuario de una base de datos exclusiva para esta aplicación.
- Subdominio (por ejemplo, `market.undc.edu.pe`) y certificado HTTPS, necesario para Alignet.
- Política de respaldos y monitoreo.

Todos estos datos están por confirmar con OTI. No crear credenciales ni conectar a bases institucionales sin acuerdo.

## Catálogo de pre-producción

El catálogo debe contener información oficial entregada y validada por OTI y Tesorería. No mostrar registros DEMO en el servidor universitario. No inventar tarifas. El uso de catálogo oficial no habilita cobros ni acredita pagos.

## Asistente OTIA

El agente de Python escucha en `127.0.0.1:8091` y comparte con Laravel el token `ASSISTANT_AGENT_TOKEN` (más `ASSISTANT_AGENT_URL`). Sin token, Laravel responde con Gemini directo y le adjunta el catálogo publicado. Con `php artisan serve` hace falta `PHP_CLI_SERVER_WORKERS` mayor que 1, porque Laravel espera al agente y el agente llama de vuelta a Laravel.

## Límites

La CI prueba en entornos efímeros y no publica la aplicación. La pantalla de pago y los pedidos pendientes no equivalen a un flujo de cobro funcional. No se habilitará `PAYME_ENABLED=true` hasta integrar Pay-me/Alignet y validar el proceso en un entorno autorizado.
