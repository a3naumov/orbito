<?php

declare(strict_types=1);

namespace App\Core\Project\Application\Project\Command\RenameProject;

final readonly class RenameProjectCommand
{
    public function __construct(
        public string $id,
        public string $name,
    ) {
    }
}
