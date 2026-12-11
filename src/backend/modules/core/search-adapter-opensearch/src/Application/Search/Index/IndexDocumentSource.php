<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDocument;

/**
 * @template-covariant TSource of object
 */
interface IndexDocumentSource
{
    /**
     * @return iterable<IndexDocument<TSource>>
     *
     * @throws OperationFailed
     */
    public function documents(): iterable;
}
