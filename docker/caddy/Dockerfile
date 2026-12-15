ARG CADDY_VERSION=2.11.9

FROM caddy:${CADDY_VERSION}-alpine AS base

FROM base AS dev
COPY conf/dev/Caddyfile /etc/caddy/Caddyfile

FROM base AS prod
COPY conf/prod/Caddyfile /etc/caddy/Caddyfile
