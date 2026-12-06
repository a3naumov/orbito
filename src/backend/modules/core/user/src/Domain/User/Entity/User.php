<?php

declare(strict_types=1);

namespace Orbito\Core\User\Domain\User\Entity;

use Orbito\Core\User\Domain\User\ValueObject\UserEmail;
use Orbito\Core\User\Domain\User\ValueObject\UserName;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class User
{
    public function __construct(
        public Uuid $id,
        public UserEmail $email,
        public ?UserName $firstName,
        public ?UserName $lastName,
    ) {
    }
}
