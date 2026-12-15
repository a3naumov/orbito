#!/bin/sh
set -eu

# Never modify an existing environment file.
if [ -e .env ] || [ -L .env ]; then
    exit 0
fi

# Restrict file permissions to the current user.
umask 077

# Remove the temporary file on exit or interruption.
tmp=$(mktemp .env.tmp.XXXXXXXX)
trap 'rm -f "$tmp"' EXIT
trap 'exit 1' HUP INT TERM

# Generate independent secrets for Symfony and PostgreSQL.
while IFS= read -r line || [ -n "$line" ]; do
    case "$line" in
        SERVICE_BACKEND_APP_SECRET=*|SERVICE_POSTGRES_PASSWORD=*)
            secret=$(openssl rand -hex 32)
            printf '%s=%s\n' "${line%%=*}" "$secret"
            ;;
        *) printf '%s\n' "$line" ;;
    esac
done < .env.example > "$tmp"

# PostgreSQL only applies POSTGRES_PASSWORD when initializing an empty volume.
volumes=$(docker compose --env-file "$tmp" -f compose.yaml volumes --quiet)

if printf '%s\n' "$volumes" | grep -q '_postgres-data$'; then
    echo "PostgreSQL data already exists. Restore .env with the existing credentials." >&2
    exit 1
fi

# Publish the completed file without overwriting a concurrent setup.
ln "$tmp" .env
