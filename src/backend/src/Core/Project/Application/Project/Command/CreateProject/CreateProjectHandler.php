<?php

declare(strict_types=1);

namespace App\Core\Project\Application\Project\Command\CreateProject;

use App\Core\Project\Application\Project\Exception\InvalidProjectName;
use App\Core\Project\Application\Project\Exception\ProjectIdConflict;
use App\Core\Project\Application\Project\Exception\ProjectIdGenerationFailed;
use App\Core\Project\Application\Project\Port\In\CreateProjectUseCase;
use App\Core\Project\Domain\Project\Aggregate\Project;
use App\Core\Project\Domain\Project\Exception\ProjectIdAlreadyExists;
use App\Core\Project\Domain\Project\Exception\ProjectNameCannotBeBlank;
use App\Core\Project\Domain\Project\Port\Out\ProjectRepository;
use App\Core\Project\Domain\Project\ValueObject\ProjectId;
use App\Core\Project\Domain\Project\ValueObject\ProjectName;
use App\Shared\Identifier\Application\Uuid\Port\Out\UuidGenerator;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;

final readonly class CreateProjectHandler implements CreateProjectUseCase
{
    public function __construct(
        private ProjectRepository $projects,
        private UuidGenerator $uuidGenerator,
    ) {
    }

    /**
     * @throws InvalidProjectName
     * @throws ProjectIdGenerationFailed
     * @throws ProjectIdConflict
     */
    public function execute(CreateProjectCommand $command): CreateProjectResult
    {
        try {
            $name = new ProjectName($command->name);
            $id = new ProjectId($this->uuidGenerator->generate());
        } catch (ProjectNameCannotBeBlank $e) {
            throw new InvalidProjectName($e->getMessage(), previous: $e);
        } catch (InvalidUuidV7 $e) {
            throw new ProjectIdGenerationFailed('Could not generate a project ID.', previous: $e);
        }

        $project = Project::create($id, $name);

        try {
            $this->projects->add($project);
        } catch (ProjectIdAlreadyExists $e) {
            throw new ProjectIdConflict($e->getMessage(), previous: $e);
        }

        return new CreateProjectResult(
            id: $project->id->uuid->value,
            name: $project->name->value,
        );
    }
}
