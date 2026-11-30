<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Persistence\Eloquent\Repository;

use Orbito\Core\User\Domain\User\Entity\User;
use Orbito\Core\User\Domain\User\Repository\UserRepository;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Persistence\Eloquent\Mapper\UserMapper;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Persistence\Eloquent\Model\UserModel;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class EloquentUserRepository implements UserRepository
{
    public function __construct(
        private UserMapper $mapper,
    ) {
    }

    public function add(User $user): bool
    {
        $model = $this->mapper->fromDomain(user: $user);
        $model->updateTimestamps();

        return UserModel::query()->toBase()->insertOrIgnoreReturning(
            values: $model->getAttributes(),
            returning: ['id'],
            uniqueBy: 'email',
        )->isNotEmpty();
    }

    public function find(Uuid $id): ?User
    {
        $model = UserModel::query()->find($id->toString());

        return null === $model ? null : $this->mapper->toDomain(model: $model);
    }
}
