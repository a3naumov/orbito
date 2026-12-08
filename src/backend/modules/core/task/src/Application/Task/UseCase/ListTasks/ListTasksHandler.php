<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Application\Task\UseCase\ListTasks;

use Orbito\Core\Task\Application\Task\Data\Mapper\TaskDataMapper;
use Orbito\Core\Task\Application\Task\Data\Model\TaskData;
use Orbito\Core\Task\Domain\Task\Exception\InvalidStoredTask;
use Orbito\Core\Task\Domain\Task\Exception\TaskReadFailed;
use Orbito\Core\Task\Domain\Task\Repository\TaskRepository;

final readonly class ListTasksHandler
{
    public function __construct(
        private TaskRepository $tasks,
        private TaskDataMapper $mapper,
    ) {
    }

    /**
     * @return list<TaskData>
     *
     * @throws InvalidStoredTask
     * @throws TaskReadFailed
     */
    public function handle(ListTasksQuery $query): array
    {
        return array_map($this->mapper->fromDomain(...), $this->tasks->all());
    }
}
