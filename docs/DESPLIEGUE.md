# Despliegue en el servidor de la universidad (pre-producción)

El destino es un servidor de la Universidad Nacional de Cañete administrado por OTI, para revisión en pre-producción. El dueño realizará el despliegue mediante Dokploy; los detalles de configuración quedan por confirmar con OTI. Esta guía no inventa pasos de instalación. GitHub Actions ejecuta CI y no despliega.

El sistema no está en producción. La integración con Culqi admite tarjeta y Yape, y queda deshabilitada salvo que `CULQI_ENABLED=true` y estén configuradas las llaves pública y privada. No se documentan rutas, recursos, servicios ni credenciales del servidor: por confirmar con OTI.

## Entornos

| Entorno | Uso y datos | Cobros |
|---|---|---|
| Local | Laptop; datos DEMO; `DemoSeeder` permitido solo aquí. | Simulados; sin cobro real. |
| Pre-producción | Servidor UNDC administrado por OTI; catálogo oficial; no ejecutar `DemoSeeder`. | Habilitación de Culqi solo tras autorización y con llaves del entorno de prueba. |
| Producción | Servidor UNDC administrado por OTI; HTTPS requerido. | Llaves de producción solo después de autorización y validación institucional. |

## Qué pedir a OTI

- Mecanismo y acceso para Dokploy; el dueño realizará el despliegue.
- Usuario, permisos y acceso SSH o mecanismo equivalente, si corresponde.
- Sistema operativo y versiones de PHP, MariaDB y Nginx o Apache.
- Memoria y recursos disponibles.
- Nombre y usuario de una base de datos exclusiva para esta aplicación.
- Subdominio (por ejemplo, `market.undc.edu.pe`) y certificado HTTPS para proteger el acceso al sistema y al proceso de pago.
- Política de respaldos y monitoreo.

Todos estos datos están por confirmar con OTI. No crear credenciales ni conectar a bases institucionales sin acuerdo.

## Catálogo de pre-producción

El catálogo debe contener información oficial entregada y validada por OTI y Tesorería. No mostrar registros DEMO en el servidor universitario. No inventar tarifas. El uso de catálogo oficial no habilita cobros ni acredita pagos.

## Asistente OTIA

El agente de Python escucha en `127.0.0.1:8091` y comparte con Laravel el token `ASSISTANT_AGENT_TOKEN` (más `ASSISTANT_AGENT_URL`). Sin token, Laravel responde con Gemini directo y le adjunta el catálogo publicado. Con `php artisan serve` hace falta `PHP_CLI_SERVER_WORKERS` mayor que 1, porque Laravel espera al agente y el agente llama de vuelta a Laravel.

## Límites

La CI prueba en entornos efímeros y no publica la aplicación. El pago con Culqi está implementado para tarjeta y Yape; el pedido se marca pagado solo tras confirmación del cargo por el servidor. No realizar cobros reales en la demo. Antes de usar llaves de producción, obtener autorización y validar el proceso en un entorno aprobado. Efectivo, otras billeteras y Cuotéalo no están disponibles.

## Variables de entorno de Culqi

Configurar en el Environment de la aplicación Dokploy, no en archivos versionados:

| Variable | Uso |
|---|---|
| `CULQI_ENABLED` | Habilita la integración cuando vale `true` y las llaves requeridas son válidas. |
| `CULQI_PUBLIC_KEY` | Llave pública que usa el formulario del navegador. |
| `CULQI_SECRET_KEY` | Llave privada usada únicamente por el servidor. |
| `CULQI_TIMEOUT` | Tiempo límite de las solicitudes del servidor a Culqi; valor predeterminado: 15 segundos. |
| `CULQI_TITLE` | Nombre mostrado por el formulario; valor predeterminado: `UNDC Posgrado`. |

Usar llaves de prueba para validar y llaves de producción solo con autorización institucional. No incluir los valores de las llaves en Git, reportes ni documentación.
