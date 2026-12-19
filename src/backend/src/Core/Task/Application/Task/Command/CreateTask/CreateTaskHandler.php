<?php

declare(strict_types=1);

namespace App\Core\Task\Application\Task\Command\CreateTask;

use App\Core\Task\Application\Task\Exception\InvalidTaskTitle;
use App\Core\Task\Application\Task\Exception\TaskIdConflict;
use App\Core\Task\Application\Task\Exception\TaskIdGenerationFailed;
use App\Core\Task\Application\Task\Port\In\CreateTaskUseCase;
use App\Core\Task\Domain\Task\Aggregate\Task;
use App\Core\Task\Domain\Task\Exception\TaskIdAlreadyExists;
use App\Core\Task\Domain\Task\Exception\TaskTitleCannotBeBlank;
use App\Core\Task\Domain\Task\Port\Out\TaskRepository;
use App\Core\Task\Domain\Task\ValueObject\TaskId;
use App\Core\Task\Domain\Task\ValueObject\TaskTitle;
use App\Shared\Identifier\Application\Uuid\Port\Out\UuidGenerator;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;

final readonly class CreateTaskHandler implements CreateTaskUseCase
{
    public function __construct(
        private TaskRepository $tasks,
        private UuidGenerator $uuidGenerator,
    ) {
    }

    /**
     * @throws InvalidTaskTitle
     * @throws TaskIdGenerationFailed
     * @throws TaskIdConflict
     */
    public function execute(CreateTaskCommand $command): CreateTaskResult
    {
        try {
            $title = new TaskTitle($command->title);
            $id = new TaskId($this->uuidGenerator->generate());
        } catch (TaskTitleCannotBeBlank $e) {
            throw new InvalidTaskTitle($e->getMessage(), previous: $e);
        } catch (InvalidUuidV7 $e) {
            throw new TaskIdGenerationFailed('Could not generate a task ID.', previous: $e);
        }

        $task = Task::create($id, $title);

        try {
            $this->tasks->add($task);
        } catch (TaskIdAlreadyExists $e) {
            throw new TaskIdConflict($e->getMessage(), previous: $e);
        }

        return new CreateTaskResult(
            id: $task->id->uuid->value,
            title: $task->title->value,
        );
    }
}
