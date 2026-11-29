<?php

declare(strict_types=1);

namespace Orbito\Integration\Task\Adapter\Task;

use Orbito\Core\Task\Application\Project\Contract\TaskProjectValidator;
use Orbito\Core\Task\Application\Task\Exception\TaskProjectLookupFailed;
use Orbito\Core\Task\Domain\Task\Exception\InvalidTaskProject;
use Orbito\Integration\Project\Port\Project\Exception\ProjectLookupFailed;
use Orbito\Integration\Project\Port\Project\ProjectLookup;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class TaskProjectValidatorAdapter implements TaskProjectValidator
{
    public function __construct(
        private ProjectLookup $projects,
    ) {
    }

    public function validate(Uuid $projectId): void
    {
        try {
            $exists = $this->projects->exists(id: $projectId);
        } catch (ProjectLookupFailed $exception) {
            throw new TaskProjectLookupFailed(message: 'Could not validate the task project.', previous: $exception);
        }

        if (!$exists) {
            throw new InvalidTaskProject(message: 'The selected project does not exist.');
        }
    }
}
