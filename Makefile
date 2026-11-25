dev:
	docker compose -f compose.yaml -f compose.dev.yaml up --build --watch

prod:
	docker compose -f compose.yaml -f compose.prod.yaml up -d --build --wait --remove-orphans
