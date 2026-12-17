<?php

declare(strict_types=1);

namespace App\Core\Project\Application\Project\Port\In;

use App\Core\Project\Application\Project\Command\DeleteProject\DeleteProjectCommand;
use App\Core\Project\Application\Project\Exception\InvalidProjectId;
use App\Core\Project\Application\Project\Exception\ProjectNotFound;

interface DeleteProjectUseCase
{
    /**
     * @throws InvalidProjectId
     * @throws ProjectNotFound
     */
    public function execute(DeleteProjectCommand $command): void;
}
