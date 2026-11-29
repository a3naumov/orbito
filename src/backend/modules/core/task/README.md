# Task

## Purpose

`orbito/core-task` manages tasks through the backend API. Each task has a UUID and a title.

## Capabilities

- List tasks in UUID order and create tasks at `/api/v1/tasks`.
- Read, update, and permanently delete individual tasks at `/api/v1/tasks/{id}`.
- Generate UUIDv7 identifiers and validate titles of up to 255 characters.
- Store an optional `project_id` and include it in task responses.

## Setup

1. To add the package to a backend, run `composer require orbito/core-task` from the backend root. Laravel discovers `TaskServiceProvider` automatically.
2. Run `php bin/artisan migrate` to create the `tasks` table.
3. To enable project assignments, install [`orbito/integration-task`](../../integration/task/README.md).

## Usage

Create a task by passing a required string `title`.

```sh
curl --request POST http://localhost/api/v1/tasks \
    --header 'Content-Type: application/json' \
    --data '{"title":"Review the release checklist"}'
```

The API returns HTTP `201` with `data.id` and `data.title`. Deleting a task returns `204 No Content`, including on repeated requests for the same UUID.

Task responses also include `data.project_id`. With the integration installed, pass an active project's UUID in the `X-Project-Id` header when creating a task. A request without the header creates an unassigned task. Updating a task changes its title and returns its saved project assignment.

Set `project_header` in the backend application's `config/task.php` to use a different header name.
