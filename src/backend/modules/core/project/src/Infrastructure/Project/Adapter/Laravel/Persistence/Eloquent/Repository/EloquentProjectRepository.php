<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Persistence\Eloquent\Repository;

use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Exception\ProjectReadFailed;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Persistence\Eloquent\Mapper\ProjectMapper;
use Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Persistence\Eloquent\Model\ProjectModel;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\Page;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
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

        return null === $model ? null : $this->mapper->toDomain(model: $model);
    }

    public function findForUser(Uuid $id, Uuid $userId): ?Project
    {
        $model = ProjectModel::query()->where('user_id', $userId->toString())->find($id->toString());

        return null === $model ? null : $this->mapper->toDomain(model: $model);
    }

    public function paginateForUser(Uuid $userId, PageParameters $parameters): Page
    {
        try {
            $query = ProjectModel::query();
            $query->where('user_id', $userId->toString());
            $query->orderBy('id');
            $page = $query->paginate(perPage: $parameters->perPage, page: $parameters->page);
            $projects = [];

            foreach ($page->getCollection() as $model) {
                $projects[] = $this->mapper->toDomain(model: $model);
            }

            return new Page(items: $projects, parameters: $parameters, total: $page->total());
        } catch (\InvalidArgumentException $exception) {
            throw new ProjectReadFailed(message: 'Could not paginate projects.', previous: $exception);
        }
    }

    public function update(Project $project): bool
    {
        $model = $this->mapper->fromDomain(project: $project);

        return 1 === ProjectModel::query()
            ->whereKey($model->id)
            ->where('user_id', $model->user_id)
            ->update(['name' => $model->name]);
    }

    public function deleteForUser(Uuid $id, Uuid $userId): bool
    {
        return 1 === ProjectModel::query()
            ->whereKey($id->toString())
            ->where('user_id', $userId->toString())
            ->delete();
    }
}
