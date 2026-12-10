# Project Integration

## Purpose

`orbito/integration-project` exposes an active-project lookup and connects project creation to the authenticated user.

## Capabilities

- Check whether a project is active through the `ProjectLookup` port.
- Translate lookup failures into the port's `ProjectLookupFailed` exception.
- Resolve the UUID of the user creating a project through the User Integration `CurrentUser` port.
- Describe the OpenSearch index for the `projects` resource through `ProjectIndex`.

## Setup

1. Run `composer require orbito/integration-project` from the backend root to enable user assignment, or require the package in a consuming integration package to use the lookup port. Composer installs User Integration and the OpenSearch adapter as dependencies, and Laravel discovers their providers. In Orbito, [Auth Integration](../auth/README.md) supplies User with the JWT identity.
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

Core Project registers `ProjectSearchResource` for the `projects` resource type. `ProjectIndex` declares the OpenSearch alias, enables search on `name`, `key`, and `description`, and maps sorting to `name.keyword` and `key`. HTTP search for projects requires a populated index and owner filtering.
