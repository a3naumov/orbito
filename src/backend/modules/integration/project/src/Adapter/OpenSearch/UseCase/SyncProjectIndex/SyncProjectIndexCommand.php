<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\OpenSearch\UseCase\SyncProjectIndex;

use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class SyncProjectIndexCommand
{
    public function __construct(
        public Uuid $projectId,
    ) {
    }
}
