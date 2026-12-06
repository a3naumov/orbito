<?php

declare(strict_types=1);

namespace Orbito\Core\User\Presentation\User\Http\Resource;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Orbito\Core\User\Domain\User\Entity\User;

/**
 * @property User $resource
 */
final class UserResource extends JsonResource
{
    /**
     * @return array{id: string, email: string, first_name: string|null, last_name: string|null}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id->toString(),
            'email' => $this->resource->email->toString(),
            'first_name' => $this->resource->firstName?->toString(),
            'last_name' => $this->resource->lastName?->toString(),
        ];
    }
}
