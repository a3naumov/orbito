<?php

declare(strict_types=1);

namespace App\Core\Project\Application\Project\Port\In;

use App\Core\Project\Application\Project\Command\CreateProject\CreateProjectCommand;
use App\Core\Project\Application\Project\Command\CreateProject\CreateProjectResult;
use App\Core\Project\Application\Project\Exception\InvalidProjectName;
use App\Core\Project\Application\Project\Exception\ProjectIdConflict;
use App\Core\Project\Application\Project\Exception\ProjectIdGenerationFailed;

interface CreateProjectUseCase
{
    /**
     * @throws InvalidProjectName
     * @throws ProjectIdGenerationFailed
     * @throws ProjectIdConflict
     */
    public function execute(CreateProjectCommand $command): CreateProjectResult;
}
