<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Application\Task\UseCase\UpdateTask;

use Orbito\Core\Task\Application\Task\Data\Mapper\TaskDataMapper;
use Orbito\Core\Task\Application\Task\Data\Model\TaskData;
use Orbito\Core\Task\Domain\Task\Entity\Task;
use Orbito\Core\Task\Domain\Task\Exception\InvalidStoredTask;
use Orbito\Core\Task\Domain\Task\Exception\InvalidTaskTitle;
use Orbito\Core\Task\Domain\Task\Exception\TaskNotFound;
use Orbito\Core\Task\Domain\Task\Repository\TaskRepository;
use Orbito\Core\Task\Domain\Task\ValueObject\TaskTitle;

final readonly class UpdateTaskHandler
{
    public function __construct(
        private TaskRepository $tasks,
        private TaskDataMapper $mapper,
    ) {
    }

    /**
     * @throws InvalidStoredTask
     * @throws InvalidTaskTitle
     * @throws TaskNotFound
     */
    public function handle(UpdateTaskCommand $command): TaskData
    {
        $title = TaskTitle::fromString(value: $command->title);
        $task = $this->tasks->find(id: $command->id) ?? throw new TaskNotFound();

        $updatedTask = new Task(
            id: $task->id,
            title: $title,
            projectId: $task->projectId,
        );

        if (!$this->tasks->save(task: $updatedTask)) {
            throw new TaskNotFound();
        }

        return $this->mapper->fromDomain(task: $updatedTask);
    }
}
