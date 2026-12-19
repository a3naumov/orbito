<?php

declare(strict_types=1);

namespace App\Core\Task\Application\Task\Command\CreateTask;

final readonly class CreateTaskCommand
{
    public function __construct(public string $title)
    {
    }
}
