<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search\Contract;

use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

interface SearchResourceDataMapper
{
    /**
     * @throws SearchFailed
     */
    public function map(SearchResource $resource): object;
}
