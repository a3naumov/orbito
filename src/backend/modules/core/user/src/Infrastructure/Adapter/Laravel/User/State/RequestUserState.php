<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\Adapter\Laravel\User\State;

use Orbito\Core\User\Application\User\Contract\UserState;
use Orbito\Core\User\Application\User\Exception\InvalidUserIdentifier;
use Orbito\Shared\Identity\Domain\Identifier\Exception\InvalidUuid;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class RequestUserState implements UserState
{
    public function __construct(
        private string $headerName,
    ) {
    }

    public function userId(): ?Uuid
    {
        $userId = request()->headers->get($this->headerName);

        if (null === $userId) {
            return null;
        }

        try {
            return Uuid::fromString(value: $userId);
        } catch (InvalidUuid $exception) {
            throw new InvalidUserIdentifier(message: sprintf('The %s header must be a valid UUID.', $this->headerName), previous: $exception);
        }
    }
}
