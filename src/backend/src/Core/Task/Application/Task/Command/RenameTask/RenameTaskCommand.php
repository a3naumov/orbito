<?php

declare(strict_types=1);

namespace App\Core\Task\Application\Task\Command\RenameTask;

final readonly class RenameTaskCommand
{
    public function __construct(
        public string $id,
        public string $title,
    ) {
    }
}
