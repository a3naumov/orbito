# User Integration

## Purpose

`orbito/integration-user` exposes user lookups, current-user resolution, and credential verification to other integration packages.

## Capabilities

- Check whether a user identified by UUID exists through `UserLookup`.
- Look up the current user's UUID through `CurrentUser`. User gets the authenticated identity from the `AuthenticatedUser` port implemented by Auth Integration.
- Supply Project Integration's `CurrentUser` port for authenticated project operations and search.
- Verify an email and password through `UserCredentialVerifier`. A successful verification returns the user's UUID.
- Report technical failures through the exception declared by each port.

## Setup

1. Add `"orbito/integration-user": "^0.1.0"` to the consuming integration package's Composer requirements. Laravel discovers the User Integration service provider.
2. Run `php bin/artisan migrate` from the backend root to apply the User migrations.
3. Install [Auth Integration](../auth/README.md) to supply the current identity from the JWT guard.

## Usage

Inject `UserLookup` into an integration adapter and pass a UUID from the Identity module.

```php
use Orbito\Integration\User\Port\User\UserLookup;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

$users = app(UserLookup::class);
$exists = $users->exists(id: Uuid::fromString(value: '00000000-0000-4000-8000-000000000001'));
```

To look up the current user, inject `Orbito\Integration\User\Port\User\CurrentUser` and call `userId()`. The port returns a UUID for an existing authenticated user, or `null` when there is no current user.
