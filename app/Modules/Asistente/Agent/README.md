# Agente Python + MCP

Este proceso es parte del módulo funcional `Asistente`, pero se ejecuta separado de PHP. FastAPI recibe las solicitudes internas de Laravel; Gemini decide cuándo utilizar herramientas MCP; el servidor MCP ofrece exclusivamente lecturas del catálogo público a través de la API existente de Laravel.

## Desarrollo local

Desde la raíz del repositorio:

```bash
python3 -m venv .venv-asistente
source .venv-asistente/bin/activate
pip install -r app/Modules/Asistente/Agent/requirements.txt
export GEMINI_API_KEY="..."
export GEMINI_MODEL="modelo-disponible"
export ASSISTANT_AGENT_TOKEN="token-largo-aleatorio"
export LARAVEL_INTERNAL_BASE_URL="http://127.0.0.1:8000"
uvicorn app.Modules.Asistente.Agent.main:app --host 127.0.0.1 --port 8091
```

## Cambiar a Kimi (servidor de la UNDC)

1. En el entorno del proceso Python (`agent.env`) pon `ASSISTANT_PROVIDER=openai_compatible`.
2. Añade `LLM_BASE_URL` (termina en `/v1`), `LLM_MODEL` y, si el servidor la pide, `LLM_API_KEY`.
3. Opcionales: `LLM_FALLBACK_MODELS`, `LLM_TIMEOUT` (30) y `LLM_VERIFY_TLS` (true).
4. Reinicia el agente y haz una pregunta de precios para confirmar que usa el catálogo.
5. Para volver a Gemini: `ASSISTANT_PROVIDER=gemini` y reinicia. Reejecutar el instalador reescribe `agent.env`.

## Instalación en servidor

Consulta [DEPLOYMENT.md](./DEPLOYMENT.md). Hay dos modalidades:

- **Sin sudo:** `bash app/Modules/Asistente/Agent/deploy/install-agent-user.sh`. Usa el Python disponible (incluido 3.12), un entorno virtual privado en el home del usuario y crontab `@reboot` si el daemon cron está activo.
- **Con systemd:** `sudo SERVICE_USER=undcdeploy bash app/Modules/Asistente/Agent/deploy/install-agent.sh`. Requiere root/sudo, systemd y Python 3.11.

Ambas modalidades protegen los secretos fuera del repositorio y dejan FastAPI escuchando solo en `127.0.0.1:8091`. No instalar paquetes globalmente ni exponer el puerto 8091 a Internet.

## Herramientas MCP incluidas

- `listar_oficinas_catalogo`: usa `GET /api/v1/tienda/catalogo/oficinas`.
- `consultar_catalogo_oficina`: usa `GET /api/v1/tienda/catalogo?office_id=N`.

Las herramientas no consultan MariaDB ni tablas `tm_*`, no escriben datos, no crean pedidos y no procesan pagos. Añadir herramientas de pedidos exige primero definir contratos de lectura y autorización con el módulo correspondiente.

## Seguridad

- FastAPI escucha solo en loopback por defecto.
- `/messages` exige Bearer token interno; `/health` no expone configuración.
- La clave Gemini solo se configura en el entorno del proceso Python.
- No versionar claves, tokens ni archivos de entorno.
