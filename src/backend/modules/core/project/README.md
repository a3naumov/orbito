# Project

## Purpose

`orbito/core-project` manages projects through the Orbito backend API. Use it to create, list, read, update, and soft-delete projects.

## Capabilities

- List the authenticated user's projects with `GET /api/projects?page=1&per_page=20` and create projects with `POST /api/projects`. Pagination totals count only that user's active projects.
- Search the authenticated user's active projects through `QUERY /api/search` with `type` set to `projects`.
- Read, update, and archive the authenticated user's own project with `GET`, `PUT`, and `DELETE` at `/api/projects/{id}`. Archiving is an idempotent soft delete that hides the project from active lists.
- Generate UUIDv7 identifiers for new projects and track creation, update, and deletion timestamps in PostgreSQL.
- Store a short project key and an optional plain-text description. Responses include `id`, `name`, `key`, and `description`.

## Setup

1. To add the package to the backend, run `composer require orbito/core-project` from the backend root. Laravel discovers `ProjectServiceProvider` automatically.
2. Run `php bin/artisan migrate` from the backend root to apply the Project migrations.
3. Install `orbito/integration-project` to connect Project to User and register Projects search. [Project Integration setup](../../integration/project/README.md#setup)

## Usage

Obtain `ACCESS_TOKEN` through the [Auth API](../auth/README.md). Send the Bearer token, a `name` of up to 255 characters, and a `key` to create a project. User looks up the account associated with the authenticated identity and supplies its UUID.

```sh
curl --request POST http://localhost/api/projects \
    --header "Authorization: Bearer $ACCESS_TOKEN" \
    --header 'Content-Type: application/json' \
    --data '{"name":"Example project","key":"EP","description":"Track the example release."}'
```

The API returns HTTP `201` on creation. Use the same fields with `PUT /api/projects/{id}` to edit the project's details while keeping its owner. Keys use 2–10 ASCII letters and digits, start with a letter, and are stored in uppercase. A key already used by an active or archived project owned by the same user returns `422` with an error on `key`. Descriptions can contain up to 2,000 characters. Send `null` or omit the field to clear it. A request without a valid access token returns `401`.

List projects with `GET /api/projects?sort=name,-key&page=1&per_page=20` to sort by `name` ascending and then by `key` descending. The supported sort fields are `name` and `key`. Projects with equal sort values are ordered by `id` ascending, which is also the default order when `sort` is omitted.

Search with a bearer token and a JSON object containing `type` and `q`. Include `page`, `per_page`, or `sort` to override the search defaults.

```sh
curl --request QUERY http://localhost/api/search \
    --header "Authorization: Bearer $ACCESS_TOKEN" \
    --header 'Content-Type: application/json' \
    --data '{"type":"projects","q":"atl","page":1,"per_page":20,"sort":"name,-key"}'
```

Search matches the final word as a prefix in project names, the beginning of a key, and whole words in descriptions. Exact keys receive a relevance boost. Search defaults to relevance order, with equal results ordered by `id`. Search pages must end within the first 10,000 hits.

Project changes are indexed asynchronously. A page can contain fewer records while the index catches up, and `meta.total` reflects the index at the time of the search. [Indexing and recovery](../../shared/search/README.md#usage)
