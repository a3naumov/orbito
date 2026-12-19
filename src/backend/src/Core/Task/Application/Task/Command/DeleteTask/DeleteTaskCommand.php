<?php

declare(strict_types=1);

namespace App\Core\Task\Application\Task\Command\DeleteTask;

final readonly class DeleteTaskCommand
{
    public function __construct(public string $id)
    {
    }
}
