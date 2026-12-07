# Project Integration

## Purpose

`orbito/integration-project` exposes an active-project lookup, connects project creation to the authenticated user, and registers the Projects search resource.

## Capabilities

- Check whether a project is active through the `ProjectLookup` port.
- Translate lookup failures into the port's `ProjectLookupFailed` exception.
- Resolve the UUID of the user creating a project through the User Integration `CurrentUser` port.
- Configure the Projects index and connect the Project search providers to Shared Search.

## Setup

1. Run `composer require orbito/integration-project` from the backend root to enable user assignment, or require the package in a consuming integration package to use the lookup port. Composer installs User Integration as a dependency, and Laravel discovers both providers. In Orbito, [Auth Integration](../auth/README.md) supplies User with the JWT identity.
2. Run `php bin/artisan migrate` from the backend root to apply the Project and User migrations.
3. Configure the search engine and queue worker in the backend. Run `php bin/artisan search:reindex projects` to queue existing projects. [Shared Search setup](../../shared/search/README.md#setup)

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

The `project.search.engines.opensearch.index` setting names the Projects index and defaults to `orbito-projects`. Set `TEST_OPENSEARCH_URL`, `TEST_KAFKA_BROKERS`, and `TEST_KAFKA_TOPIC_PREFIX` to exercise Projects search with both adapters in PHPUnit. The test suite uses a temporary index and isolated topics.
