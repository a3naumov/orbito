<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Application\Task\UseCase\UpdateTask;

use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class UpdateTaskCommand
{
    public function __construct(
        public Uuid $id,
        public string $title,
    ) {
    }
}
