<?php

declare(strict_types=1);

namespace App\Core\Task\Application\Task\Port\In;

use App\Core\Task\Application\Task\Command\DeleteTask\DeleteTaskCommand;
use App\Core\Task\Application\Task\Exception\InvalidTaskId;
use App\Core\Task\Application\Task\Exception\TaskNotFound;

interface DeleteTaskUseCase
{
    /**
     * @throws InvalidTaskId
     * @throws TaskNotFound
     */
    public function execute(DeleteTaskCommand $command): void;
}
