<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Persistence\Eloquent\Repository;

use Illuminate\Database\UniqueConstraintViolationException;
use Orbito\Core\Project\Application\Project\Search\Index\ProjectSearchIndex;
use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Exception\ProjectKeyAlreadyInUse;
use Orbito\Core\Project\Domain\Project\Exception\ProjectReadFailed;
use Orbito\Core\Project\Domain\Project\Exception\ProjectWriteFailed;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectSortField;
use Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Persistence\Eloquent\Mapper\ProjectMapper;
use Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Persistence\Eloquent\Model\ProjectModel;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\Page;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Shared\ApiKit\Infrastructure\Sorting\Adapter\Laravel\Persistence\Eloquent\EloquentSort;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;
use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexScheduler;

final readonly class EloquentProjectRepository implements ProjectRepository
{
    private const string KEY_CONSTRAINT = 'projects_user_id_key_unique';

    private const array SORT_COLUMNS = [
        ProjectSortField::Name->value => 'name',
        ProjectSortField::Key->value => 'key',
    ];

    public function __construct(
        private ProjectMapper $mapper,
        private EloquentSort $sort,
        private SearchIndexScheduler $searchIndex,
    ) {
    }

    public function add(Project $project): void
    {
        $model = $this->mapper->fromDomain(project: $project);
        $this->write(model: $model, id: $model->id, operation: static fn (): bool => $model->save());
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

    public function paginateForUser(Uuid $userId, PageParameters $parameters, SortParameters $sorting): Page
    {
        try {
            $query = ProjectModel::query();
            $query->where('user_id', $userId->toString());
            $this->sort->apply(query: $query, sorting: $sorting, columns: self::SORT_COLUMNS);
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

    public function findByIdsForUser(array $ids, Uuid $userId): array
    {
        try {
            $models = ProjectModel::query()->where('user_id', $userId->toString())
                ->whereKey(array_map(static fn (Uuid $id): string => $id->toString(), $ids))
                ->get();
            $projects = [];

            foreach ($models as $model) {
                $projects[$model->id] = $this->mapper->toDomain(model: $model);
            }

            return $projects;
        } catch (\Exception $exception) {
            throw new ProjectReadFailed(message: 'Could not read projects by ID.', previous: $exception);
        }
    }

    public function idsAfter(?string $cursor, int $limit): array
    {
        try {
            $query = new ProjectModel()->getConnection()->table('projects')->orderBy('id')->limit($limit);

            if (null !== $cursor) {
                $query->where('id', '>', $cursor);
            }

            $rows = $query->pluck('id');
        } catch (\Exception $exception) {
            throw new ProjectReadFailed(message: 'Could not read project identifiers.', previous: $exception);
        }

        $ids = [];

        foreach ($rows as $id) {
            if (!is_string($id)) {
                throw new ProjectReadFailed(message: 'Invalid project identifier in PostgreSQL.');
            }

            $ids[] = $id;
        }

        return $ids;
    }

    public function update(Project $project): bool
    {
        $model = $this->mapper->fromDomain(project: $project);
        $query = $model->newQuery()
            ->whereKey($model->id)
            ->where('user_id', $model->user_id);

        return 1 === $this->write(
            model: $model,
            id: $model->id,
            operation: static fn (): int => $query->update([
                'name' => $model->name,
                'key' => $model->key,
                'description' => $model->description,
            ]),
        );
    }

    public function deleteForUser(Uuid $id, Uuid $userId): bool
    {
        $query = ProjectModel::query();
        $query->whereKey($id->toString());
        $query->where('user_id', $userId->toString());

        return $this->write(model: $query->getModel(), id: $id->toString(), operation: static fn (): bool => 1 === $query->delete());
    }

    /**
     * @template TResult
     *
     * @param \Closure(): TResult $operation
     *
     * @return TResult
     *
     * @throws ProjectKeyAlreadyInUse
     * @throws ProjectWriteFailed
     */
    private function write(ProjectModel $model, string $id, \Closure $operation): mixed
    {
        try {
            $connection = $model->getConnection();

            return $connection->transaction(function () use ($id, $operation): mixed {
                $result = $operation();

                if (true === $result || 1 === $result) {
                    $this->searchIndex->schedule(resource: ProjectSearchIndex::RESOURCE, id: $id);
                }

                return $result;
            });
        } catch (\Throwable $exception) {
            if (
                $exception instanceof UniqueConstraintViolationException
                && str_contains($exception->getPrevious()?->getMessage() ?? '', '"'.self::KEY_CONSTRAINT.'"')
            ) {
                throw new ProjectKeyAlreadyInUse(message: 'This project key is already in use.', previous: $exception);
            }

            throw new ProjectWriteFailed(message: 'Could not persist project details.', previous: $exception);
        }
    }
}
