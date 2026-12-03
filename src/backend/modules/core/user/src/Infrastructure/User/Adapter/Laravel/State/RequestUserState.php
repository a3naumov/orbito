<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\User\Adapter\Laravel\State;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Orbito\Core\User\Application\User\Contract\UserState;
use Orbito\Core\User\Application\User\Exception\InvalidUserIdentifier;
use Orbito\Shared\Identity\Domain\Identifier\Exception\InvalidUuid;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class RequestUserState implements UserState
{
    public function __construct(
        private Request $request,
    ) {
    }

    public function userId(): ?Uuid
    {
        $user = $this->request->user();

        if (!$user instanceof Authenticatable) {
            return null;
        }

        $userId = $user->getAuthIdentifier();

        if (!is_string($userId)) {
            throw new InvalidUserIdentifier(message: 'The authenticated user identifier must be a UUID.');
        }

        try {
            return Uuid::fromString(value: $userId);
        } catch (InvalidUuid $exception) {
            throw new InvalidUserIdentifier(message: 'The authenticated user identifier must be a UUID.', previous: $exception);
        }
    }
}
