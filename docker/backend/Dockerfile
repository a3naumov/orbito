ARG FRANKENPHP_VERSION=1.14.0
ARG PHP_VERSION=8.5.13
ARG COMPOSER_VERSION=2.11.3

FROM composer:${COMPOSER_VERSION} AS composer

FROM dunglas/frankenphp:${FRANKENPHP_VERSION}-php${PHP_VERSION}-alpine AS base

RUN install-php-extensions \
    # Handle Unix signals in Laravel console commands and enforce queue worker timeouts.
    pcntl \
    # Connect Laravel to PostgreSQL through PDO.
    pdo_pgsql \
    # Provide the Redis client for Laravel's cache and sessions.
    redis \
    # Let Composer extract ZIP distributions through ZipArchive.
    zip
COPY --from=composer /usr/bin/composer /usr/bin/composer

WORKDIR /app

# FrankenPHP listens on port 8000 and can run without file capabilities.
# Give the app user write access to Laravel and FrankenPHP runtime directories.
RUN addgroup -S app && adduser -S -D -G app app \
    && if [ -n "$(getcap /usr/local/bin/frankenphp)" ]; then setcap -r /usr/local/bin/frankenphp; fi \
    && mkdir -p app storage/logs storage/framework/cache/data \
        storage/framework/sessions storage/framework/views \
    && chown -R app:app /app /config /data

FROM base AS dev

# Xdebug connects to the host IDE when a debug trigger is present.
# Disabling OPcache lets PHP pick up edits to bind-mounted source files.
RUN install-php-extensions xdebug \
    && printf '%s\n' 'opcache.enable=0' 'opcache.enable_cli=0' > "$PHP_INI_DIR/conf.d/zz-opcache.ini" \
    && printf '%s\n' \
        'xdebug.mode=debug' \
        'xdebug.start_with_request=trigger' \
        'xdebug.client_host=host.docker.internal' \
        'xdebug.client_port=9003' > "$PHP_INI_DIR/conf.d/zz-xdebug.ini"

# Compose runs dev with the host UID and GID. Use /tmp for writable runtime paths.
ENV HOME=/tmp \
    XDG_CONFIG_HOME=/tmp/backend-config \
    XDG_DATA_HOME=/tmp/backend-data

COPY --from=caddy_config /Caddyfile /etc/caddy/Caddyfile
COPY --from=caddy_config --chmod=755 /start-dev.sh /usr/local/bin/backend-start-dev

USER app

# Disable FrankenPHP's inherited healthcheck in dev. Compose checks the backend in prod.
HEALTHCHECK NONE
EXPOSE 8000
CMD ["/usr/local/bin/backend-start-dev"]

FROM base AS production-runtime

# Cache compiled PHP bytecode for Octane, which runs through the PHP CLI.
# Code changes ship in a new image, so timestamp validation is disabled.
RUN install-php-extensions opcache \
    && printf '%s\n' \
        'opcache.enable=1' \
        'opcache.enable_cli=1' \
        'opcache.validate_timestamps=0' > "$PHP_INI_DIR/conf.d/zz-opcache.ini"

# Copy root and module manifests first so source edits can reuse the dependency layer.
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
