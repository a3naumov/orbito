#!/bin/sh
set -eu

# Install dependencies on the first application startup.
if [ "${1:-} ${2:-}" = "frankenphp run" ] && [ ! -f vendor/autoload_runtime.php ]; then
    composer install --no-interaction
fi

# Delegate execution to the original FrankenPHP entrypoint.
exec docker-php-entrypoint "$@"
