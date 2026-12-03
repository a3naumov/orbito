<?php

declare(strict_types=1);

namespace Orbito\Integration\User\Adapter\User;

use Orbito\Core\User\Application\User\UseCase\VerifyUserCredentials\VerifyUserCredentialsHandler;
use Orbito\Core\User\Application\User\UseCase\VerifyUserCredentials\VerifyUserCredentialsQuery;
use Orbito\Integration\User\Port\User\Exception\UserCredentialVerificationFailed;
use Orbito\Integration\User\Port\User\UserCredentialVerifier;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class UserCredentialVerifierAdapter implements UserCredentialVerifier
{
    public function __construct(
        private VerifyUserCredentialsHandler $credentials,
    ) {
    }

    public function verify(string $email, #[\SensitiveParameter] string $password): ?Uuid
    {
        try {
            return $this->credentials->handle(query: new VerifyUserCredentialsQuery(
                email: $email,
                password: $password,
            ));
        } catch (\Throwable $exception) {
            throw new UserCredentialVerificationFailed(message: 'Could not verify the user credentials.', previous: $exception);
        }
    }
}
