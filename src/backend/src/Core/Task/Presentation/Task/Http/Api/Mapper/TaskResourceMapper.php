<?php

declare(strict_types=1);

namespace App\Core\Task\Presentation\Task\Http\Api\Mapper;

use App\Core\Task\Application\Task\Command\CreateTask\CreateTaskResult;
use App\Core\Task\Application\Task\Command\RenameTask\RenameTaskResult;
use App\Core\Task\Application\Task\ReadModel\TaskView;
use App\Core\Task\Presentation\Task\Http\Api\Resource\TaskResource;

final readonly class TaskResourceMapper
{
    public function fromCreateTaskResult(CreateTaskResult $result): TaskResource
    {
        return new TaskResource(
            id: $result->id,
            title: $result->title,
        );
    }

    public function fromTaskView(TaskView $view): TaskResource
    {
        return new TaskResource(
            id: $view->id,
            title: $view->title,
        );
    }

    public function fromRenameTaskResult(RenameTaskResult $result): TaskResource
    {
        return new TaskResource(
            id: $result->id,
            title: $result->title,
        );
    }
}
