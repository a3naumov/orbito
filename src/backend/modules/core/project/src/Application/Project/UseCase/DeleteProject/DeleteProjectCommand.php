<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\DeleteProject;

use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class DeleteProjectCommand
{
    public function __construct(
        public Uuid $id,
    ) {
    }
}
