<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\UseCase\VerifyUserCredentials;

use Orbito\Core\User\Application\User\Contract\PasswordHasher;
use Orbito\Core\User\Application\User\Exception\PasswordHashingFailed;
use Orbito\Core\User\Domain\User\Exception\InvalidStoredUser;
use Orbito\Core\User\Domain\User\Exception\InvalidUserEmail;
use Orbito\Core\User\Domain\User\Repository\UserRepository;
use Orbito\Core\User\Domain\User\ValueObject\UserEmail;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class VerifyUserCredentialsHandler
{
    public function __construct(
        private UserRepository $users,
        private PasswordHasher $passwords,
    ) {
    }

    /**
     * @throws InvalidStoredUser
     * @throws PasswordHashingFailed
     */
    public function handle(VerifyUserCredentialsQuery $query): ?Uuid
    {
        if (strlen($query->password) > 72 || str_contains($query->password, "\0")) {
            return null;
        }

        try {
            $email = UserEmail::fromString(value: $query->email);
        } catch (InvalidUserEmail) {
            return null;
        }

        $credentials = $this->users->findCredentialsByEmail(email: $email);

        if (null === $credentials || !$this->passwords->verify(password: $query->password, hash: $credentials->password)) {
            return null;
        }

        return $credentials->userId;
    }
}
