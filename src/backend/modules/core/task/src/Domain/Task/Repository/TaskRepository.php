<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Domain\Task\Repository;

use Orbito\Core\Task\Domain\Task\Entity\Task;
use Orbito\Core\Task\Domain\Task\Exception\InvalidStoredTask;
use Orbito\Core\Task\Domain\Task\Exception\TaskReadFailed;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface TaskRepository
{
    public function add(Task $task): void;

    /**
     * @throws InvalidStoredTask
     */
    public function find(Uuid $id): ?Task;

    /**
     * @return list<Task>
     *
     * @throws InvalidStoredTask
     * @throws TaskReadFailed
     */
    public function all(): array;

    /**
     * Save an existing task and return false when its record is missing.
     */
    public function save(Task $task): bool;

    public function delete(Uuid $id): void;
}
