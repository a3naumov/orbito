<?php

declare(strict_types=1);

namespace App\Core\Task\Application\Task\Port\Out;

use App\Core\Task\Application\Task\ReadModel\TaskView;
use App\Core\Task\Domain\Task\ValueObject\TaskId;

interface TaskReadRepository
{
    public function findById(TaskId $id): ?TaskView;
}
