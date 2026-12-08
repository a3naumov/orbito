<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject;

use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortCriterion;

final readonly class SearchQuery
{
    public const int MAX_RESULT_WINDOW = 10_000;

    /**
     * @param non-empty-list<TextMatch>  $matches
     * @param array<string, bool|string> $filters
     * @param list<SortCriterion>        $order
     */
    public function __construct(
        public array $matches,
        public array $filters,
        public PageParameters $pagination,
        public array $order,
    ) {
    }

    public static function fitsWindow(PageParameters $pagination): bool
    {
        return $pagination->page <= intdiv(self::MAX_RESULT_WINDOW, $pagination->perPage);
    }
}
