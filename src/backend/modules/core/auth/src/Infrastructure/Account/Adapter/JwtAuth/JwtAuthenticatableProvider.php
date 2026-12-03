<?php

declare(strict_types=1);

namespace Orbito\Core\Auth\Infrastructure\Account\Adapter\JwtAuth;

use A3Naumov\JwtAuth\Laravel\AuthenticatableProvider;
use A3Naumov\JwtAuth\Laravel\Credentials\LoginCredentials;
use A3Naumov\JwtAuth\Laravel\Exception\Auth\UserProviderFailed;
use Orbito\Core\Auth\Application\User\Contract\UserAuthenticator;
use Orbito\Core\Auth\Domain\Account\Entity\AuthenticatableAccount;
use Orbito\Shared\Identity\Domain\Identifier\Exception\InvalidUuid;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class JwtAuthenticatableProvider implements AuthenticatableProvider
{
    public function __construct(
        private UserAuthenticator $users,
    ) {
    }

    public function findByIdentifier(string $identifier): ?JwtAuthenticatable
    {
        try {
            $id = Uuid::fromString(value: $identifier);

            if (!$this->users->isActive(id: $id)) {
                return null;
            }

            return new JwtAuthenticatable(account: new AuthenticatableAccount(userId: $id));
        } catch (InvalidUuid) {
            return null;
        } catch (\Throwable $exception) {
            throw new UserProviderFailed(message: 'Could not look up the authenticated account.', previous: $exception);
        }
    }

    public function verifyCredentials(#[\SensitiveParameter] LoginCredentials $credentials, bool $rehashPassword = false): ?JwtAuthenticatable
    {
        try {
            $id = $this->users->verifyCredentials(
                email: $credentials->identifier,
                password: $credentials->password(),
            );

            return null === $id ? null : new JwtAuthenticatable(account: new AuthenticatableAccount(userId: $id));
        } catch (\Throwable $exception) {
            throw new UserProviderFailed(message: 'Could not verify the account credentials.', previous: $exception);
        }
    }
}
