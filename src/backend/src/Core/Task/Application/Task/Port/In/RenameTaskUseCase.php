<?php

declare(strict_types=1);

namespace App\Core\Task\Application\Task\Port\In;

use App\Core\Task\Application\Task\Command\RenameTask\RenameTaskCommand;
use App\Core\Task\Application\Task\Command\RenameTask\RenameTaskResult;
use App\Core\Task\Application\Task\Exception\InvalidTaskId;
use App\Core\Task\Application\Task\Exception\InvalidTaskTitle;
use App\Core\Task\Application\Task\Exception\TaskNotFound;

interface RenameTaskUseCase
{
    /**
     * @throws InvalidTaskId
     * @throws InvalidTaskTitle
     * @throws TaskNotFound
     */
    public function execute(RenameTaskCommand $command): RenameTaskResult;
}
