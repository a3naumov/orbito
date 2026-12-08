<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Application\Search;

use Orbito\Core\OpenSearchSearchAdapter\Application\Search\Contract\SearchEngine;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\BooleanField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\KeywordField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchIndex;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchQuery;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\Page;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortCriterion;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortDirection;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

final readonly class OpenSearchResource implements SearchResource
{
    public function __construct(
        private SearchEngine $engine,
        private OpenSearchResourceDefinition $definition,
    ) {
    }

    /**
     * @return Page<array<string, mixed>>
     *
     * @throws SearchFailed
     * @throws \InvalidArgumentException
     */
    public function search(string $text, PageParameters $pagination, SortParameters $sorting): Page
    {
        $criteria = ($this->definition->criteria)($text);
        $index = ($this->definition->index)();
        $result = $this->engine->search(index: $index->name, query: new SearchQuery(
            matches: $criteria->matches,
            filters: ['active' => true] + $criteria->filters,
            pagination: $pagination,
            order: $this->order(index: $index, sorting: $sorting),
        ));

        $items = [];

        if ([] !== $result->ids) {
            $records = ($this->definition->results)($result->ids, $criteria);

            foreach ($result->ids as $id) {
                if (isset($records[$id])) {
                    $items[] = $records[$id];
                }
            }
        }

        return new Page(items: $items, parameters: $pagination, total: $result->total);
    }

    /**
     * @return list<string>
     */
    public function sortFieldNames(): array
    {
        return ($this->definition->index)()->sortFieldNames();
    }

    public function maxResultWindow(): int
    {
        return SearchQuery::MAX_RESULT_WINDOW;
    }

    /**
     * @throws SearchFailed
     */
    public function prepareReindex(): void
    {
        $this->ensure(index: ($this->definition->index)());
    }

    /**
     * @return list<string> IDs in ascending order, starting strictly after the cursor
     */
    public function idsAfter(?string $cursor, int $limit): array
    {
        return ($this->definition->idsAfter)($cursor, $limit);
    }

    /**
     * @throws SearchFailed
     */
    public function synchronize(string $id): void
    {
        $index = ($this->definition->index)();
        $this->ensure(index: $index);

        for ($attempt = 0; $attempt < 3; ++$attempt) {
            $version = $this->engine->documentVersion(index: $index->name, id: $id);
            $source = ($this->definition->document)($id);
            $fields = null === $source
                ? ['active' => false]
                : ['id' => $id, 'active' => true] + $source;

            if ($this->engine->put(index: $index->name, id: $id, version: $version, fields: $fields)) {
                return;
            }
        }

        throw new SearchFailed(message: 'Search document changed during indexing.');
    }

    /**
     * @throws SearchFailed
     */
    private function ensure(SearchIndex $index): void
    {
        $fields = [new KeywordField(name: 'id'), new BooleanField(name: 'active')];

        foreach ($index->fields as $field) {
            if (!in_array($field->name(), ['id', 'active'], true)) {
                $fields[] = $field;
            }
        }

        $this->engine->ensureIndex(index: $index->name, fields: $fields);
    }

    /**
     * @return non-empty-list<SortCriterion>
     *
     * @throws SearchFailed
     */
    private function order(SearchIndex $index, SortParameters $sorting): array
    {
        $order = [];

        foreach ($sorting->criteria as $criterion) {
            $field = $index->sortField(name: $criterion->field) ?? throw new SearchFailed(message: 'Unsupported search sort field.');
            $order[] = new SortCriterion(field: $field->indexPath(), direction: $criterion->direction);
        }

        if ([] === $order) {
            $order[] = new SortCriterion(field: '_score', direction: SortDirection::Descending);
        }

        $order[] = new SortCriterion(field: 'id', direction: SortDirection::Ascending);

        return $order;
    }
}
