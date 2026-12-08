<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search\UseCase\PerformSearch;

use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\Page;
use Orbito\Shared\Search\Application\Search\SearchResources;
use Orbito\Shared\Search\Domain\Search\Exception\SearchAuthenticationRequired;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

final readonly class PerformSearchHandler
{
    public function __construct(
        private SearchResources $resources,
    ) {
    }

    /**
     * @return Page<array<string, mixed>>
     *
     * @throws SearchAuthenticationRequired
     * @throws SearchFailed
     */
    public function handle(PerformSearchQuery $query): Page
    {
        $resource = $this->resources->find(type: $query->resource)
            ?? throw new SearchFailed(message: 'No search provider is registered for '.$query->resource.'.');

        return $resource->search(text: $query->text, pagination: $query->pagination, sorting: $query->sorting);
    }
}
