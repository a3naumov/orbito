<?php

declare(strict_types=1);

namespace App\Core\Project\Presentation\Project\Http\Api\Mapper;

use App\Core\Project\Application\Project\Command\CreateProject\CreateProjectResult;
use App\Core\Project\Application\Project\Command\RenameProject\RenameProjectResult;
use App\Core\Project\Application\Project\ReadModel\ProjectView;
use App\Core\Project\Presentation\Project\Http\Api\Resource\ProjectResource;

final readonly class ProjectResourceMapper
{
    public function fromCreateProjectResult(CreateProjectResult $result): ProjectResource
    {
        return new ProjectResource(
            id: $result->id,
            name: $result->name,
        );
    }

    public function fromProjectView(ProjectView $view): ProjectResource
    {
        return new ProjectResource(
            id: $view->id,
            name: $view->name,
        );
    }

    public function fromRenameProjectResult(RenameProjectResult $result): ProjectResource
    {
        return new ProjectResource(
            id: $result->id,
            name: $result->name,
        );
    }
}
