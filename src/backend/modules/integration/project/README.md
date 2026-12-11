# Project Integration

## Purpose

`orbito/integration-project` exposes an active-project lookup and connects project creation to the authenticated user.

## Capabilities

- Check whether a project is active through the `ProjectLookup` port.
- Translate lookup failures into the port's `ProjectLookupFailed` exception.
- Resolve the authenticated user's UUID for project operations and search through the Project Integration `CurrentUser` port.
- Describe the OpenSearch index for the `projects` resource through `ProjectIndex`.

## Setup

1. Run `composer require orbito/integration-project` from the backend root, or require the package in a consuming integration package to use the lookup port. Composer installs the OpenSearch adapter and Laravel discovers the providers. For authenticated project operations, install [Auth Integration](../auth/README.md), which brings in [User Integration](../user/README.md) to supply the Project `CurrentUser` port.
2. Run `php bin/artisan migrate` from the backend root to apply the Project and User migrations.

## Usage

Inject `ProjectLookup` into an integration adapter and pass a UUID from the Identity module.

```php
use Orbito\Integration\Project\Port\Project\ProjectLookup;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

$projects = app(ProjectLookup::class);
$exists = $projects->exists(id: Uuid::fromString(value: '00000000-0000-4000-8000-000000000001'));
```

The port returns `false` for missing and soft-deleted projects.

To create a project in Orbito, send a Bearer access token to `POST /api/projects`. The Project API saves the authenticated user's UUID as the owner.

Project Integration registers `ProjectSearchResource` for the `projects` resource type. Its `#[OpenSearchResource]` attribute links the resource to `ProjectIndex`, its document source, and `ProjectQueryBuilder`. The builder uses the authenticated user's UUID to filter indexed projects by `user_id` before pagination and counting.

Run `php bin/artisan opensearch:indices:reindex projects` to populate the owner field in a new physical index and publish it through the `projects` alias.
