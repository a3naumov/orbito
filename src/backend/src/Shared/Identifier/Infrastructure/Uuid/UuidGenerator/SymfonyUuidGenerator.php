<?php

declare(strict_types=1);

namespace App\Shared\Identifier\Infrastructure\Uuid\UuidGenerator;

use App\Shared\Identifier\Application\Uuid\Port\Out\UuidGenerator;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;
use Symfony\Component\Uid\UuidV7 as SymfonyUuidV7;

final readonly class SymfonyUuidGenerator implements UuidGenerator
{
    /**
     * @throws InvalidUuidV7
     */
    public function generate(): UuidV7
    {
        return new UuidV7(value: SymfonyUuidV7::generate());
    }
}
