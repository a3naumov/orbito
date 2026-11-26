<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\Adapter\Laravel\Persistence\Eloquent\Mapper;

use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectName;
use Orbito\Core\Project\Infrastructure\Adapter\Laravel\Persistence\Eloquent\Model\ProjectModel;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class ProjectMapper
{
    public function fromDomain(Project $project): ProjectModel
    {
        $model = new ProjectModel();
        $model->id = $project->id->toString();
        $model->name = $project->name->toString();

        return $model;
    }

    public function toDomain(ProjectModel $model): Project
    {
        return new Project(
            id: Uuid::fromString(value: $model->id),
            name: ProjectName::fromString(value: $model->name),
        );
    }
}
