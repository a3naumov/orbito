<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\Project;

use Orbito\Core\Project\Application\Project\UseCase\GetProject\GetProjectHandler;
use Orbito\Core\Project\Application\Project\UseCase\GetProject\GetProjectQuery;
use Orbito\Core\Project\Domain\Project\Exception\ProjectNotFound;
use Orbito\Integration\Project\Port\Project\Exception\ProjectLookupFailed;
use Orbito\Integration\Project\Port\Project\ProjectLookup;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class ProjectLookupAdapter implements ProjectLookup
{
    public function __construct(
        private GetProjectHandler $projects,
    ) {
    }

    public function exists(Uuid $id): bool
    {
        try {
            $this->projects->handle(query: new GetProjectQuery(id: $id));
        } catch (ProjectNotFound) {
            return false;
        } catch (\Throwable $exception) {
            throw new ProjectLookupFailed(message: 'Could not look up the project.', previous: $exception);
        }

        return true;
    }
}
