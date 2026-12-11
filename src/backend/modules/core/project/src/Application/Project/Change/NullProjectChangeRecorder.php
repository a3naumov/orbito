<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\Change;

use Orbito\Core\Project\Application\Project\Contract\ProjectChangeRecorder;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class NullProjectChangeRecorder implements ProjectChangeRecorder
{
    public function record(Uuid $projectId): void
    {
    }
}
