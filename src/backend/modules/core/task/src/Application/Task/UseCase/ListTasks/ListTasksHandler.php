<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Application\Task\UseCase\ListTasks;

use Orbito\Core\Task\Domain\Task\Entity\Task;
use Orbito\Core\Task\Domain\Task\Exception\InvalidStoredTask;
use Orbito\Core\Task\Domain\Task\Exception\TaskReadFailed;
use Orbito\Core\Task\Domain\Task\Repository\TaskRepository;

final readonly class ListTasksHandler
{
    public function __construct(
        private TaskRepository $tasks,
    ) {
    }

    /**
     * @return list<Task>
     *
     * @throws InvalidStoredTask
     * @throws TaskReadFailed
     */
    public function handle(ListTasksQuery $query): array
    {
        return $this->tasks->all();
    }
}
