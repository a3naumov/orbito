<?php

declare(strict_types=1);

namespace App\Core\Task\Domain\Task\Aggregate;

use App\Core\Task\Domain\Task\ValueObject\TaskId;
use App\Core\Task\Domain\Task\ValueObject\TaskTitle;

final class Task
{
    private function __construct(
        public readonly TaskId $id,
        public private(set) TaskTitle $title,
    ) {
    }

    public static function create(TaskId $id, TaskTitle $title): self
    {
        return new self($id, $title);
    }

    public static function reconstitute(TaskId $id, TaskTitle $title): self
    {
        return new self($id, $title);
    }

    public function rename(TaskTitle $title): void
    {
        $this->title = $title;
    }
}
