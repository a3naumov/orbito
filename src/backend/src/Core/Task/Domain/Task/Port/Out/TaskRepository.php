<?php

declare(strict_types=1);

namespace App\Core\Task\Domain\Task\Port\Out;

use App\Core\Task\Domain\Task\Aggregate\Task;
use App\Core\Task\Domain\Task\Exception\TaskDoesNotExist;
use App\Core\Task\Domain\Task\Exception\TaskIdAlreadyExists;
use App\Core\Task\Domain\Task\ValueObject\TaskId;

interface TaskRepository
{
    public function findById(TaskId $id): ?Task;

    /**
     * @throws TaskIdAlreadyExists
     */
    public function add(Task $task): void;

    /**
     * @throws TaskDoesNotExist
     */
    public function update(Task $task): void;

    /**
     * @throws TaskDoesNotExist
     */
    public function delete(Task $task): void;
}
