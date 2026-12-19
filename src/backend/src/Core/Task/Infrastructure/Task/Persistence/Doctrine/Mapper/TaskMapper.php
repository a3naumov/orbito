<?php

declare(strict_types=1);

namespace App\Core\Task\Infrastructure\Task\Persistence\Doctrine\Mapper;

use App\Core\Task\Domain\Task\Aggregate\Task;
use App\Core\Task\Domain\Task\Exception\TaskTitleCannotBeBlank;
use App\Core\Task\Domain\Task\ValueObject\TaskId;
use App\Core\Task\Domain\Task\ValueObject\TaskTitle;
use App\Core\Task\Infrastructure\Task\Persistence\Doctrine\Model\TaskModel;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;

final readonly class TaskMapper
{
    public function toModel(Task $task): TaskModel
    {
        return new TaskModel(
            id: $task->id->uuid->value,
            title: $task->title->value,
        );
    }

    /**
     * @throws InvalidUuidV7
     * @throws TaskTitleCannotBeBlank
     */
    public function toDomain(TaskModel $model): Task
    {
        return Task::reconstitute(
            id: new TaskId(new UuidV7($model->id)),
            title: new TaskTitle($model->title),
        );
    }
}
