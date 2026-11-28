# Task

## Purpose

`orbito/core-task` manages tasks through the backend API. Each task has a UUID and a title.

## Capabilities

- List tasks in UUID order and create tasks at `/api/v1/tasks`.
- Read, update, and permanently delete individual tasks at `/api/v1/tasks/{id}`.
- Generate UUIDv7 identifiers and validate titles of up to 255 characters.

## Setup

1. To add the package to a backend, run `composer require orbito/core-task` from the backend root. Laravel discovers `TaskServiceProvider` automatically.
2. Run `php bin/artisan migrate` to create the `tasks` table.

## Usage

Create a task by passing a required string `title`.

```sh
curl --request POST http://localhost/api/v1/tasks \
    --header 'Content-Type: application/json' \
    --data '{"title":"Review the release checklist"}'
```

The API returns HTTP `201` with `data.id` and `data.title`. Deleting a task returns `204 No Content`, including on repeated requests for the same UUID.
