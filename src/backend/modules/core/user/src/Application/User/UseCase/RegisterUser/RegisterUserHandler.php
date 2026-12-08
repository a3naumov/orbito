<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\UseCase\RegisterUser;

use Orbito\Core\User\Application\User\Contract\PasswordHasher;
use Orbito\Core\User\Application\User\Data\Mapper\UserDataMapper;
use Orbito\Core\User\Application\User\Data\Model\UserData;
use Orbito\Core\User\Application\User\Exception\PasswordHashingFailed;
use Orbito\Core\User\Application\User\Exception\UserIdGenerationFailed;
use Orbito\Core\User\Domain\User\Entity\User;
use Orbito\Core\User\Domain\User\Exception\DuplicateUserEmail;
use Orbito\Core\User\Domain\User\Exception\InvalidPassword;
use Orbito\Core\User\Domain\User\Exception\InvalidUserEmail;
use Orbito\Core\User\Domain\User\Password\PasswordPolicy;
use Orbito\Core\User\Domain\User\Repository\UserRepository;
use Orbito\Core\User\Domain\User\ValueObject\UserEmail;
use Orbito\Shared\Identity\Application\Identifier\Contract\UuidGenerator;
use Orbito\Shared\Identity\Application\Identifier\Exception\UuidGenerationFailed;

final readonly class RegisterUserHandler
{
    public function __construct(
        private UserRepository $users,
        private UuidGenerator $uuidGenerator,
        private PasswordHasher $passwords,
        private PasswordPolicy $passwordPolicy,
        private UserDataMapper $mapper,
    ) {
    }

    /**
     * @throws DuplicateUserEmail
     * @throws InvalidPassword
     * @throws InvalidUserEmail
     * @throws PasswordHashingFailed
     * @throws UserIdGenerationFailed
     */
    public function handle(RegisterUserCommand $command): UserData
    {
        $email = UserEmail::fromString(value: $command->email);

        if ($this->users->existsByEmail(email: $email)) {
            throw new DuplicateUserEmail();
        }

        $this->passwordPolicy->validate(password: $command->password);

        try {
            $id = $this->uuidGenerator->generate();
        } catch (UuidGenerationFailed $exception) {
            throw new UserIdGenerationFailed(message: 'Could not generate a user identifier.', previous: $exception);
        }

        $user = new User(id: $id, email: $email, firstName: null, lastName: null);
        $passwordHash = $this->passwords->hash(password: $command->password);

        if (!$this->users->add(user: $user, password: $passwordHash)) {
            throw new DuplicateUserEmail();
        }

        return $this->mapper->fromDomain(user: $user);
    }
}
