<?php

declare(strict_types=1);

namespace Orbito\Shared\Identity\Infrastructure\Adapter\Ramsey;

use Orbito\Shared\Identity\Application\Identifier\Contract\UuidGenerator;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;
use Ramsey\Uuid\Uuid as RamseyUuid;

final readonly class RamseyUuidGenerator implements UuidGenerator
{
    public function generate(): Uuid
    {
        return Uuid::fromString(value: RamseyUuid::uuid7()->toString());
    }
}
