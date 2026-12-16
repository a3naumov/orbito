<?php

declare(strict_types=1);

namespace App\Core\Project\Application\Project\Command\CreateProject;

final readonly class CreateProjectResult
{
    public function __construct(
        public string $id,
        public string $name,
    ) {
    }
}
