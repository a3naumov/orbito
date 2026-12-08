<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\Data\Model;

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
}
