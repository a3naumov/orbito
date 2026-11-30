<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\UseCase\GetUser;

use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class GetUserQuery
{
    public function __construct(
        public Uuid $id,
    ) {
    }
}
