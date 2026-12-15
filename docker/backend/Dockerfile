ARG FRANKENPHP_VERSION=1.14.1
ARG PHP_VERSION=8.5.13
ARG COMPOSER_VERSION=2.11.3

FROM composer:${COMPOSER_VERSION} AS composer

FROM dunglas/frankenphp:${FRANKENPHP_VERSION}-php${PHP_VERSION}-alpine AS base

WORKDIR /app

# Install php extensions
RUN install-php-extensions \
    intl \
    pdo_pgsql \
    redis \
;

# Install composer
COPY --from=composer /usr/bin/composer /usr/local/bin/composer

# Listen on HTTP port 80 so the reverse proxy can handle HTTPS.
ENV SERVER_NAME=":80"
# Serve Symfony's front controller and assets while keeping application code outside the web root.
ENV SERVER_ROOT=/app/public

# Configure non-root user
ARG APP_USER=appuser
ARG APP_GROUP=appgroup
ARG APP_UID=1000
ARG APP_GID=1000

ENV COMPOSER_HOME=/home/${APP_USER}/.composer

RUN addgroup -g "$APP_GID" "$APP_GROUP" \
    && adduser -D -u "$APP_UID" -G "$APP_GROUP" -h "/home/$APP_USER" "$APP_USER" \
    && chown -R "$APP_USER:$APP_GROUP" /config/caddy /data/caddy

# ======================================================================================================================
# Dev
# ======================================================================================================================
FROM base AS dev

RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# Install xdebug
RUN install-php-extensions xdebug

# Use the "zz-" prefix to load settings after docker-php-ext-xdebug.ini
COPY --from=php_conf /dev/xdebug.ini ${PHP_INI_DIR}/conf.d/zz-xdebug.ini

COPY --from=entrypoint --chmod=755 /entrypoint.dev.sh /usr/local/bin/entrypoint

USER ${APP_USER}:${APP_GROUP}

ENTRYPOINT ["entrypoint"]

CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]

# ======================================================================================================================
# Dependencies
# ======================================================================================================================
FROM base AS dependencies

COPY composer.json composer.lock symfony.lock ./

RUN chown "$APP_USER:$APP_GROUP" /app

USER ${APP_USER}:${APP_GROUP}

# --no-dev          Skip development dependencies.
# --no-interaction  Prevent interactive prompts during Docker builds.
# --no-scripts      Skip Composer scripts until the application is available.
# --no-autoloader   Defer autoloader generation until the source code is copied.
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --no-autoloader

COPY src/ ./src/

# --no-dev    Exclude development autoloading rules.
# --optimize  Generate a class map for faster class loading.
#
# dump-env prod --empty
# Generate .env.local.php with APP_ENV=prod without reading .env files.
# All other environment variables must be provided at runtime.
RUN composer dump-autoload --no-dev --optimize \
    && composer dump-env prod --empty

# ======================================================================================================================
# Prod
# ======================================================================================================================
FROM base AS prod

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Configure OPcache
COPY --from=php_conf /prod/opcache.ini ${PHP_INI_DIR}/conf.d/zz-opcache.ini

COPY . /app

COPY --from=dependencies /app/vendor ./vendor
COPY --from=dependencies /app/.env.local.php ./

# Create writable directories for Symfony cache and logs
RUN mkdir -p var/cache var/log \
    && chown -R "$APP_USER:$APP_GROUP" var

USER ${APP_USER}:${APP_GROUP}
