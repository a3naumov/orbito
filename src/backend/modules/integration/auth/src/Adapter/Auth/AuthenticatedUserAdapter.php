<?php

declare(strict_types=1);

namespace Orbito\Integration\Auth\Adapter\Auth;

use Orbito\Core\Auth\Application\Account\Contract\CurrentAccount;
use Orbito\Core\Auth\Application\Account\Exception\CurrentAccountLookupFailed;
use Orbito\Integration\User\Port\Auth\AuthenticatedUser;
use Orbito\Integration\User\Port\Auth\Exception\AuthenticatedUserLookupFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class AuthenticatedUserAdapter implements AuthenticatedUser
{
    public function __construct(
        private CurrentAccount $account,
    ) {
    }

    public function userId(): ?Uuid
    {
        try {
            return $this->account->userId();
        } catch (CurrentAccountLookupFailed $exception) {
            throw new AuthenticatedUserLookupFailed(message: 'Could not resolve the authenticated user.', previous: $exception);
        }
    }
}
