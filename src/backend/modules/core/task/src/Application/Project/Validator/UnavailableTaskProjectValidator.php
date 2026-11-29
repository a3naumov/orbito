<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Application\Project\Validator;

use Orbito\Core\Task\Application\Project\Contract\TaskProjectValidator;
use Orbito\Core\Task\Domain\Task\Exception\InvalidTaskProject;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class UnavailableTaskProjectValidator implements TaskProjectValidator
{
    public function validate(Uuid $projectId): void
    {
        throw new InvalidTaskProject(message: 'Project assignment is unavailable. Install the orbito/integration-task Composer package.');
    }
}
