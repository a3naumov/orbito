<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Tests\Feature\Application\Project\Search\Resource;

use Illuminate\Foundation\Testing\TestCase;
use Orbito\Core\Project\Application\Project\Search\Resource\ProjectSearchResource;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;

final class ProjectSearchResourceTest extends TestCase
{
    public function testRegistersTheProjectResourceDuringApplicationBoot(): void
    {
        $resource = $this->app->make(SearchResourceRegistry::class)->find(type: 'projects');

        self::assertInstanceOf(ProjectSearchResource::class, $resource);
        self::assertSame(ProjectSearchResource::TYPE, $resource->type());
    }
}
