#!/bin/sh

set -eu

php bin/artisan queue:provision-kafka --wait
exec supervisord -c /etc/supervisord.conf
