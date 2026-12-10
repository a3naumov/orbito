<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\SearchResourceNotConfigured;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDefinition;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;

interface IndexDefinitionReader
{
    /**
     * @throws SearchResourceNotConfigured
     * @throws InvalidIndexDefinition
     */
    public function readForResource(SearchResource $resource): IndexDefinition;

    /**
     * @param class-string $indexClass
     *
     * @throws InvalidIndexDefinition
     */
    public function read(string $indexClass): IndexDefinition;
}
