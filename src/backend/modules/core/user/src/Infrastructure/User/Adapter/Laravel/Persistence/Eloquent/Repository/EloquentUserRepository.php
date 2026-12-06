<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Persistence\Eloquent\Repository;

use Orbito\Core\User\Domain\User\Entity\User;
use Orbito\Core\User\Domain\User\Repository\UserRepository;
use Orbito\Core\User\Domain\User\ValueObject\UserCredentials;
use Orbito\Core\User\Domain\User\ValueObject\UserEmail;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Persistence\Eloquent\Mapper\UserMapper;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Persistence\Eloquent\Model\UserModel;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class EloquentUserRepository implements UserRepository
{
    public function __construct(
        private UserMapper $mapper,
    ) {
    }

    public function add(User $user, #[\SensitiveParameter] string $password): bool
    {
        $model = $this->mapper->fromDomain(user: $user);
        $model->password = $password;
        $model->updateTimestamps();

        return UserModel::query()->toBase()->insertOrIgnoreReturning(
            values: $model->getAttributes(),
            returning: ['id'],
            uniqueBy: 'email',
        )->isNotEmpty();
    }

    public function existsByEmail(UserEmail $email): bool
    {
        return UserModel::query()->where('email', $email->toString())->exists();
    }

    public function find(Uuid $id): ?User
    {
        $model = UserModel::query()->find($id->toString());

        return null === $model ? null : $this->mapper->toDomain(model: $model);
    }

    public function findCredentialsByEmail(UserEmail $email): ?UserCredentials
    {
        $model = UserModel::query()->where('email', $email->toString())->first(['id', 'password']);

        return null === $model ? null : $this->mapper->toCredentials(model: $model);
    }

    public function updateNames(User $user): bool
    {
        return 1 === UserModel::query()->whereKey($user->id->toString())->update([
            'first_name' => $user->firstName?->toString(),
            'last_name' => $user->lastName?->toString(),
        ]);
    }
}
