<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Application\Task\Data\Mapper;

use Orbito\Core\Task\Application\Task\Data\Model\TaskData;
use Orbito\Core\Task\Domain\Task\Entity\Task;

final readonly class TaskDataMapper
{
    public function fromDomain(Task $task): TaskData
    {
        return new TaskData(
            id: $task->id->toString(),
            title: $task->title->toString(),
            projectId: $task->projectId->toString(),
        );
    }
}
