ARG FRANKENPHP_VERSION=1.14.0
ARG PHP_VERSION=8.5.13
ARG COMPOSER_VERSION=2.11.3

FROM composer:${COMPOSER_VERSION} AS composer

FROM dunglas/frankenphp:${FRANKENPHP_VERSION}-php${PHP_VERSION}-alpine AS base

RUN install-php-extensions pcntl pdo_pgsql redis zip
COPY --from=composer /usr/bin/composer /usr/bin/composer

WORKDIR /app

RUN addgroup -S app && adduser -S -D -G app app \
    && if [ -n "$(getcap /usr/local/bin/frankenphp)" ]; then setcap -r /usr/local/bin/frankenphp; fi \
    && mkdir -p app storage/logs storage/framework/cache/data \
        storage/framework/sessions storage/framework/views \
    && chown -R app:app /app /config /data

COPY --parents --chown=app:app composer.json composer.lock modules/*/*/composer.json ./

FROM base AS dev

RUN install-php-extensions xdebug \
    && printf '%s\n' 'opcache.enable=0' 'opcache.enable_cli=0' > "$PHP_INI_DIR/conf.d/zz-opcache.ini" \
    && printf '%s\n' \
        'xdebug.mode=debug' \
        'xdebug.start_with_request=trigger' \
        'xdebug.client_host=host.docker.internal' \
        'xdebug.client_port=9003' > "$PHP_INI_DIR/conf.d/zz-xdebug.ini"

USER app

RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY --chown=app:app . ./
RUN composer dump-autoload --no-interaction

COPY --from=caddy_config /Caddyfile /etc/caddy/Caddyfile

# Disable FrankenPHP's inherited healthcheck in dev. Compose checks the backend in prod.
HEALTHCHECK NONE
EXPOSE 8000
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile", "--adapter", "caddyfile"]

FROM base AS production-runtime

RUN install-php-extensions opcache \
    && printf '%s\n' \
        'opcache.enable=1' \
        'opcache.enable_cli=1' \
        'opcache.validate_timestamps=0' > "$PHP_INI_DIR/conf.d/zz-opcache.ini"

USER app

RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY --chown=app:app . ./
RUN composer dump-autoload --no-dev --no-interaction --optimize

EXPOSE 8000
CMD ["php", "bin/artisan", "octane:start", "--server=frankenphp", "--host=0.0.0.0", "--port=8000"]

FROM production-runtime AS ci

RUN composer install --no-interaction --no-progress --no-scripts --prefer-dist --optimize-autoloader

FROM production-runtime AS production
