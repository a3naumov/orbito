<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Domain\Project\Repository;

use Orbito\Core\Project\Domain\Project\Entity\Project;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
use Orbito\Core\Project\Domain\Project\Exception\ProjectKeyAlreadyInUse;
use Orbito\Core\Project\Domain\Project\Exception\ProjectReadFailed;
use Orbito\Core\Project\Domain\Project\Exception\ProjectWriteFailed;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\Page;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

interface ProjectRepository
{
    /**
     * @throws ProjectKeyAlreadyInUse
     * @throws ProjectWriteFailed
     */
    public function add(Project $project): void;

    /**
     * @throws InvalidStoredProject
     */
    public function find(Uuid $id): ?Project;

    /**
     * @throws InvalidStoredProject
     */
    public function findForUser(Uuid $id, Uuid $userId): ?Project;

    /**
     * @param list<Uuid> $ids
     *
     * @return array<string, Project> Projects keyed by ID
     *
     * @throws ProjectReadFailed
     */
    public function findByIdsForUser(array $ids, Uuid $userId): array;

    /**
     * @return Page<Project>
     *
     * @throws InvalidStoredProject
     * @throws ProjectReadFailed
     */
    public function paginateForUser(Uuid $userId, PageParameters $parameters, SortParameters $sorting): Page;

    /**
     * @return list<string> IDs in ascending order after the cursor, including archived projects
     *
     * @throws ProjectReadFailed
     */
    public function idsAfter(?string $cursor, int $limit): array;

    /**
     * @throws ProjectKeyAlreadyInUse
     * @throws ProjectWriteFailed
     */
    public function update(Project $project): bool;

    /**
     * @throws ProjectKeyAlreadyInUse
     * @throws ProjectWriteFailed
     */
    public function deleteForUser(Uuid $id, Uuid $userId): bool;
}
