#!/bin/sh
# Arranque del contenedor de UNDC Market. Las variables llegan desde Dokploy (no hay .env dentro de la imagen).
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "ERROR: falta APP_KEY. Genérala con 'php artisan key:generate --show' y defínela en las variables de Dokploy." >&2
    exit 1
fi

# Los comandos de Laravel corren como www-data para que los archivos generados sean suyos.
artisan() { runuser -u www-data -- php artisan "$@"; }

# Se guarda la configuración con las variables reales (acelera cada petición).
artisan config:cache
artisan route:cache
artisan view:cache
artisan event:cache || true

# Las migraciones NO corren solas. Solo si se pide con RUN_MIGRATIONS=true (aplica lo pendiente, nunca borra).
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    artisan migrate --force
fi

# Programador de tareas: vence pedidos y concilia intentos de pago (se ejecuta cada minuto).
(
    while true; do
        artisan schedule:run --no-interaction || true
        sleep 60
    done
) &

exec docker-php-entrypoint "$@"
