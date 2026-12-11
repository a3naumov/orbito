<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\OpenSearch\Response\Bulk;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDeletionBatch;

final readonly class BulkDeleteResponseValidator
{
    /**
     * @throws OperationFailed
     */
    public function validate(IndexDeletionBatch $batch, mixed $payload): void
    {
        $target = 1 === count($batch->ids) ? $batch->index.' (document '.$batch->ids[0].')' : $batch->index;

        if (!is_array($payload) || !is_bool($payload['errors'] ?? null)) {
            throw new OperationFailed(message: 'Invalid OpenSearch bulk delete response for '.$target.'.');
        }

        $items = $payload['items'] ?? null;

        if (!is_array($items) || !array_is_list($items) || count($batch->ids) !== count($items)) {
            throw new OperationFailed(message: 'Invalid OpenSearch bulk delete response for '.$target.'.');
        }

        foreach ($batch->ids as $position => $id) {
            $this->validateItem(index: $batch->index, id: $id, item: $items[$position]);
        }

        if ($payload['errors']) {
            throw new OperationFailed(message: 'OpenSearch reported bulk deletion errors for '.$target.'.');
        }
    }

    /**
     * @throws OperationFailed
     */
    private function validateItem(string $index, string $id, mixed $item): void
    {
        $target = $index.' (document '.$id.')';
        $deletion = is_array($item) ? ($item['delete'] ?? null) : null;

        if (!is_array($deletion) || $id !== ($deletion['_id'] ?? null) || !is_int($deletion['status'] ?? null)) {
            throw new OperationFailed(message: 'Invalid OpenSearch bulk delete response for '.$target.'.');
        }

        $status = $deletion['status'];
        $expectedResult = match ($status) {
            200 => 'deleted',
            404 => 'not_found',
            default => null,
        };

        if (
            null === $expectedResult
            || $expectedResult !== ($deletion['result'] ?? null)
            || null !== ($deletion['error'] ?? null)
        ) {
            throw new OperationFailed(message: sprintf('OpenSearch bulk deletion failed for %s with status %d.', $target, $status));
        }

        $shards = $deletion['_shards'] ?? null;
        $successful = is_array($shards) ? ($shards['successful'] ?? null) : null;

        if (!is_int($successful) || $successful < 1 || 0 !== ($shards['failed'] ?? null)) {
            throw new OperationFailed(message: 'OpenSearch did not confirm successful deletion on the shards for '.$target.'.');
        }
    }
}
