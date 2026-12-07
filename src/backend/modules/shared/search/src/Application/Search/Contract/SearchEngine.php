<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search\Contract;

use Orbito\Shared\Search\Domain\Indexing\ValueObject\SearchDocumentVersion;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\Field\SearchField;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchResult;

interface SearchEngine
{
    /**
     * @param list<SearchField> $fields
     *
     * @throws SearchFailed
     */
    public function ensureIndex(string $index, array $fields): void;

    /**
     * @throws SearchFailed
     */
    public function documentVersion(string $index, string $id): ?SearchDocumentVersion;

    /**
     * @param array<string, bool|string|null> $fields
     *
     * @throws SearchFailed
     */
    public function put(string $index, string $id, ?SearchDocumentVersion $version, array $fields): bool;

    /**
     * @throws SearchFailed
     */
    public function search(string $index, SearchQuery $query): SearchResult;
}
