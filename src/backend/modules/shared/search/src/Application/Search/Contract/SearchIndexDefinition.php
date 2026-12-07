<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search\Contract;

use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchIndex;

interface SearchIndexDefinition
{
    /**
     * @throws SearchFailed
     */
    public function index(): SearchIndex;
}
