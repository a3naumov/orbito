<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Tests\Feature\Adapter\OpenSearch\Resource;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\TestCase;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\SearchClient;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Integration\Project\Adapter\OpenSearch\Resource\ProjectSearchResource;
use Orbito\Integration\Project\Port\User\CurrentUser;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;

final class ProjectSearchResourceTest extends TestCase
{
    public function testResolvesTheTaggedProjectResource(): void
    {
        $resource = $this->app->make(SearchResourceRegistry::class)->find(type: 'projects');

        self::assertInstanceOf(ProjectSearchResource::class, $resource);
        self::assertSame(ProjectSearchResource::TYPE, $resource->type());
    }

    public function testSendsProjectSearchesToOpenSearch(): void
    {
        $this->withoutMiddleware(Authenticate::class);
        $user = $this->createStub(CurrentUser::class);
        $user->method('userId')->willReturn(Uuid::fromString(value: '00000000-0000-4000-8000-000000000001'));
        $this->app->instance(CurrentUser::class, $user);

        $client = $this->createMock(SearchClient::class);
        $client->expects(self::once())
            ->method('search')
            ->willThrowException(new OperationFailed(message: 'Index not found.'));
        $this->app->instance(SearchClient::class, $client);

        $this->json('QUERY', '/api/search/projects', ['query' => 'atlas'])
            ->assertInternalServerError()
            ->assertJsonPath('error.code', 'internal_error');
    }
}
