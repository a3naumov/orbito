<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Application\Task\UseCase\CreateTask;

use Orbito\Core\Task\Application\Task\Exception\TaskIdGenerationFailed;
use Orbito\Core\Task\Domain\Task\Entity\Task;
use Orbito\Core\Task\Domain\Task\Exception\InvalidTaskTitle;
use Orbito\Core\Task\Domain\Task\Repository\TaskRepository;
use Orbito\Core\Task\Domain\Task\ValueObject\TaskTitle;
use Orbito\Shared\Identity\Application\Identifier\Contract\UuidGenerator;
use Orbito\Shared\Identity\Application\Identifier\Exception\UuidGenerationFailed;

final readonly class CreateTaskHandler
{
    public function __construct(
        private TaskRepository $tasks,
        private UuidGenerator $uuidGenerator,
    ) {
    }

    /**
     * @throws InvalidTaskTitle
     * @throws TaskIdGenerationFailed
     */
    public function handle(CreateTaskCommand $command): Task
    {
        try {
            $id = $this->uuidGenerator->generate();
        } catch (UuidGenerationFailed $exception) {
            throw new TaskIdGenerationFailed(message: 'Could not generate a task identifier.', previous: $exception);
        }

        $task = new Task(
            id: $id,
            title: TaskTitle::fromString(value: $command->title),
        );
        $this->tasks->add(task: $task);

        return $task;
    }
}
