<?php

declare(strict_types=1);

namespace App\Core\Project\Application\Project\Port\In;

use App\Core\Project\Application\Project\Command\RenameProject\RenameProjectCommand;
use App\Core\Project\Application\Project\Command\RenameProject\RenameProjectResult;
use App\Core\Project\Application\Project\Exception\InvalidProjectId;
use App\Core\Project\Application\Project\Exception\InvalidProjectName;
use App\Core\Project\Application\Project\Exception\ProjectNotFound;

interface RenameProjectUseCase
{
    /**
     * @throws InvalidProjectId
     * @throws InvalidProjectName
     * @throws ProjectNotFound
     */
    public function execute(RenameProjectCommand $command): RenameProjectResult;
}
