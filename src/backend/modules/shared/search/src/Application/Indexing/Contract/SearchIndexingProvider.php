<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Indexing\Contract;

use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

/**
 * @template-covariant TResource of SearchResource
 */
interface SearchIndexingProvider
{
    /**
     * @return TResource|null Null for an inactive or missing record
     *
     * @throws SearchFailed
     */
    public function resource(string $id): ?SearchResource;

    /**
     * @return list<string> IDs in ascending order, starting strictly after the cursor
     *
     * @throws SearchFailed
     */
    public function idsAfter(?string $cursor, int $limit): array;
}
