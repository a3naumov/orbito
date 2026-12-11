<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\Project\Laravel\Persistence\Eloquent\Repository;

use Illuminate\Database\UniqueConstraintViolationException;
use Orbito\Core\Project\Application\Project\Contract\ProjectChangeRecorder;
use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
use Orbito\Core\Project\Domain\Project\Exception\ProjectKeyAlreadyInUse;
use Orbito\Core\Project\Domain\Project\Exception\ProjectReadFailed;
use Orbito\Core\Project\Domain\Project\Exception\ProjectWriteFailed;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectSortField;
use Orbito\Core\Project\Infrastructure\Project\Laravel\Persistence\Eloquent\Mapper\ProjectMapper;
use Orbito\Core\Project\Infrastructure\Project\Laravel\Persistence\Eloquent\Model\ProjectModel;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\Page;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Shared\ApiKit\Infrastructure\Sorting\Laravel\Persistence\Eloquent\EloquentSort;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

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
        private ProjectChangeRecorder $changes,
    ) {
    }

    public function add(Project $project): void
    {
        $model = $this->mapper->fromDomain(project: $project);
        $written = $this->write(model: $model, id: $project->id, operation: static fn (): bool => $model->save());

        if (!$written) {
            throw new ProjectWriteFailed(message: 'Could not persist project details.');
        }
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

    /**
     * @return iterable<Project>
     *
     * @throws InvalidStoredProject
     * @throws ProjectReadFailed
     */
    public function iterateActive(int $batchSize): iterable
    {
        try {
            foreach (ProjectModel::query()->lazyById($batchSize) as $model) {
                yield $this->mapper->toDomain(model: $model);
            }
        } catch (InvalidStoredProject $exception) {
            throw $exception;
        } catch (\InvalidArgumentException|\RuntimeException $exception) {
            throw new ProjectReadFailed(message: 'Could not read active projects.', previous: $exception);
        }
    }

    public function update(Project $project): bool
    {
        $model = $this->mapper->fromDomain(project: $project);
        $query = $model->newQuery()
            ->whereKey($model->id)
            ->where('user_id', $model->user_id);

        return $this->write(
            model: $model,
            id: $project->id,
            operation: static fn (): bool => 1 === $query->update([
                'name' => $model->name,
                'key' => $model->key,
                'description' => $model->description,
            ]),
        );
    }

    public function deleteForUser(Uuid $id, Uuid $userId): bool
    {
        $model = new ProjectModel();
        $query = $model->newQuery()
            ->whereKey($id->toString())
            ->where('user_id', $userId->toString());

        return $this->write(model: $model, id: $id, operation: static fn (): bool => 1 === $query->delete());
    }

    /**
     * @param \Closure(): bool $operation
     *
     * @throws ProjectKeyAlreadyInUse
     * @throws ProjectWriteFailed
     */
    private function write(ProjectModel $model, Uuid $id, \Closure $operation): bool
    {
        try {
            return $model->getConnection()->transaction(function () use ($id, $operation): bool {
                $written = $operation();

                if ($written) {
                    $this->changes->record(projectId: $id);
                }

                return $written;
            });
        } catch (ProjectWriteFailed $exception) {
            throw $exception;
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
