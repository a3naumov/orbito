dev:
	BACKEND_DEV_UID="$$(id -u)" BACKEND_DEV_GID="$$(id -g)" \
		docker compose --env-file .env.example $(if $(wildcard .env),--env-file .env) \
		-f compose.yaml -f compose.dev.yaml up --build --watch

prod:
	docker compose -f compose.yaml -f compose.prod.yaml up -d --build --wait --remove-orphans
