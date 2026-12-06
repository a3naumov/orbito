# Project

## Purpose

`orbito/core-project` manages projects through the Orbito backend API. Use it to create, list, read, update, and soft-delete projects.

## Capabilities

- List the authenticated user's projects with `GET /api/projects?page=1&per_page=20` and create projects with `POST /api/projects`. Pagination totals count only that user's active projects.
- Read, update, and archive the authenticated user's own project with `GET`, `PUT`, and `DELETE` at `/api/projects/{id}`. Archiving is an idempotent soft delete that hides the project from active lists.
- Generate UUIDv7 identifiers for new projects and track creation, update, and deletion timestamps in PostgreSQL.
- Include the saved `user_id` in project responses.

## Setup

1. To add the package to the backend, run `composer require orbito/core-project` from the backend root. Laravel discovers `ProjectServiceProvider` automatically.
2. Run `php bin/artisan migrate` from the backend root to apply the Project migrations.
3. To list or create projects, install [`orbito/integration-project`](../../integration/project/README.md) to connect Project to User.

## Usage

Obtain `ACCESS_TOKEN` through the [Auth API](../auth/README.md). Send the Bearer token and a required string `name` of up to 255 characters to create a project. User looks up the account associated with the authenticated identity and supplies its UUID.

```sh
curl --request POST http://localhost/api/projects \
    --header "Authorization: Bearer $ACCESS_TOKEN" \
    --header 'Content-Type: application/json' \
    --data '{"name":"Example project"}'
```

The API returns HTTP `201` with `data.id`, `data.name`, and `data.user_id`. A request without a valid access token returns `401`. Updating a project changes its name and preserves the saved user assignment.
