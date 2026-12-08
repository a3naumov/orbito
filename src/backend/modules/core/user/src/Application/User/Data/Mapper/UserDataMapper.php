<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\Data\Mapper;

use Orbito\Core\User\Application\User\Data\Model\UserData;
use Orbito\Core\User\Domain\User\Entity\User;

final readonly class UserDataMapper
{
    public function fromDomain(User $user): UserData
    {
        return new UserData(
            id: $user->id->toString(),
            email: $user->email->toString(),
            firstName: $user->firstName?->toString(),
            lastName: $user->lastName?->toString(),
        );
    }
}
