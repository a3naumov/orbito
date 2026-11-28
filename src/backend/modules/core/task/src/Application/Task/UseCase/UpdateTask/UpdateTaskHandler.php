<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Application\Task\UseCase\UpdateTask;

use Orbito\Core\Task\Domain\Task\Entity\Task;
use Orbito\Core\Task\Domain\Task\Exception\InvalidTaskTitle;
use Orbito\Core\Task\Domain\Task\Exception\TaskNotFound;
use Orbito\Core\Task\Domain\Task\Repository\TaskRepository;
use Orbito\Core\Task\Domain\Task\ValueObject\TaskTitle;

final readonly class UpdateTaskHandler
{
    public function __construct(
        private TaskRepository $tasks,
    ) {
    }

    /**
     * @throws InvalidTaskTitle
     * @throws TaskNotFound
     */
    public function handle(UpdateTaskCommand $command): Task
    {
        $task = new Task(
            id: $command->id,
            title: TaskTitle::fromString(value: $command->title),
        );

        if (!$this->tasks->update(task: $task)) {
            throw new TaskNotFound();
        }

        return $task;
    }
}
