<?php

declare(strict_types=1);

namespace App\Core\Project\Domain\Project\ValueObject;

use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;

final readonly class ProjectId
{
    public function __construct(public UuidV7 $uuid)
    {
    }

    public function equals(self $other): bool
    {
        return $this->uuid->value === $other->uuid->value;
    }
}
