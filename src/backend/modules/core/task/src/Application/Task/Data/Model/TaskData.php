<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Application\Task\Data\Model;

final readonly class TaskData
{
    public function __construct(
        public string $id,
        public string $title,
        public string $projectId,
    ) {
    }
}
