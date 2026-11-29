<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Presentation\Task\Http\V1\Resource;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Orbito\Core\Task\Domain\Task\Entity\Task;

/**
 * @property Task $resource
 */
final class TaskResource extends JsonResource
{
    /**
     * @return array{id: string, title: string, project_id: string|null}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id->toString(),
            'title' => $this->resource->title->toString(),
            'project_id' => $this->resource->projectId?->toString(),
        ];
    }
}
