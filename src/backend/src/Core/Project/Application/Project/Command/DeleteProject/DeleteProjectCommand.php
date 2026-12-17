<?php

declare(strict_types=1);

namespace App\Core\Project\Application\Project\Command\DeleteProject;

final readonly class DeleteProjectCommand
{
    public function __construct(public string $id)
    {
    }
}
