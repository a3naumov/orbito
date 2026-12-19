<?php

declare(strict_types=1);

namespace App\Core\Task\Application\Task\Command\CreateTask;

final readonly class CreateTaskResult
{
    public function __construct(
        public string $id,
        public string $title,
    ) {
    }
}
