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
        public string $userId,
    ) {
    }

    public static function fromProject(Project $project): self
    {
        return new self(
            id: $project->id->toString(),
            name: $project->name->toString(),
            key: $project->key->toString(),
            description: $project->description?->toString(),
            userId: $project->userId->toString(),
        );
    }

    /**
     * @return array{id: string, name: string, key: string, description: string|null}
     */
    public function publicFields(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'key' => $this->key,
            'description' => $this->description,
        ];
    }
}
