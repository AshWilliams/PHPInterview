FROM dunglas/frankenphp:1-php8.3-alpine

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

# Extensiones PHP (PDO MySQL/MariaDB, zip) y utilidades que necesita Composer
RUN apk add --no-cache git unzip \
    && install-php-extensions pdo_mysql zip

COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Skeleton de Laravel 12 + Swagger/OpenAPI (l5-swagger) instalados con Composer
# (se limpia /app porque la imagen base trae un public/index.php de ejemplo)
RUN rm -rf /app/* \
    && composer create-project laravel/laravel:^12.0 . --prefer-dist --no-dev --no-scripts \
    && composer require darkaonline/l5-swagger:^12.0 --update-no-dev \
    && php artisan vendor:publish --provider="L5Swagger\L5SwaggerServiceProvider" \
    && rm -f database/database.sqlite database/migrations/0001_01_01_*.php

# Codigo propio de la API (controlador, modelo, rutas, migracion, bootstrap)
COPY src/ ./

# Caddyfile, entrypoint (espera DB + migraciones) y docs OpenAPI
RUN mv docker/Caddyfile /etc/caddy/Caddyfile \
    && mv docker/entrypoint.sh /usr/local/bin/entrypoint.sh \
    && sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && rmdir docker \
    && composer dump-autoload --optimize --no-dev \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= php artisan l5-swagger:generate

# Configuracion por defecto; credenciales y APP_KEY se inyectan en runtime (compose/k8s)
ENV APP_ENV=production \
    APP_DEBUG=false \
    DB_CONNECTION=mariadb \
    DB_PORT=3306 \
    SESSION_DRIVER=file \
    CACHE_STORE=file \
    QUEUE_CONNECTION=sync \
    LOG_CHANNEL=stderr

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile", "--adapter", "caddyfile"]
