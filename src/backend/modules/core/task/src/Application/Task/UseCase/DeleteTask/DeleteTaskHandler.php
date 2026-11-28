<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Application\Task\UseCase\DeleteTask;

use Orbito\Core\Task\Domain\Task\Repository\TaskRepository;

final readonly class DeleteTaskHandler
{
    public function __construct(
        private TaskRepository $tasks,
    ) {
    }

    public function handle(DeleteTaskCommand $command): void
    {
        $this->tasks->delete(id: $command->id);
    }
}
