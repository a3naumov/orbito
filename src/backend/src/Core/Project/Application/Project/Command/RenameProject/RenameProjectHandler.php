<?php

declare(strict_types=1);

namespace App\Core\Project\Application\Project\Command\RenameProject;

use App\Core\Project\Application\Project\Exception\InvalidProjectId;
use App\Core\Project\Application\Project\Exception\InvalidProjectName;
use App\Core\Project\Application\Project\Exception\ProjectNotFound;
use App\Core\Project\Application\Project\Port\In\RenameProjectUseCase;
use App\Core\Project\Domain\Project\Exception\ProjectDoesNotExist;
use App\Core\Project\Domain\Project\Exception\ProjectNameCannotBeBlank;
use App\Core\Project\Domain\Project\Port\Out\ProjectRepository;
use App\Core\Project\Domain\Project\ValueObject\ProjectId;
use App\Core\Project\Domain\Project\ValueObject\ProjectName;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;

final readonly class RenameProjectHandler implements RenameProjectUseCase
{
    public function __construct(
        private ProjectRepository $projects,
    ) {
    }

    /**
     * @throws InvalidProjectId
     * @throws InvalidProjectName
     * @throws ProjectNotFound
     */
    public function execute(RenameProjectCommand $command): RenameProjectResult
    {
        try {
            $id = new ProjectId(new UuidV7($command->id));
            $name = new ProjectName($command->name);
        } catch (InvalidUuidV7 $e) {
            throw new InvalidProjectId('Project ID must be a valid UUIDv7.', previous: $e);
        } catch (ProjectNameCannotBeBlank $e) {
            throw new InvalidProjectName($e->getMessage(), previous: $e);
        }

        $project = $this->projects->findById($id);

        if (null === $project) {
            throw new ProjectNotFound('Project not found.');
        }

        $project->rename($name);

        try {
            $this->projects->update($project);
        } catch (ProjectDoesNotExist $e) {
            throw new ProjectNotFound('Project not found.', previous: $e);
        }

        return new RenameProjectResult(
            id: $project->id->uuid->value,
            name: $project->name->value,
        );
    }
}
