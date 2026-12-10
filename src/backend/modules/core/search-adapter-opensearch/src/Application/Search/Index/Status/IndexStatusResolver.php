<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Status;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\OpenSearchResource;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexStatus;

final readonly class IndexStatusResolver
{
    public const string TAG = 'opensearch.index-status-checks';

    /**
     * @var list<IndexStatusCheck>
     */
    private array $checks;

    /**
     * @param iterable<IndexStatusCheck> $checks
     */
    public function __construct(
        iterable $checks = [],
    ) {
        $this->checks = iterator_to_array($checks, preserve_keys: false);
    }

    /**
     * @throws OperationFailed
     */
    public function resolve(OpenSearchResource $resource): IndexStatus
    {
        foreach ($this->checks as $check) {
            $status = $check->check(resource: $resource);

            if (null !== $status) {
                return $status;
            }
        }

        return IndexStatus::Ready;
    }
}
