<?php

declare(strict_types=1);

namespace App\Core\Task\Application\Task\Port\In;

use App\Core\Task\Application\Task\Command\CreateTask\CreateTaskCommand;
use App\Core\Task\Application\Task\Command\CreateTask\CreateTaskResult;
use App\Core\Task\Application\Task\Exception\InvalidTaskTitle;
use App\Core\Task\Application\Task\Exception\TaskIdConflict;
use App\Core\Task\Application\Task\Exception\TaskIdGenerationFailed;

interface CreateTaskUseCase
{
    /**
     * @throws InvalidTaskTitle
     * @throws TaskIdGenerationFailed
     * @throws TaskIdConflict
     */
    public function execute(CreateTaskCommand $command): CreateTaskResult;
}
