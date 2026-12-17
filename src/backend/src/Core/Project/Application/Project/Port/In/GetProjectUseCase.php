<?php

declare(strict_types=1);

namespace App\Core\Project\Application\Project\Port\In;

use App\Core\Project\Application\Project\Exception\InvalidProjectId;
use App\Core\Project\Application\Project\Exception\ProjectNotFound;
use App\Core\Project\Application\Project\Query\GetProject\GetProjectQuery;
use App\Core\Project\Application\Project\ReadModel\ProjectView;

interface GetProjectUseCase
{
    /**
     * @throws InvalidProjectId
     * @throws ProjectNotFound
     */
    public function execute(GetProjectQuery $query): ProjectView;
}
