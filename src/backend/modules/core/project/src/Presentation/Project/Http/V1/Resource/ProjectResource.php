<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Presentation\Project\Http\V1\Resource;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Orbito\Core\Project\Domain\Project\Entity\Project;

/**
 * @property Project $resource
 */
final class ProjectResource extends JsonResource
{
    /**
     * @return array{id: string, name: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id->toString(),
            'name' => $this->resource->name->toString(),
        ];
    }
}
