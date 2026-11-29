<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Domain\Task\Entity;

use Orbito\Core\Task\Domain\Task\ValueObject\TaskTitle;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class Task
{
    public function __construct(
        public Uuid $id,
        public TaskTitle $title,
        public ?Uuid $projectId = null,
    ) {
    }
}
