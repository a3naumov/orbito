<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Application\Task\UseCase\CreateTask;

use Orbito\Core\Task\Application\Project\Contract\ProjectState;
use Orbito\Core\Task\Application\Project\Contract\TaskProjectValidator;
use Orbito\Core\Task\Application\Task\Data\Mapper\TaskDataMapper;
use Orbito\Core\Task\Application\Task\Data\Model\TaskData;
use Orbito\Core\Task\Application\Task\Exception\TaskIdGenerationFailed;
use Orbito\Core\Task\Application\Task\Exception\TaskProjectLookupFailed;
use Orbito\Core\Task\Domain\Task\Entity\Task;
use Orbito\Core\Task\Domain\Task\Exception\InvalidTaskProject;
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
        private ProjectState $projectState,
        private TaskProjectValidator $projectValidator,
        private TaskDataMapper $mapper,
    ) {
    }

    /**
     * @throws InvalidTaskProject
     * @throws InvalidTaskTitle
     * @throws TaskIdGenerationFailed
     * @throws TaskProjectLookupFailed
     */
    public function handle(CreateTaskCommand $command): TaskData
    {
        $title = TaskTitle::fromString(value: $command->title);
        $projectId = $this->projectState->projectId() ?? throw new InvalidTaskProject(message: 'A project identifier is required.');

        $this->projectValidator->validate(projectId: $projectId);

        try {
            $id = $this->uuidGenerator->generate();
        } catch (UuidGenerationFailed $exception) {
            throw new TaskIdGenerationFailed(message: 'Could not generate a task identifier.', previous: $exception);
        }

        $task = new Task(
            id: $id,
            title: $title,
            projectId: $projectId,
        );
        $this->tasks->add(task: $task);

        return $this->mapper->fromDomain(task: $task);
    }
}
