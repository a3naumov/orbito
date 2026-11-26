<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\UseCase\GetProject;

use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class GetProjectQuery
{
    public function __construct(
        public Uuid $id,
    ) {
    }
}
