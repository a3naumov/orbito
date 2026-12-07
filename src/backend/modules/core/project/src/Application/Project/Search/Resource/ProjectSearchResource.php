<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\Search\Resource;

use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;

final readonly class ProjectSearchResource implements SearchResource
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
     * @return array{user_id: string, name: string, key: string, description: string|null}
     */
    public function toIndexResource(): array
    {
        return [
            'user_id' => $this->userId,
            'name' => $this->name,
            'key' => $this->key,
            'description' => $this->description,
        ];
    }
}
