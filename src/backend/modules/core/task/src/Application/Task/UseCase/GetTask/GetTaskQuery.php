<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Application\Task\UseCase\GetTask;

use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class GetTaskQuery
{
    public function __construct(
        public Uuid $id,
    ) {
    }
}
