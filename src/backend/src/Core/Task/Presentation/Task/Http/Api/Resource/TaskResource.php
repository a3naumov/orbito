<?php

declare(strict_types=1);

namespace App\Core\Task\Presentation\Task\Http\Api\Resource;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class TaskResource
{
    public function __construct(
        #[SerializedName('id')]
        public string $id,

        #[SerializedName('title')]
        public string $title,
    ) {
    }
}
