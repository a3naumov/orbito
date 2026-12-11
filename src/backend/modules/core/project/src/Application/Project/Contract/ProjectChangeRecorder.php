<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\Contract;

use Orbito\Core\Project\Domain\Project\Exception\ProjectWriteFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface ProjectChangeRecorder
{
    /**
     * Records a change within the transaction that writes the project.
     *
     * @throws ProjectWriteFailed
     */
    public function record(Uuid $projectId): void;
}
