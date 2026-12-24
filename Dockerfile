# UNDC Market · Posgrado — imagen de producción (Laravel 13, PHP 8.3, Apache).
# Dokploy compila esta imagen desde GitHub. No lleva el .env: las variables se definen en Dokploy.
FROM php:8.3-apache

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

# Extensión de MariaDB/MySQL y OPcache; el resto de extensiones que pide Laravel ya vienen en la imagen base.
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql opcache

# Apache: sitio en /public, .htaccess activo, sin avisos de nombre de servidor.
RUN a2enmod rewrite headers \
    && sed -ri "s#/var/www/html#${APACHE_DOCUMENT_ROOT}#g" /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri 's#<Directory /var/www/>#<Directory /var/www/html/public/>#; s#AllowOverride None#AllowOverride All#' /etc/apache2/apache2.conf \
    && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername \
    && echo "ServerTokens Prod" > /etc/apache2/conf-available/security-tokens.conf \
    && echo "ServerSignature Off" >> /etc/apache2/conf-available/security-tokens.conf \
    && a2enconf security-tokens

# PHP de producción.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' \
        'opcache.enable=1' \
        'opcache.memory_consumption=128' \
        'opcache.max_accelerated_files=10000' \
        'opcache.validate_timestamps=0' \
        'expose_php=Off' \
        > "$PHP_INI_DIR/conf.d/zz-undc.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Dependencias primero (aprovecha la caché de capas si solo cambia el código).
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

COPY . .
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --optimize \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/undc-entrypoint
RUN chmod +x /usr/local/bin/undc-entrypoint

EXPOSE 80
ENTRYPOINT ["undc-entrypoint"]
CMD ["apache2-foreground"]
