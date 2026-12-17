<?php

declare(strict_types=1);

namespace App\Core\Project\Application\Project\ReadModel;

final readonly class ProjectView
{
    public function __construct(
        public string $id,
        public string $name,
    ) {
    }
}
