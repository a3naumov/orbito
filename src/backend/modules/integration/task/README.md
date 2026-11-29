# Task Integration

## Purpose

`orbito/integration-task` implements the Task module's project assignment validator using the Project Integration lookup port.

## Capabilities

- Resolve active projects through the Project Integration package.
- Validate a project UUID when creating a task.
- Keep the saved project UUID when a project is soft deleted.

## Setup

1. Install the package from the backend root with `composer require orbito/integration-task`. Composer installs Project Integration as a dependency, and Laravel discovers the Task Integration service provider.
2. Run `php bin/artisan migrate` from the backend root to apply the Project and Task migrations.

## Usage

To assign a task to a project during creation, pass an active project UUID in the `X-Project-Id` header.

```sh
curl --request POST http://localhost/api/v1/tasks \
    --header 'Content-Type: application/json' \
    --header 'X-Project-Id: 00000000-0000-4000-8000-000000000001' \
    --data '{"title":"Review the release checklist"}'
```

The Task API includes the UUID in `data.project_id`. A malformed UUID or a header referencing a missing or soft-deleted project returns a `422` validation error for `project_id`. Omitting the header creates an unassigned task.
