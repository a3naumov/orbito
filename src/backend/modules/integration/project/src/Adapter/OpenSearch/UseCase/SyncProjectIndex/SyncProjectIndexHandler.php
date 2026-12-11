<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\OpenSearch\UseCase\SyncProjectIndex;

use Orbito\Core\Project\Application\Project\UseCase\GetProject\GetProjectHandler;
use Orbito\Core\Project\Application\Project\UseCase\GetProject\GetProjectQuery;
use Orbito\Core\Project\Domain\Project\Exception\ProjectNotFound;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\DocumentIndexer;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Reindex\IndexReindexLock;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\OpenSearchResourceCatalog;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexBatch;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDeletionBatch;
use Orbito\Integration\Project\Adapter\OpenSearch\Document\ProjectIndexDocumentFactory;
use Orbito\Integration\Project\Adapter\OpenSearch\Resource\ProjectSearchResource;

final readonly class SyncProjectIndexHandler
{
    public function __construct(
        private OpenSearchResourceCatalog $resources,
        private IndexReindexLock $lock,
        private GetProjectHandler $projects,
        private ProjectIndexDocumentFactory $documentFactory,
        private DocumentIndexer $indexer,
    ) {
    }

    /**
     * @throws OperationFailed
     */
    public function handle(SyncProjectIndexCommand $command): void
    {
        $id = $command->projectId->toString();

        try {
            $resource = $this->resources->find(type: ProjectSearchResource::TYPE)
                ?? throw new OperationFailed(message: 'The projects OpenSearch resource is not configured.');
            $alias = $resource->indexDefinition->index;

            $this->lock->run(alias: $alias, operation: function (\Closure $renewLock) use ($command, $alias, $id): void {
                try {
                    $project = $this->projects->handle(query: new GetProjectQuery(id: $command->projectId));
                } catch (ProjectNotFound) {
                    $project = null;
                }

                $renewLock();

                if (null === $project) {
                    $this->indexer->bulkDelete(batch: new IndexDeletionBatch(
                        index: $alias,
                        ids: [$id],
                        requireAlias: true,
                    ));

                    return;
                }

                $this->indexer->index(batch: new IndexBatch(
                    index: $alias,
                    documents: [$this->documentFactory->create(project: $project)],
                    requireAlias: true,
                ));
            });
        } catch (\Throwable $exception) {
            throw new OperationFailed(message: 'Could not synchronize OpenSearch document for project '.$id.'. '.$exception->getMessage(), previous: $exception);
        }
    }
}
