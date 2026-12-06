<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\CreateProject;

final readonly class CreateProjectCommand
{
    public function __construct(
        public string $name,
        public string $key,
        public ?string $description,
    ) {
    }
}
