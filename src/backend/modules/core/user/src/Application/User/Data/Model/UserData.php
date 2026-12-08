<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\Data\Model;

final readonly class UserData
{
    public function __construct(
        public string $id,
        public string $email,
        public ?string $firstName,
        public ?string $lastName,
    ) {
    }
}
