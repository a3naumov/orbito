<?php

declare(strict_types=1);

namespace Orbito\Integration\User\Port\User;

use Orbito\Integration\User\Port\User\Exception\UserLookupFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface UserLookup
{
    /**
     * @throws UserLookupFailed
     */
    public function exists(Uuid $id): bool;
}
