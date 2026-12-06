<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Persistence\Eloquent\Mapper;

use Orbito\Core\User\Domain\User\Entity\User;
use Orbito\Core\User\Domain\User\Exception\InvalidStoredUser;
use Orbito\Core\User\Domain\User\Exception\InvalidUserEmail;
use Orbito\Core\User\Domain\User\Exception\InvalidUserName;
use Orbito\Core\User\Domain\User\ValueObject\UserCredentials;
use Orbito\Core\User\Domain\User\ValueObject\UserEmail;
use Orbito\Core\User\Domain\User\ValueObject\UserName;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Persistence\Eloquent\Model\UserModel;
use Orbito\Shared\Identity\Domain\Identifier\Exception\InvalidUuid;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class UserMapper
{
    public function fromDomain(User $user): UserModel
    {
        $model = new UserModel();
        $model->id = $user->id->toString();
        $model->email = $user->email->toString();
        $model->first_name = $user->firstName?->toString();
        $model->last_name = $user->lastName?->toString();

        return $model;
    }

    /**
     * @throws InvalidStoredUser
     */
    public function toDomain(UserModel $model): User
    {
        try {
            return new User(
                id: Uuid::fromString(value: $model->id),
                email: UserEmail::fromString(value: $model->email),
                firstName: null === $model->first_name ? null : UserName::fromString(value: $model->first_name),
                lastName: null === $model->last_name ? null : UserName::fromString(value: $model->last_name),
            );
        } catch (InvalidUuid|InvalidUserEmail|InvalidUserName $exception) {
            throw new InvalidStoredUser(message: 'Stored user data is invalid.', previous: $exception);
        }
    }

    /**
     * @throws InvalidStoredUser
     */
    public function toCredentials(UserModel $model): UserCredentials
    {
        try {
            return new UserCredentials(
                userId: Uuid::fromString(value: $model->id),
                password: $model->password,
            );
        } catch (InvalidUuid $exception) {
            throw new InvalidStoredUser(message: 'The stored user identifier is invalid.', previous: $exception);
        }
    }
}
