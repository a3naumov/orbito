<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Presentation\Task\Http\Resource;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Orbito\Core\Task\Application\Task\Data\Model\TaskData;

/**
 * @property TaskData $resource
 */
final class TaskResource extends JsonResource
{
    /**
     * @return array{id: string, title: string, project_id: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'title' => $this->resource->title,
            'project_id' => $this->resource->projectId,
        ];
    }
}
