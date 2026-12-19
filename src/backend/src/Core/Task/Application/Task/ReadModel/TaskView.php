<?php

declare(strict_types=1);

namespace App\Core\Task\Application\Task\ReadModel;

final readonly class TaskView
{
    public function __construct(
        public string $id,
        public string $title,
    ) {
    }
}
