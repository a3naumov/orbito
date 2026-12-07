<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\Search\Mapper;

use Orbito\Core\Project\Application\Project\Resource\ProjectData;
use Orbito\Core\Project\Application\Project\Search\Resource\ProjectSearchResource;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\Contract\SearchResourceDataMapper;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

final readonly class ProjectSearchDataMapper implements SearchResourceDataMapper
{
    public function map(SearchResource $resource): ProjectData
    {
        if (!$resource instanceof ProjectSearchResource) {
            throw new SearchFailed(message: 'Expected a project search resource.');
        }

        return new ProjectData(
            id: $resource->id,
            name: $resource->name,
            key: $resource->key,
            description: $resource->description,
        );
    }
}
