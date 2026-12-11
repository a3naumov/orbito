<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\OpenSearch\DocumentSource;

use Orbito\Core\Project\Application\Project\UseCase\ListActiveProjects\ListActiveProjectsHandler;
use Orbito\Core\Project\Application\Project\UseCase\ListActiveProjects\ListActiveProjectsQuery;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
use Orbito\Core\Project\Domain\Project\Exception\ProjectReadFailed;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDocumentSource;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDocument;
use Orbito\Integration\Project\Adapter\OpenSearch\Index\ProjectIndex;

/**
 * @implements IndexDocumentSource<ProjectIndex>
 */
final readonly class ProjectIndexDocumentSource implements IndexDocumentSource
{
    public function __construct(
        private ListActiveProjectsHandler $projects,
    ) {
    }

    /**
     * @return iterable<IndexDocument<ProjectIndex>>
     *
     * @throws OperationFailed
     */
    public function documents(): iterable
    {
        try {
            $projects = $this->projects->handle(query: new ListActiveProjectsQuery());

            foreach ($projects as $project) {
                yield new IndexDocument(
                    id: $project->id,
                    source: new ProjectIndex(
                        name: $project->name,
                        key: $project->key,
                        description: $project->description,
                        userId: $project->userId,
                    ),
                );
            }
        } catch (\InvalidArgumentException|InvalidStoredProject|ProjectReadFailed $exception) {
            throw new OperationFailed(message: 'Could not read projects for indexing.', previous: $exception);
        }
    }
}
