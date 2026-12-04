# Checklist de despliegue en Oracle

Guion para la actualización manual. **No sustituye la autorización del responsable.** Operar solo en `/var/www/undc-pagos`, en una sesión SSH autorizada. Antes de empezar, anotar el commit actual: `git rev-parse --short HEAD` → `________`.

## En la laptop (antes de entrar al servidor)

- [ ] Rama fusionada en `main` y CI en verde.
- [ ] `npm run build` en la laptop (la instancia tiene ~1 GiB RAM; no compilar allí).
- [ ] Preparar la subida de `public/build` al servidor (p. ej. `rsync` o `scp` del directorio generado).

## En el servidor

- [ ] Respaldar `.env` y `storage/` con fecha en el nombre (p. ej. `cp .env .env.bak_$(date +%F_%H%M%S)`; `tar czf storage_$(date +%F_%H%M%S).tgz storage`).
- [ ] Revisar `.env` del servidor: `APP_ENV=production` y `APP_DEBUG=false`.
- [ ] Comprobar clon limpio: `test -z "$(git status --porcelain)"`.
- [ ] `php artisan down`.
- [ ] `git pull --ff-only origin main`.
- [ ] `composer install --no-dev --optimize-autoloader` **solo si cambió `composer.lock`** (`git diff --name-only <commit anterior> HEAD | grep composer.lock`).
- [ ] Subir `public/build` generado en la laptop.
- [ ] Permisos de escritura del usuario web en `storage` y `bootstrap/cache` (p. ej. `chown -R www-data:www-data storage bootstrap/cache` y `chmod -R ug+rwX storage bootstrap/cache`; confirmar el usuario real de PHP-FPM).
- [ ] Migraciones: solo si la publicación las incluye y con respaldo de BD previo (ver [DESPLIEGUE.md](DESPLIEGUE.md)).
- [ ] `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
- [ ] Reiniciar PHP-FPM y recargar Nginx (p. ej. `sudo systemctl restart php8.x-fpm` y `sudo systemctl reload nginx`; confirmar el nombre del servicio).
- [ ] `php artisan up`.

## Prueba HTTP

- [ ] Desde la laptop: `bash .orquestacion/scripts/humo.sh http://<host>` → todas las líneas en `OK`.
- [ ] Revisar `storage/logs/laravel.log` y el log de error de Nginx sin errores nuevos.
- [ ] Recorrido manual: portada, catálogo, acceso, carrito y Mis pedidos.

## Plan de reversa

- [ ] Si algo falla: `php artisan down`.
- [ ] `git checkout <commit anterior>` (el anotado al inicio).
- [ ] Restaurar `.env`/`storage/` desde el respaldo si fueron afectados; si hubo migración, seguir «Si migrate falla» en [DESPLIEGUE.md](DESPLIEGUE.md) (no usar `migrate:rollback`).
- [ ] Repetir cachés, reinicio de servicios y `php artisan up`; volver a correr `humo.sh`.

## Antes de producción real

- [ ] Reemplazar los datos DEMO («Posgrado DEMO OTI», «CONCEPTO FICTICIO - NO OFICIAL», «DEMO-OTI-001») por los oficiales validados por OTI y Tesorería (ver [DESPLIEGUE.md](DESPLIEGUE.md)).
- [ ] HTTPS activo con certificado válido.
- [ ] Al activar HTTPS: `SESSION_SECURE_COOKIE=true` en `.env` y `php artisan config:cache`; comprobar que la respuesta incluye `Strict-Transport-Security`.
- [ ] `PAYME_ENABLED=false` hasta contar con credenciales y aprobación de Alignet.
- [ ] Revocar en Oracle la clave `undc-github-actions` y retirar los secretos de publicación de GitHub Actions.
