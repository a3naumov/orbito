<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\Data\Mapper;

use Orbito\Core\Project\Application\Project\Data\Model\ProjectData;
use Orbito\Core\Project\Domain\Project\Entity\Project;

final readonly class ProjectDataMapper
{
    public function fromDomain(Project $project): ProjectData
    {
        return new ProjectData(
            id: $project->id->toString(),
            userId: $project->userId->toString(),
            name: $project->name->toString(),
            key: $project->key->toString(),
            description: $project->description?->toString(),
        );
    }
}
