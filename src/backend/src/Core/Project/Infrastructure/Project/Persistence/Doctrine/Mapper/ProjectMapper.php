<?php

declare(strict_types=1);

namespace App\Core\Project\Infrastructure\Project\Persistence\Doctrine\Mapper;

use App\Core\Project\Domain\Project\Aggregate\Project;
use App\Core\Project\Domain\Project\Exception\ProjectNameCannotBeBlank;
use App\Core\Project\Domain\Project\ValueObject\ProjectId;
use App\Core\Project\Domain\Project\ValueObject\ProjectName;
use App\Core\Project\Infrastructure\Project\Persistence\Doctrine\Model\ProjectModel;
use App\Shared\Identifier\Domain\Uuid\Exception\InvalidUuidV7;
use App\Shared\Identifier\Domain\Uuid\ValueObject\UuidV7;

final readonly class ProjectMapper
{
    public function toModel(Project $project): ProjectModel
    {
        return new ProjectModel(
            id: $project->id->uuid->value,
            name: $project->name->value,
        );
    }

    /**
     * @throws InvalidUuidV7
     * @throws ProjectNameCannotBeBlank
     */
    public function toDomain(ProjectModel $model): Project
    {
        return Project::reconstitute(
            id: new ProjectId(new UuidV7($model->id)),
            name: new ProjectName($model->name),
        );
    }
}
