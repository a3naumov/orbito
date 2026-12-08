<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Presentation\Search\Http\Factory;

use Orbito\Shared\ApiKit\Domain\Sorting\Exception\InvalidSort;
use Orbito\Shared\ApiKit\Presentation\Sorting\Http\Rule\SortRule;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;
use Orbito\Shared\Search\Presentation\Search\Http\Request\SearchRequest;

final readonly class SearchQueryFactory
{
    /**
     * @throws InvalidSort
     * @throws \InvalidArgumentException
     * @throws \LogicException
     */
    public function make(SearchRequest $request, string $resource): SearchQuery
    {
        $query = $request->validated('query');
        $sort = $request->validated('sort');

        if ((null !== $query && !is_string($query)) || (null !== $sort && !is_string($sort))) {
            throw new \LogicException('Expected the validated search text and sort parameters to be strings when supplied.');
        }

        return new SearchQuery(
            resource: $resource,
            query: $query,
            pagination: $request->parameters(),
            sorting: new SortRule(allowedFields: null)->parameters(value: $sort),
        );
    }
}
