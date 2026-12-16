<?php

declare(strict_types=1);

namespace App\Shared\Identifier\Application\Uuid\Port\Out;

use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;

interface UuidGenerator
{
    /**
     * @throws InvalidUuidV7
     */
    public function generate(): UuidV7;
}
