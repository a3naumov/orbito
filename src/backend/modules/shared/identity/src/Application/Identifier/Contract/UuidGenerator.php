<?php

declare(strict_types=1);

namespace Orbito\Shared\Identity\Application\Identifier\Contract;

use Orbito\Shared\Identity\Application\Identifier\Exception\UuidGenerationFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface UuidGenerator
{
    /**
     * Generate a UUIDv7 identifier.
     *
     * @throws UuidGenerationFailed
     */
    public function generate(): Uuid;
}
