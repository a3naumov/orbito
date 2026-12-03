<?php

declare(strict_types=1);

namespace Orbito\Integration\Auth\Adapter\User;

use Orbito\Core\Auth\Application\User\Contract\UserAuthenticator;
use Orbito\Core\Auth\Application\User\Exception\UserAuthenticationFailed;
use Orbito\Integration\User\Port\User\Exception\UserCredentialVerificationFailed;
use Orbito\Integration\User\Port\User\Exception\UserLookupFailed;
use Orbito\Integration\User\Port\User\UserCredentialVerifier;
use Orbito\Integration\User\Port\User\UserLookup;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class UserAuthenticatorAdapter implements UserAuthenticator
{
    public function __construct(
        private UserLookup $lookup,
        private UserCredentialVerifier $credentials,
    ) {
    }

    public function isActive(Uuid $id): bool
    {
        try {
            return $this->lookup->exists(id: $id);
        } catch (UserLookupFailed $exception) {
            throw new UserAuthenticationFailed(message: 'Could not look up the account user.', previous: $exception);
        }
    }

    public function verifyCredentials(string $email, #[\SensitiveParameter] string $password): ?Uuid
    {
        try {
            return $this->credentials->verify(email: $email, password: $password);
        } catch (UserCredentialVerificationFailed $exception) {
            throw new UserAuthenticationFailed(message: 'Could not verify the account user.', previous: $exception);
        }
    }
}
