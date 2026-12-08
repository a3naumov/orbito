ARG FRANKENPHP_VERSION=1.14.0
ARG PHP_VERSION=8.5.13
ARG COMPOSER_VERSION=2.11.3

FROM composer:${COMPOSER_VERSION} AS composer
FROM docker.redpanda.com/redpandadata/redpanda:v26.2.6 AS kafka-tools

FROM dunglas/frankenphp:${FRANKENPHP_VERSION}-php${PHP_VERSION}-alpine AS base

RUN apk add --no-cache supervisor \
    && install-php-extensions pcntl pdo_pgsql rdkafka redis zip
COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY --from=caddy_config /supervisor/supervisord.conf /etc/supervisord.conf
COPY --from=caddy_config --chmod=755 /bootstrap-backend.sh /usr/local/bin/backend-bootstrap

WORKDIR /app

RUN addgroup -S app && adduser -S -D -G app app \
    && if [ -n "$(getcap /usr/local/bin/frankenphp)" ]; then setcap -r /usr/local/bin/frankenphp; fi \
    && mkdir -p app storage/logs storage/framework/cache/data \
        storage/framework/sessions storage/framework/views \
    && chown -R app:app /app /config /data

FROM base AS dev

COPY --from=kafka-tools /opt/redpanda/libexec/rpk /usr/local/bin/rpk

RUN install-php-extensions xdebug \
    && printf '%s\n' 'opcache.enable=0' 'opcache.enable_cli=0' > "$PHP_INI_DIR/conf.d/zz-opcache.ini" \
    && printf '%s\n' \
        'xdebug.mode=debug' \
        'xdebug.start_with_request=trigger' \
        'xdebug.client_host=host.docker.internal' \
        'xdebug.client_port=9003' > "$PHP_INI_DIR/conf.d/zz-xdebug.ini"

ENV HOME=/tmp \
    XDG_CONFIG_HOME=/tmp/backend-config \
    XDG_DATA_HOME=/tmp/backend-data

COPY --from=caddy_config /Caddyfile /etc/caddy/Caddyfile
COPY --from=caddy_config /supervisor/supervisor-web-dev.conf /etc/supervisor-web.conf
COPY --from=caddy_config --chmod=755 /start-dev.sh /usr/local/bin/backend-start-dev

USER app

# Disable FrankenPHP's inherited healthcheck in dev. Compose checks the backend in prod.
HEALTHCHECK NONE
EXPOSE 8000
CMD ["/usr/local/bin/backend-start-dev"]

FROM base AS production-runtime

RUN install-php-extensions opcache \
    && printf '%s\n' \
        'opcache.enable=1' \
        'opcache.enable_cli=1' \
        'opcache.validate_timestamps=0' > "$PHP_INI_DIR/conf.d/zz-opcache.ini"

COPY --parents --chown=app:app composer.json composer.lock modules/*/*/composer.json ./

USER app

RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY --chown=app:app . ./
RUN composer dump-autoload --no-dev --no-interaction --optimize

EXPOSE 8000
CMD ["php", "bin/artisan", "octane:start", "--server=frankenphp", "--host=0.0.0.0", "--port=8000"]

FROM production-runtime AS ci

# Refresh Laravel's package manifest after adding development dependencies.
RUN composer install --no-interaction --no-progress --prefer-dist --optimize-autoloader

FROM production-runtime AS production
COPY --from=kafka-tools /opt/redpanda/libexec/rpk /usr/local/bin/rpk
COPY --from=caddy_config /supervisor/supervisor-web-prod.conf /etc/supervisor-web.conf
CMD ["/usr/local/bin/backend-bootstrap"]
