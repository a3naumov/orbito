<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Indexing\UseCase\IndexSearchDocument;

use Orbito\Shared\Queue\Application\Queue\Contract\QueueMessage;

final readonly class IndexSearchDocumentMessage implements QueueMessage
{
    public function __construct(
        public string $resource,
        public string $id,
    ) {
    }
}
