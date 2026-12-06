<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Presentation\Project\Http\Resource;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Orbito\Core\Project\Domain\Project\Entity\Project;

/**
 * @property Project $resource
 */
final class ProjectResource extends JsonResource
{
    /**
     * @return array{id: string, name: string, key: string, description: string|null, user_id: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id->toString(),
            'name' => $this->resource->name->toString(),
            'key' => $this->resource->key->toString(),
            'description' => $this->resource->description?->toString(),
            'user_id' => $this->resource->userId->toString(),
        ];
    }
}
