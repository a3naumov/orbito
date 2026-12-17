<?php

declare(strict_types=1);

namespace App\Core\Project\Presentation\Project\Http\Api\Resource;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class ProjectResource
{
    public function __construct(
        #[SerializedName('id')]
        public string $id,

        #[SerializedName('name')]
        public string $name,
    ) {
    }
}
