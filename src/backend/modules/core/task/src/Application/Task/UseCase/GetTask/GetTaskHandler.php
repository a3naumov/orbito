<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Application\Task\UseCase\GetTask;

use Orbito\Core\Task\Application\Task\Data\Mapper\TaskDataMapper;
use Orbito\Core\Task\Application\Task\Data\Model\TaskData;
use Orbito\Core\Task\Domain\Task\Exception\InvalidStoredTask;
use Orbito\Core\Task\Domain\Task\Exception\TaskNotFound;
use Orbito\Core\Task\Domain\Task\Repository\TaskRepository;

final readonly class GetTaskHandler
{
    public function __construct(
        private TaskRepository $tasks,
        private TaskDataMapper $mapper,
    ) {
    }

    /**
     * @throws InvalidStoredTask
     * @throws TaskNotFound
     */
    public function handle(GetTaskQuery $query): TaskData
    {
        $task = $this->tasks->find(id: $query->id) ?? throw new TaskNotFound();

        return $this->mapper->fromDomain(task: $task);
    }
}
