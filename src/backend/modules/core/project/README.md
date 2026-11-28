# Project

## Purpose

`orbito/core-project` manages projects through the Orbito backend API. Use it to create, list, read, update, and soft-delete projects.

## Capabilities

- List and create projects with `GET /api/v1/projects` and `POST /api/v1/projects`.
- Read, update, and soft-delete a project with `GET`, `PUT`, and `DELETE` at `/api/v1/projects/{id}`.
- Generate UUIDv7 identifiers for new projects and track creation, update, and deletion timestamps in PostgreSQL.

## Setup

1. To add the package to the backend, run `composer require orbito/core-project` from the backend root. Laravel discovers `ProjectServiceProvider` automatically.
2. Run `php bin/artisan migrate` from the backend root to create the `projects` table.

## Usage

Create a project by passing a required string `name` of up to 255 characters.

```sh
curl --request POST http://localhost/api/v1/projects \
    --header 'Content-Type: application/json' \
    --data '{"name":"Example project"}'
```

The API returns HTTP `201` with `data.id` as a UUID string and `data.name`.
