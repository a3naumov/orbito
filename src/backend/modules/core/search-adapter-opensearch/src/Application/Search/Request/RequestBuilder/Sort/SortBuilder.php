<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Sort;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Request\Sort\SortCriterion;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;

final readonly class SortBuilder
{
    /**
     * @return list<SortCriterion>
     *
     * @throws OperationFailed
     */
    public function build(IndexDefinition $definition, SearchQuery $query): array
    {
        $sort = [];

        foreach ($query->sorting->criteria as $criterion) {
            $field = $definition->sortFields[$criterion->field]
                ?? throw new OperationFailed(message: 'An OpenSearch sort field is not configured for resource '.$query->resource.'.');
            $sort[] = new SortCriterion(field: $field, direction: $criterion->direction->value);
        }

        return $sort;
    }
}
