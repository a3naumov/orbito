<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Application\Project\Contract;

use Orbito\Core\Task\Application\Task\Exception\TaskProjectLookupFailed;
use Orbito\Core\Task\Domain\Task\Exception\InvalidTaskProject;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface TaskProjectValidator
{
    /**
     * @throws InvalidTaskProject
     * @throws TaskProjectLookupFailed
     */
    public function validate(Uuid $projectId): void;
}
