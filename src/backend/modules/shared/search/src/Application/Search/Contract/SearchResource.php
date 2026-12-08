<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search\Contract;

use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\Page;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Shared\Search\Domain\Search\Exception\SearchAuthenticationRequired;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

interface SearchResource
{
    /**
     * @return Page<array<string, mixed>>
     *
     * @throws SearchAuthenticationRequired
     * @throws SearchFailed
     */
    public function search(string $text, PageParameters $pagination, SortParameters $sorting): Page;

    /**
     * @return list<string>
     *
     * @throws SearchFailed
     */
    public function sortFieldNames(): array;

    /**
     * @return positive-int|null
     */
    public function maxResultWindow(): ?int;

    /**
     * @throws SearchFailed
     */
    public function prepareReindex(): void;

    /**
     * @return list<string> IDs in ascending order, starting strictly after the cursor
     *
     * @throws SearchFailed
     */
    public function idsAfter(?string $cursor, int $limit): array;

    /**
     * @throws SearchFailed
     */
    public function synchronize(string $id): void;
}
