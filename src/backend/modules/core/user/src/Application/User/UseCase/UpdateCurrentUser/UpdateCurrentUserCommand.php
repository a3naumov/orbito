<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\UseCase\UpdateCurrentUser;

use Orbito\Core\User\Domain\User\ValueObject\UserName;

final readonly class UpdateCurrentUserCommand
{
    public function __construct(
        public UserName $firstName,
        public UserName $lastName,
    ) {
    }
}
