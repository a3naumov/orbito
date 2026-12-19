<?php

declare(strict_types=1);

namespace App\Core\Task\Application\Task\Query\GetTask;

use App\Core\Task\Application\Task\Exception\InvalidTaskId;
use App\Core\Task\Application\Task\Exception\TaskNotFound;
use App\Core\Task\Application\Task\Port\In\GetTaskUseCase;
use App\Core\Task\Application\Task\Port\Out\TaskReadRepository;
use App\Core\Task\Application\Task\ReadModel\TaskView;
use App\Core\Task\Domain\Task\ValueObject\TaskId;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;

final readonly class GetTaskHandler implements GetTaskUseCase
{
    public function __construct(
        private TaskReadRepository $tasks,
    ) {
    }

    /**
     * @throws InvalidTaskId
     * @throws TaskNotFound
     */
    public function execute(GetTaskQuery $query): TaskView
    {
        try {
            $id = new TaskId(new UuidV7($query->id));
        } catch (InvalidUuidV7 $e) {
            throw new InvalidTaskId('Task ID must be a valid UUIDv7.', previous: $e);
        }

        $task = $this->tasks->findById($id);

        if (null === $task) {
            throw new TaskNotFound('Task not found.');
        }

        return $task;
    }
}
