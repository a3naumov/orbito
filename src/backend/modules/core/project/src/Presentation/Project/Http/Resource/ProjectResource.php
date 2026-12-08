<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Presentation\Project\Http\Resource;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Orbito\Core\Project\Application\Project\Data\Model\ProjectData;

/**
 * @property ProjectData $resource
 */
final class ProjectResource extends JsonResource
{
    /**
     * @return array{id: string, name: string, key: string, description: string|null}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'key' => $this->resource->key,
            'description' => $this->resource->description,
        ];
    }
}
