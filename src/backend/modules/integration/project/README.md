# Project Integration

## Purpose

`orbito/integration-project` exposes Project's active-project lookup to other integration packages.

## Capabilities

- Check whether a project is active through the `ProjectLookup` port.
- Translate lookup failures into the port's `ProjectLookupFailed` exception.

## Setup

1. Add `"orbito/integration-project": "^0.1.0"` to the consuming integration package's Composer requirements. Laravel discovers the Project Integration service provider.
2. Run `php bin/artisan migrate` from the backend root to apply the Project migrations.

## Usage

Inject `ProjectLookup` into an integration adapter and pass a UUID from the Identity module.

```php
use Orbito\Integration\Project\Port\Project\ProjectLookup;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

$projects = app(ProjectLookup::class);
$exists = $projects->exists(id: Uuid::fromString(value: '00000000-0000-4000-8000-000000000001'));
```

The port returns `false` for missing and soft-deleted projects.
