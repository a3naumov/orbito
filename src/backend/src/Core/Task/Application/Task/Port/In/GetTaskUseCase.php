<?php

declare(strict_types=1);

namespace App\Core\Task\Application\Task\Port\In;

use App\Core\Task\Application\Task\Exception\InvalidTaskId;
use App\Core\Task\Application\Task\Exception\TaskNotFound;
use App\Core\Task\Application\Task\Query\GetTask\GetTaskQuery;
use App\Core\Task\Application\Task\ReadModel\TaskView;

interface GetTaskUseCase
{
    /**
     * @throws InvalidTaskId
     * @throws TaskNotFound
     */
    public function execute(GetTaskQuery $query): TaskView;
}
