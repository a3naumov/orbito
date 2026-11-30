# User Integration

## Purpose

`orbito/integration-user` lets other integration packages check whether a user is active.

## Capabilities

- Look up an active user by UUID through the `UserLookup` port.
- Return `false` for missing and soft-deleted users.
- Report lookup failures through the port's `UserLookupFailed` exception.

## Setup

1. Add `"orbito/integration-user": "^0.1.0"` to the consuming integration package's Composer requirements. Laravel discovers the User Integration service provider.
2. Run `php bin/artisan migrate` from the backend root to apply the User migrations.

## Usage

Inject `UserLookup` into an integration adapter and pass a UUID from the Identity module.

```php
use Orbito\Integration\User\Port\User\UserLookup;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

$users = app(UserLookup::class);
$exists = $users->exists(id: Uuid::fromString(value: '00000000-0000-4000-8000-000000000001'));
```
