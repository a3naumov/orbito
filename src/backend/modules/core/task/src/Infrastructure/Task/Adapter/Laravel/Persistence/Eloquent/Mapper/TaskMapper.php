<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Infrastructure\Task\Adapter\Laravel\Persistence\Eloquent\Mapper;

use Orbito\Core\Task\Domain\Task\Entity\Task;
use Orbito\Core\Task\Domain\Task\Exception\InvalidStoredTask;
use Orbito\Core\Task\Domain\Task\Exception\InvalidTaskTitle;
use Orbito\Core\Task\Domain\Task\ValueObject\TaskTitle;
use Orbito\Core\Task\Infrastructure\Task\Adapter\Laravel\Persistence\Eloquent\Model\TaskModel;
use Orbito\Shared\Identity\Domain\Identifier\Exception\InvalidUuid;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class TaskMapper
{
    public function fromDomain(Task $task): TaskModel
    {
        $model = new TaskModel();
        $model->id = $task->id->toString();
        $model->title = $task->title->toString();
        $model->project_id = $task->projectId->toString();

        return $model;
    }

    /**
     * @throws InvalidStoredTask
     */
    public function toDomain(TaskModel $model): Task
    {
        try {
            return new Task(
                id: Uuid::fromString(value: $model->id),
                title: TaskTitle::fromString(value: $model->title),
                projectId: Uuid::fromString(value: $model->project_id),
            );
        } catch (InvalidUuid|InvalidTaskTitle $exception) {
            throw new InvalidStoredTask(message: 'Stored task data is invalid.', previous: $exception);
        }
    }
}
