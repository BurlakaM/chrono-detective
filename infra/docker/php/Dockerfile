# Спільний образ для всіх PHP-сервісів. Контекст збірки: каталог сервісу.
FROM composer:2.11.3 AS composer

FROM dunglas/frankenphp:1.14.1-php8.4-alpine AS base

RUN install-php-extensions amqp intl opcache pdo_pgsql redis zip \
    && adduser -D -u 1000 app \
    && mkdir -p /app/var /data/caddy /config/caddy \
    && chown -R app:app /app /data /config

ENV SERVER_NAME=":8000"
WORKDIR /app

HEALTHCHECK --interval=5s --timeout=3s --retries=20 \
    CMD wget -qO- http://127.0.0.1:8000/health || exit 1

FROM base AS dev
RUN apk add --no-cache git unzip \
    && cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
ENV APP_ENV=dev
USER app

FROM base AS prod
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
ENV APP_ENV=prod APP_DEBUG=0
COPY --chown=app:app . /app
USER app
RUN composer install --no-dev --no-interaction --classmap-authoritative --no-scripts
