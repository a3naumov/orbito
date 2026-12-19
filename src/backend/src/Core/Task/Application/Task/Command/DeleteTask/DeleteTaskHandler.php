<?php

declare(strict_types=1);

namespace App\Core\Task\Application\Task\Command\DeleteTask;

use App\Core\Task\Application\Task\Exception\InvalidTaskId;
use App\Core\Task\Application\Task\Exception\TaskNotFound;
use App\Core\Task\Application\Task\Port\In\DeleteTaskUseCase;
use App\Core\Task\Domain\Task\Exception\TaskDoesNotExist;
use App\Core\Task\Domain\Task\Port\Out\TaskRepository;
use App\Core\Task\Domain\Task\ValueObject\TaskId;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;

final readonly class DeleteTaskHandler implements DeleteTaskUseCase
{
    public function __construct(
        private TaskRepository $tasks,
    ) {
    }

    /**
     * @throws InvalidTaskId
     * @throws TaskNotFound
     */
    public function execute(DeleteTaskCommand $command): void
    {
        try {
            $id = new TaskId(new UuidV7($command->id));
        } catch (InvalidUuidV7 $e) {
            throw new InvalidTaskId('Task ID must be a valid UUIDv7.', previous: $e);
        }

        $task = $this->tasks->findById($id);

        if (null === $task) {
            throw new TaskNotFound('Task not found.');
        }

        try {
            $this->tasks->delete($task);
        } catch (TaskDoesNotExist $e) {
            throw new TaskNotFound('Task not found.', previous: $e);
        }
    }
}
