<?php

declare(strict_types=1);

namespace App\Core\Task\Application\Task\Command\RenameTask;

use App\Core\Task\Application\Task\Exception\InvalidTaskId;
use App\Core\Task\Application\Task\Exception\InvalidTaskTitle;
use App\Core\Task\Application\Task\Exception\TaskNotFound;
use App\Core\Task\Application\Task\Port\In\RenameTaskUseCase;
use App\Core\Task\Domain\Task\Exception\TaskDoesNotExist;
use App\Core\Task\Domain\Task\Exception\TaskTitleCannotBeBlank;
use App\Core\Task\Domain\Task\Port\Out\TaskRepository;
use App\Core\Task\Domain\Task\ValueObject\TaskId;
use App\Core\Task\Domain\Task\ValueObject\TaskTitle;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;

final readonly class RenameTaskHandler implements RenameTaskUseCase
{
    public function __construct(
        private TaskRepository $tasks,
    ) {
    }

    /**
     * @throws InvalidTaskId
     * @throws InvalidTaskTitle
     * @throws TaskNotFound
     */
    public function execute(RenameTaskCommand $command): RenameTaskResult
    {
        try {
            $id = new TaskId(new UuidV7($command->id));
            $title = new TaskTitle($command->title);
        } catch (InvalidUuidV7 $e) {
            throw new InvalidTaskId('Task ID must be a valid UUIDv7.', previous: $e);
        } catch (TaskTitleCannotBeBlank $e) {
            throw new InvalidTaskTitle($e->getMessage(), previous: $e);
        }

        $task = $this->tasks->findById($id);

        if (null === $task) {
            throw new TaskNotFound('Task not found.');
        }

        $task->rename($title);

        try {
            $this->tasks->update($task);
        } catch (TaskDoesNotExist $e) {
            throw new TaskNotFound('Task not found.', previous: $e);
        }

        return new RenameTaskResult(
            id: $task->id->uuid->value,
            title: $task->title->value,
        );
    }
}
