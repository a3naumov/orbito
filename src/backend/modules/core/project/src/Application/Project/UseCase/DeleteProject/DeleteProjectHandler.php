<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\DeleteProject;

use Orbito\Core\Project\Domain\Project\Exception\ProjectNotFound;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;

final readonly class DeleteProjectHandler
{
    public function __construct(
        private ProjectRepository $projects,
    ) {
    }

    /**
     * @throws ProjectNotFound
     */
    public function handle(DeleteProjectCommand $command): void
    {
        if (!$this->projects->delete(id: $command->id)) {
            throw new ProjectNotFound();
        }
    }
}
