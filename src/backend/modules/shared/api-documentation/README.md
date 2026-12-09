# API Documentation

## Purpose

`orbito/shared-api-documentation` uses [Scramble](https://scramble.dedoc.co/) to generate an OpenAPI reference for the Orbito backend.

## Capabilities

- Serve the API reference at `/docs/api` and its OpenAPI JSON at `/docs/api.json` to guests in the local Laravel environment.
- Document JWT Bearer authentication, refresh cookies and the headers required by the API.

## Setup

1. Run `composer install` from the backend root with development dependencies enabled. Laravel discovers the module's service provider automatically.
2. Run `make dev` from the repository root and open the reference through the local Caddy URL.

## Usage

Generate an OpenAPI file from the backend environment.

```sh
php bin/artisan scramble:export --path=/tmp/orbito-openapi.json
```

To send a protected request from the Scalar reference, enter the `access_token` issued by `POST /api/auth/login` in its Bearer authentication field. [Auth API](../../core/auth/README.md#usage)
