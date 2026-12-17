<?php

declare(strict_types=1);

namespace App\Core\Project\Application\Project\Command\DeleteProject;

use App\Core\Project\Application\Project\Exception\InvalidProjectId;
use App\Core\Project\Application\Project\Exception\ProjectNotFound;
use App\Core\Project\Application\Project\Port\In\DeleteProjectUseCase;
use App\Core\Project\Domain\Project\Exception\ProjectDoesNotExist;
use App\Core\Project\Domain\Project\Port\Out\ProjectRepository;
use App\Core\Project\Domain\Project\ValueObject\ProjectId;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;

final readonly class DeleteProjectHandler implements DeleteProjectUseCase
{
    public function __construct(
        private ProjectRepository $projects,
    ) {
    }

    /**
     * @throws InvalidProjectId
     * @throws ProjectNotFound
     */
    public function execute(DeleteProjectCommand $command): void
    {
        try {
            $id = new ProjectId(new UuidV7($command->id));
        } catch (InvalidUuidV7 $e) {
            throw new InvalidProjectId('Project ID must be a valid UUIDv7.', previous: $e);
        }

        $project = $this->projects->findById($id);

        if (null === $project) {
            throw new ProjectNotFound('Project not found.');
        }

        try {
            $this->projects->delete($project);
        } catch (ProjectDoesNotExist $e) {
            throw new ProjectNotFound('Project not found.', previous: $e);
        }
    }
}
