# Identity

## Purpose

`orbito/shared-identity` provides a shared UUID value object and generator for backend modules. Use `Uuid` in domain and application code and convert it at HTTP and persistence boundaries.

## Capabilities

- Parse UUID strings in `8-4-4-4-12` form with `Uuid::fromString()` and get the canonical lowercase string with `Uuid::toString()`.
- Generate UUIDv7 entity identifiers as `Uuid` objects with `UuidGenerator::generate()`.
- Supply a test implementation of `UuidGenerator` when a test needs a known ID.

## Setup

1. Add `"orbito/shared-identity": "^0.1.0"` to the consuming module's Composer `require` section. Install or update the consuming module through the host application's Composer project.
2. Type-hint `Orbito\Shared\Identity\Application\Identifier\Contract\UuidGenerator` in the application's handler constructor. Laravel discovers `IdentityServiceProvider` and binds the interface to `RamseyUuidGenerator`.

## Usage

Resolve the generator from the Laravel container, generate a UUIDv7, and convert it to and from its string representation.

```php
use Orbito\Shared\Identity\Application\Identifier\Contract\UuidGenerator;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

$generator = app(UuidGenerator::class);
$id = $generator->generate();

$storedId = $id->toString();
$restoredId = Uuid::fromString(value: $storedId);
```
