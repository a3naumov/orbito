<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\User\Contract;

use Orbito\Core\Project\Application\User\Exception\ProjectUserLookupFailed;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectUser;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface ProjectUserValidator
{
    /**
     * @throws InvalidProjectUser
     * @throws ProjectUserLookupFailed
     */
    public function validate(Uuid $userId): void;
}
