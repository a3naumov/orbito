<?php

declare(strict_types=1);

namespace Orbito\Core\User\Application\User\UseCase\CreateUser;

use Orbito\Core\User\Application\User\Exception\UserIdGenerationFailed;
use Orbito\Core\User\Domain\User\Entity\User;
use Orbito\Core\User\Domain\User\Exception\DuplicateUserEmail;
use Orbito\Core\User\Domain\User\Exception\InvalidUserEmail;
use Orbito\Core\User\Domain\User\Repository\UserRepository;
use Orbito\Core\User\Domain\User\ValueObject\UserEmail;
use Orbito\Shared\Identity\Application\Identifier\Contract\UuidGenerator;
use Orbito\Shared\Identity\Application\Identifier\Exception\UuidGenerationFailed;

final readonly class CreateUserHandler
{
    public function __construct(
        private UserRepository $users,
        private UuidGenerator $uuidGenerator,
    ) {
    }

    /**
     * @throws DuplicateUserEmail
     * @throws InvalidUserEmail
     * @throws UserIdGenerationFailed
     */
    public function handle(CreateUserCommand $command): User
    {
        $email = UserEmail::fromString(value: $command->email);

        try {
            $id = $this->uuidGenerator->generate();
        } catch (UuidGenerationFailed $exception) {
            throw new UserIdGenerationFailed(message: 'Could not generate a user identifier.', previous: $exception);
        }

        $user = new User(id: $id, email: $email);

        if (!$this->users->add(user: $user)) {
            throw new DuplicateUserEmail(message: 'A user with this email already exists.');
        }

        return $user;
    }
}
