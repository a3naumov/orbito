# Project

## Purpose

`orbito/core-project` manages projects through the Orbito backend API. Use it to create, list, read, update, and soft-delete projects.

## Capabilities

- List projects by page with `GET /api/projects?page=1&per_page=20` and create them with `POST /api/projects`.
- Read, update, and soft-delete a project with `GET`, `PUT`, and `DELETE` at `/api/projects/{id}`.
- Generate UUIDv7 identifiers for new projects and track creation, update, and deletion timestamps in PostgreSQL.
- Include the saved `user_id` in project responses.

## Setup

1. To add the package to the backend, run `composer require orbito/core-project` from the backend root. Laravel discovers `ProjectServiceProvider` automatically.
2. Run `php bin/artisan migrate` from the backend root to apply the Project migrations.
3. To create projects, install [`orbito/integration-project`](../../integration/project/README.md) for user validation.

## Usage

In Orbito, obtain `ACCESS_TOKEN` through the [Auth API](../auth/README.md). Create a project by passing a required string `name` of up to 255 characters and an active user's UUID in `X-User-Id`.

```sh
curl --request POST http://localhost/api/projects \
    --header "Authorization: Bearer $ACCESS_TOKEN" \
    --header 'Content-Type: application/json' \
    --header 'X-User-Id: 00000000-0000-4000-8000-000000000001' \
    --data '{"name":"Example project"}'
```

The API returns HTTP `201` with `data.id`, `data.name`, and `data.user_id`. Omitting the header returns a `422` validation error for `user_id`. Updating a project changes its name and preserves the saved user assignment.

Set `user_header` in the backend application's `config/project.php` to use a different header name.
