<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Feature\Infrastructure\Adapter\Laravel\Provider;

use Illuminate\Foundation\Testing\TestCase;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\Exception\DuplicateSearchResource;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;

final class SearchServiceProviderTest extends TestCase
{
    public function testResolvesResourcesDeclaredByAnotherModuleProvider(): void
    {
        $this->app->register(new class($this->app) extends ModuleServiceProvider {
            protected array $tags = [SearchResourceRegistry::TAG => [TaggedSearchResource::class]];

            protected string|array|null $routes = null;

            protected ?string $migrations = null;
        });

        $registry = $this->app->make(SearchResourceRegistry::class);

        self::assertInstanceOf(TaggedSearchResource::class, $registry->find(type: 'example'));
        self::assertSame($registry, $this->app->make(SearchResourceRegistry::class));
    }

    public function testRejectsDuplicateTaggedResourcesWhenResolvingTheRegistry(): void
    {
        $this->app->tag([TaggedSearchResource::class, TaggedSearchResource::class], SearchResourceRegistry::TAG);

        $this->expectException(DuplicateSearchResource::class);

        $this->app->make(SearchResourceRegistry::class);
    }
}

final readonly class TaggedSearchResource implements SearchResource
{
    public function type(): string
    {
        return 'example';
    }
}
