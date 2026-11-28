<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Application\Task\UseCase\CreateTask;

final readonly class CreateTaskCommand
{
    public function __construct(
        public string $title,
    ) {
    }
}
