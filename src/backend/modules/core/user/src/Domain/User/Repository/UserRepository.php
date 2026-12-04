<?php

declare(strict_types=1);

namespace Orbito\Core\User\Domain\User\Repository;

use Orbito\Core\User\Domain\User\Entity\User;
use Orbito\Core\User\Domain\User\Exception\InvalidStoredUser;
use Orbito\Core\User\Domain\User\ValueObject\UserCredentials;
use Orbito\Core\User\Domain\User\ValueObject\UserEmail;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface UserRepository
{
    /**
     * Insert the user and return false when the email already exists.
     */
    public function add(User $user, #[\SensitiveParameter] string $password): bool;

    /**
     * Include soft-deleted users when checking whether an email is already registered.
     */
    public function existsByEmail(UserEmail $email): bool;

    /**
     * @throws InvalidStoredUser
     */
    public function find(Uuid $id): ?User;

    /**
     * @throws InvalidStoredUser
     */
    public function findCredentialsByEmail(UserEmail $email): ?UserCredentials;
}
