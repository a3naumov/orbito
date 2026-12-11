<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Adapter\OpenSearch\Response\Bulk\BulkResponseValidator;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;

final readonly class BulkItemValidator
{
    /**
     * @throws OperationFailed
     */
    public function validate(string $index, mixed $item): void
    {
        $operation = is_array($item) ? ($item['index'] ?? null) : null;

        if (!is_array($operation)) {
            throw new OperationFailed(message: 'Invalid OpenSearch bulk response for '.$index.'.');
        }

        $id = $operation['_id'] ?? null;
        $status = $operation['status'] ?? null;
        $target = is_string($id) ? $index.' (document '.$id.')' : $index;

        if (!is_int($status)) {
            throw new OperationFailed(message: 'Invalid OpenSearch bulk response for '.$target.'.');
        }

        if ($status < 200 || $status >= 300 || null !== ($operation['error'] ?? null)) {
            throw new OperationFailed(message: sprintf('OpenSearch bulk indexing failed for %s with status %d.', $target, $status));
        }
    }
}
