COMPOSE = docker compose

.PHONY: dev
COMPOSE_DEV = $(COMPOSE) -f compose.yaml -f compose.dev.yaml
dev:
	$(COMPOSE_DEV) up --build

.PHONY: prod
COMPOSE_PROD = $(COMPOSE) -f compose.yaml -f compose.prod.yaml
prod:
	$(COMPOSE_PROD) up --build -d --wait --wait-timeout 120

.PHONY: init
init:
	sh bin/init.sh
