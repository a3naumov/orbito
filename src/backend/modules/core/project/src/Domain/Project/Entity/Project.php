<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Domain\Project\Entity;

use Orbito\Core\Project\Domain\Project\ValueObject\ProjectName;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class Project
{
    public function __construct(
        public Uuid $id,
        public ProjectName $name,
        public Uuid $userId,
    ) {
    }
}
