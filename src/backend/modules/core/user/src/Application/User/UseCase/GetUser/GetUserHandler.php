<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\UseCase\GetUser;

use Orbito\Core\User\Domain\User\Entity\User;
use Orbito\Core\User\Domain\User\Exception\InvalidStoredUser;
use Orbito\Core\User\Domain\User\Exception\UserNotFound;
use Orbito\Core\User\Domain\User\Repository\UserRepository;

final readonly class GetUserHandler
{
    public function __construct(
        private UserRepository $users,
    ) {
    }

    /**
     * @throws InvalidStoredUser
     * @throws UserNotFound
     */
    public function handle(GetUserQuery $query): User
    {
        return $this->users->find(id: $query->id) ?? throw new UserNotFound(message: 'User not found.');
    }
}
