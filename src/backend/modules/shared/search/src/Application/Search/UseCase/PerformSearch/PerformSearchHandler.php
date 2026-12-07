<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search\UseCase\PerformSearch;

use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\Page;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortCriterion;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortDirection;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;
use Orbito\Shared\Search\Application\Search\SearchProviders;
use Orbito\Shared\Search\Domain\Search\Exception\SearchAuthenticationRequired;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchIndex;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;

final readonly class PerformSearchHandler
{
    public function __construct(
        private SearchEngine $engine,
        private SearchProviders $providers,
    ) {
    }

    /**
     * @return Page<object>
     *
     * @throws SearchAuthenticationRequired
     * @throws SearchFailed
     * @throws \InvalidArgumentException
     */
    public function handle(PerformSearchQuery $query): Page
    {
        $registration = $this->providers->find(resource: $query->resource)
            ?? throw new SearchFailed(message: 'No search provider is registered for '.$query->resource.'.');
        $provider = $registration->search();
        $criteria = $provider->criteria(text: $query->text);
        $index = $registration->index();
        $result = $this->engine->search(index: $index->name, query: new SearchQuery(
            matches: $criteria->matches,
            filters: ['active' => true] + $criteria->filters,
            pagination: $query->pagination,
            order: $this->order(index: $index, sorting: $query->sorting),
        ));

        $items = [];

        if ([] !== $result->ids) {
            $records = $provider->results(ids: $result->ids, criteria: $criteria);
            $mapper = $registration->dataMapper();

            foreach ($result->ids as $id) {
                $record = $records->find(id: $id);

                if (null !== $record) {
                    $items[] = $mapper->map(resource: $record);
                }
            }
        }

        return new Page(items: $items, parameters: $query->pagination, total: $result->total);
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
