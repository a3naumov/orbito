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
     * @return Page<Project>
     *
     * @throws InvalidStoredProject
     * @throws ProjectReadFailed
     */
    public function paginateForUser(Uuid $userId, PageParameters $parameters, SortParameters $sorting): Page;

    /**
     * @return iterable<Project>
     *
     * @throws InvalidStoredProject
     * @throws ProjectReadFailed
     */
    public function iterateActive(int $batchSize): iterable;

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
