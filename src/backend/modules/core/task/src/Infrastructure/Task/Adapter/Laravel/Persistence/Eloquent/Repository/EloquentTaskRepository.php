<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Infrastructure\Task\Adapter\Laravel\Persistence\Eloquent\Repository;

use Orbito\Core\Task\Domain\Task\Entity\Task;
use Orbito\Core\Task\Domain\Task\Exception\TaskReadFailed;
use Orbito\Core\Task\Domain\Task\Repository\TaskRepository;
use Orbito\Core\Task\Infrastructure\Task\Adapter\Laravel\Persistence\Eloquent\Mapper\TaskMapper;
use Orbito\Core\Task\Infrastructure\Task\Adapter\Laravel\Persistence\Eloquent\Model\TaskModel;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class EloquentTaskRepository implements TaskRepository
{
    public function __construct(
        private TaskMapper $mapper,
    ) {
    }

    public function add(Task $task): void
    {
        $this->mapper->fromDomain(task: $task)->save();
    }

    public function find(Uuid $id): ?Task
    {
        $model = TaskModel::query()->find($id->toString());

        return null === $model ? null : $this->mapper->toDomain(model: $model);
    }

    public function all(): array
    {
        $query = TaskModel::query();

        try {
            $query->orderBy('id');
        } catch (\InvalidArgumentException $exception) {
            throw new TaskReadFailed(message: 'Could not order tasks by identifier.', previous: $exception);
        }

        $tasks = [];

        foreach ($query->get() as $model) {
            $tasks[] = $this->mapper->toDomain(model: $model);
        }

        return $tasks;
    }

    public function save(Task $task): bool
    {
        $model = $this->mapper->fromDomain(task: $task);

        return 1 === TaskModel::query()
            ->whereKey($model->id)
            ->update([
                'title' => $model->title,
                'project_id' => $model->project_id,
            ]);
    }

    public function delete(Uuid $id): void
    {
        TaskModel::query()->whereKey($id->toString())->delete();
    }
}
