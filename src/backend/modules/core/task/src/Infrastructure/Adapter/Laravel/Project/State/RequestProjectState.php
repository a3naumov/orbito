<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Infrastructure\Adapter\Laravel\Project\State;

use Orbito\Core\Task\Application\Project\Contract\ProjectState;
use Orbito\Core\Task\Domain\Task\Exception\InvalidTaskProject;
use Orbito\Shared\Identity\Domain\Identifier\Exception\InvalidUuid;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class RequestProjectState implements ProjectState
{
    public function __construct(
        private string $headerName,
    ) {
    }

    public function projectId(): ?Uuid
    {
        $projectId = request()->headers->get($this->headerName);

        if (null === $projectId) {
            return null;
        }

        try {
            return Uuid::fromString(value: $projectId);
        } catch (InvalidUuid $exception) {
            throw new InvalidTaskProject(message: sprintf('The %s header must be a valid UUID.', $this->headerName), previous: $exception);
        }
    }
}
