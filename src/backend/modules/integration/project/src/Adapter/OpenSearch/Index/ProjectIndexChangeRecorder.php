<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\OpenSearch\Index;

use Orbito\Core\Project\Application\Project\Contract\ProjectChangeRecorder;
use Orbito\Core\Project\Domain\Project\Exception\ProjectWriteFailed;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Reindex\IndexReindexRequestRecorder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Integration\Project\Adapter\OpenSearch\Resource\ProjectSearchResource;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final readonly class ProjectIndexChangeRecorder implements ProjectChangeRecorder
{
    public function __construct(
        private IndexReindexRequestRecorder $requests,
    ) {
    }

    public function record(Uuid $projectId): void
    {
        try {
            $this->requests->record(resource: ProjectSearchResource::TYPE, documentId: $projectId->toString());
        } catch (OperationFailed $exception) {
            throw new ProjectWriteFailed(message: 'Could not record the project change for search indexing.', previous: $exception);
        }
    }
}
