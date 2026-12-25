# Módulo Asistente

Responsabilidad: orientación conversacional de OTIA y respuestas del catálogo, sin persistencia propia ni tablas. El menú guiado responde con contenido local; el texto libre se procesa con Gemini.

## Estructura

- `Contracts/GeneradorRespuestasIA.php`: contrato del proveedor.
- `Http/Controllers/ChatAsistenteController.php`: validación del endpoint público.
- `Services/ResponderMensajeAsistente.php`: coordinación del caso de uso.
- `Services/PedirRespuestaAgenteOtia.php`: adaptador Laravel hacia FastAPI, con compatibilidad Gemini HTTP mientras el agente no esté configurado.
- `Services/PedirRespuestaGemini.php`: adaptador heredado y cadena de modelos de respaldo.
- `Agent/`: aplicación Python/FastAPI, integración Gemini y servidor MCP.
- `Agent/mcp_server.py`: herramientas MCP que consumen la API de Catálogo.
- `routes.php`: endpoint propio del módulo, cargado desde el grupo API.

## API y flujo

`GET /api/v1/asistente/preguntas` entrega en `data` el nodo solicitado. Sin `?nodo=`, entrega la raíz; con `?nodo={id}`, entrega ese nodo con `id`, `etiqueta`, `respuesta`, `hijos` y metadatos de navegación. Los hijos son referencias con `id` y `etiqueta`. El árbol de `docs/OTIA_MENU.json` tiene hasta tres niveles.

`POST /api/v1/asistente/mensajes` con `faq_id` responde con `data.answer` y `data.nodo`, usando la guía sin llamar a Gemini. El texto libre se valida en Laravel y pasa al proveedor Gemini: FastAPI y MCP cuando el agente está configurado, o el adaptador HTTP de respaldo. Si el proveedor no está disponible, se entrega la respuesta de respaldo y `data.menu` con los temas raíz.

Navegador → Laravel (validación y límite de frecuencia) → FastAPI (token interno, si está configurado) → Gemini → cliente MCP → herramientas de lectura → API pública de Catálogo Laravel.

El agente Python se ejecuta como proceso independiente por tratarse de otro runtime, pero todo el código del contexto funcional queda agrupado en esta carpeta del módulo. Instrucciones de instalación y ejecución: `Agent/README.md`.

## Interfaz del chat

El panel sigue el diseño nuevo de OTIA: tamaño de referencia de 400 × 680 px, adaptación a pantallas menores, temas claro y oscuro y la imagen real del pingüino del proyecto. La bienvenida presenta el menú en árbol; ya no hay tres botones fijos de sugerencias. **Nueva conversación** borra el historial visible, vuelve al menú raíz y aborta desde el navegador la petición que esté en curso.

## Herramientas MCP

- `listar_oficinas_catalogo`: consulta las oficinas publicadas.
- `consultar_catalogo_oficina`: consulta conceptos publicados de una oficina.

Las herramientas usan exclusivamente los endpoints existentes del módulo Catálogo. No consultan directamente MariaDB ni tablas `tm_*`, no crean pedidos y no procesan pagos. Las futuras herramientas de Pedidos requieren contratos y autorización explícitos.

## Configuración

- `ASSISTANT_AGENT_URL`: URL interna FastAPI, por defecto `http://127.0.0.1:8091`.
- `ASSISTANT_AGENT_TOKEN`: secreto compartido Laravel/Python; obligatorio para activar el agente.
- `GEMINI_API_KEY`, `GEMINI_MODEL`, `GEMINI_FALLBACK_MODELS`: disponibles en el entorno del proceso Python.
- `LARAVEL_INTERNAL_BASE_URL`: URL local de Laravel consumida por el servidor MCP.

Por ahora, Gemini usa la clave del dueño. Cambiar a una clave institucional con facturación configurada queda pendiente para el cierre final; no se incluye ninguna clave en este documento ni en el repositorio.

Si el token no está configurado, Laravel conserva temporalmente el proveedor HTTP Gemini existente. Una vez configurado, las solicitudes pasan por FastAPI y MCP. No versionar credenciales, no exponer el puerto interno del agente y no añadir secretos al repositorio.

No se agregan tablas, migraciones ni dependencias Composer.
