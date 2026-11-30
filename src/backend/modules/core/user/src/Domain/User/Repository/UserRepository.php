<?php

declare(strict_types=1);

namespace Orbito\Core\User\Domain\User\Repository;

use Orbito\Core\User\Domain\User\Entity\User;
use Orbito\Core\User\Domain\User\Exception\InvalidStoredUser;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface UserRepository
{
    /**
     * Insert the user and return false when the email already exists.
     */
    public function add(User $user): bool;

    /**
     * @throws InvalidStoredUser
     */
    public function find(Uuid $id): ?User;
}
