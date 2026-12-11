<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\OpenSearch\Document;

use Orbito\Core\Project\Application\Project\Data\Model\ProjectData;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDocument;
use Orbito\Integration\Project\Adapter\OpenSearch\Index\ProjectIndex;

final readonly class ProjectIndexDocumentFactory
{
    /**
     * @return IndexDocument<ProjectIndex>
     */
    public function create(ProjectData $project): IndexDocument
    {
        return new IndexDocument(
            id: $project->id,
            source: new ProjectIndex(
                name: $project->name,
                key: $project->key,
                description: $project->description,
                userId: $project->userId,
            ),
        );
    }
}
