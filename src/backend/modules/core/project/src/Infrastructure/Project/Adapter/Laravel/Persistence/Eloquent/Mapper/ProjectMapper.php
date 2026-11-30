<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Persistence\Eloquent\Mapper;

use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectName;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectName;
use Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Persistence\Eloquent\Model\ProjectModel;
use Orbito\Shared\Identity\Domain\Identifier\Exception\InvalidUuid;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class ProjectMapper
{
    public function fromDomain(Project $project): ProjectModel
    {
        $model = new ProjectModel();
        $model->id = $project->id->toString();
        $model->name = $project->name->toString();
        $model->user_id = $project->userId->toString();

        return $model;
    }

    /**
     * @throws InvalidStoredProject
     */
    public function toDomain(ProjectModel $model): Project
    {
        try {
            return new Project(
                id: Uuid::fromString(value: $model->id),
                name: ProjectName::fromString(value: $model->name),
                userId: Uuid::fromString(value: $model->user_id),
            );
        } catch (InvalidUuid|InvalidProjectName $exception) {
            throw new InvalidStoredProject(message: 'Stored project data is invalid.', previous: $exception);
        }
    }
}
