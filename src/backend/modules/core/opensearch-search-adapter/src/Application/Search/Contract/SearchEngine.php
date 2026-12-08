<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Application\Search\Contract;

use Orbito\Core\OpenSearchSearchAdapter\Domain\Indexing\ValueObject\SearchDocumentVersion;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\SearchField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchQuery;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchResult;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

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
