# Task

## Purpose

`orbito/core-task` manages tasks through the backend API. Each task has a UUID and a title.

## Capabilities

- List tasks in UUID order and create tasks at `/api/v1/tasks`.
- Read, update, and soft-delete individual tasks at `/api/v1/tasks/{id}`.
- Generate UUIDv7 identifiers and validate titles of up to 255 characters.
- Include the saved `project_id` in task responses.

## Setup

1. To add the package to a backend, run `composer require orbito/core-task` from the backend root. Laravel discovers `TaskServiceProvider` automatically.
2. Run `php bin/artisan migrate` to create the `tasks` table.
3. To create tasks, install [`orbito/integration-task`](../../integration/task/README.md) for project validation.

## Usage

In Orbito, obtain `ACCESS_TOKEN` through the [Auth API](../auth/README.md). Create a task by passing a required string `title` and an active project's UUID in `X-Project-Id`.

```sh
curl --request POST http://localhost/api/v1/tasks \
    --header "Authorization: Bearer $ACCESS_TOKEN" \
    --header 'Content-Type: application/json' \
    --header 'X-Project-Id: 00000000-0000-4000-8000-000000000001' \
    --data '{"title":"Review the release checklist"}'
```

The API returns HTTP `201` with `data.id` and `data.title`. Deleting a task returns `204 No Content`, including on repeated requests for the same UUID.

Task responses also include `data.project_id`. Omitting the header returns a `422` validation error for `project_id`. Updating a task changes its title and preserves the saved project assignment.

Set `project_header` in the backend application's `config/task.php` to use a different header name.
