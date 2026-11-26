<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\Adapter\Laravel\Persistence\Eloquent\Repository;

use InvalidArgumentException;
use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Exception\ProjectReadFailed;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Core\Project\Infrastructure\Adapter\Laravel\Persistence\Eloquent\Mapper\ProjectMapper;
use Orbito\Core\Project\Infrastructure\Adapter\Laravel\Persistence\Eloquent\Model\ProjectModel;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class EloquentProjectRepository implements ProjectRepository
{
    public function __construct(
        private ProjectMapper $mapper,
    ) {
    }

    public function add(Project $project): void
    {
        $this->mapper->fromDomain(project: $project)->save();
    }

    public function find(Uuid $id): ?Project
    {
        $model = ProjectModel::query()->find($id->toString());

        return $model === null ? null : $this->mapper->toDomain(model: $model);
    }

    public function all(): array
    {
        $query = ProjectModel::query();

        try {
            $query->orderBy('id');
        } catch (InvalidArgumentException $exception) {
            throw new ProjectReadFailed(message: 'Could not order projects by identifier.', previous: $exception);
        }

        $projects = [];

        foreach ($query->get() as $model) {
            $projects[] = $this->mapper->toDomain(model: $model);
        }

        return $projects;
    }

    public function update(Project $project): bool
    {
        $model = $this->mapper->fromDomain(project: $project);

        return ProjectModel::query()
            ->whereKey($model->id)
            ->update(['name' => $model->name]) === 1;
    }

    public function delete(Uuid $id): bool
    {
        return ProjectModel::query()->whereKey($id->toString())->delete() === 1;
    }
}
