<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Adapter\OpenSearch\Response\Bulk;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Adapter\OpenSearch\Response\Bulk\BulkResponseValidator\BulkItemValidator;

final readonly class BulkResponseValidator
{
    public function __construct(
        private BulkItemValidator $itemValidator,
    ) {
    }

    /**
     * @throws OperationFailed
     */
    public function validate(string $index, mixed $payload, int $expectedItems): void
    {
        $items = is_array($payload) ? ($payload['items'] ?? null) : null;
        $errors = is_array($payload) ? ($payload['errors'] ?? null) : null;

        if (!is_bool($errors) || !is_array($items) || !array_is_list($items) || $expectedItems !== count($items)) {
            throw new OperationFailed(message: 'Invalid OpenSearch bulk response for '.$index.'.');
        }

        foreach ($items as $item) {
            $this->itemValidator->validate(index: $index, item: $item);
        }

        if ($errors) {
            throw new OperationFailed(message: 'OpenSearch reported bulk indexing errors for '.$index.'.');
        }
    }
}
