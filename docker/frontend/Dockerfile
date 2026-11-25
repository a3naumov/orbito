ARG NODE_VERSION=26.13.1
ARG CADDY_VERSION=2.11.9

FROM node:${NODE_VERSION}-alpine3.24 AS dependencies

WORKDIR /app
RUN chown node:node /app
USER node

COPY --chown=node:node package.json package-lock.json ./
RUN npm ci

COPY --chown=node:node . ./

FROM dependencies AS dev

EXPOSE 5173
CMD ["npm", "run", "dev"]

FROM dependencies AS build

RUN npm run build

FROM caddy:${CADDY_VERSION}-alpine AS production

COPY --from=caddy_config /Caddyfile /etc/caddy/Caddyfile
COPY --from=build /app/dist/ /srv/
