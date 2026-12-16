<?php

declare(strict_types=1);

namespace App\Core\Project\Application\Project\Command\CreateProject;

final readonly class CreateProjectCommand
{
    public function __construct(public string $name)
    {
    }
}
