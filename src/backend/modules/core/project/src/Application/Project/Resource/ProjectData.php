<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\Resource;

use Orbito\Core\Project\Domain\Project\Entity\Project;

final readonly class ProjectData
{
    public function __construct(
        public string $id,
        public string $name,
        public string $key,
        public ?string $description,
    ) {
    }

    public static function fromProject(Project $project): self
    {
        return new self(
            id: $project->id->toString(),
            name: $project->name->toString(),
            key: $project->key->toString(),
            description: $project->description?->toString(),
        );
    }
}
