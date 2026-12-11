<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\OpenSearch\Resource;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\Attribute\OpenSearchResource;
use Orbito\Integration\Project\Adapter\OpenSearch\DocumentSource\ProjectIndexDocumentSource;
use Orbito\Integration\Project\Adapter\OpenSearch\Index\ProjectIndex;
use Orbito\Integration\Project\Adapter\OpenSearch\Query\ProjectQueryBuilder;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;

#[OpenSearchResource(
    indexDefinition: ProjectIndex::class,
    queryBuilder: ProjectQueryBuilder::class,
    documentSource: ProjectIndexDocumentSource::class,
)]
final readonly class ProjectSearchResource implements SearchResource
{
    public const string TYPE = 'projects';

    public function type(): string
    {
        return self::TYPE;
    }
}
