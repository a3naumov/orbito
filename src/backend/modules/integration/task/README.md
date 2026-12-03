# Task Integration

## Purpose

`orbito/integration-task` implements the Task module's project assignment validator using the Project Integration lookup port.

## Capabilities

- Resolve active projects through the Project Integration package.
- Validate a project UUID when creating a task.
- Keep the saved project UUID when a project is soft deleted.

## Setup

1. Install the package from the backend root with `composer require orbito/integration-task`. Composer installs Project Integration as a dependency, and Laravel discovers the Task Integration service provider.
2. Run `php bin/artisan migrate` from the backend root to apply the installed modules' migrations.

## Usage

To create a task in Orbito, obtain `ACCESS_TOKEN` through the [Auth API](../../core/auth/README.md) and pass an active project's UUID in the `X-Project-Id` header.

```sh
curl --request POST http://localhost/api/v1/tasks \
    --header "Authorization: Bearer $ACCESS_TOKEN" \
    --header 'Content-Type: application/json' \
    --header 'X-Project-Id: 00000000-0000-4000-8000-000000000001' \
    --data '{"title":"Review the release checklist"}'
```

The Task API includes the UUID in `data.project_id`. A missing header, an invalid UUID, or a reference to a missing or soft-deleted project returns a `422` validation error for `project_id`.
