<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\UseCase\GetUser;

use Orbito\Core\User\Application\User\Data\Mapper\UserDataMapper;
use Orbito\Core\User\Application\User\Data\Model\UserData;
use Orbito\Core\User\Domain\User\Exception\InvalidStoredUser;
use Orbito\Core\User\Domain\User\Exception\UserNotFound;
use Orbito\Core\User\Domain\User\Repository\UserRepository;

final readonly class GetUserHandler
{
    public function __construct(
        private UserRepository $users,
        private UserDataMapper $mapper,
    ) {
    }

    /**
     * @throws InvalidStoredUser
     * @throws UserNotFound
     */
    public function handle(GetUserQuery $query): UserData
    {
        $user = $this->users->find(id: $query->id) ?? throw new UserNotFound(message: 'User not found.');

        return $this->mapper->fromDomain(user: $user);
    }
}
