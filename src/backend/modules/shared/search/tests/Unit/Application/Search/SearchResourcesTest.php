<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Unit\Application\Search;

use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\SearchResources;
use PHPUnit\Framework\TestCase;

final class SearchResourcesTest extends TestCase
{
    public function testResolvesOnlyTheRequestedResourceAndKeepsItsFactoryLazy(): void
    {
        $first = $this->createStub(SearchResource::class);
        $second = $this->createStub(SearchResource::class);
        $instances = [$first, $second];
        $resources = new SearchResources();
        $resources->register(type: 'notes', factory: static function () use (&$instances): SearchResource {
            return array_shift($instances);
        });
        $resources->register(type: 'projects', factory: static fn (): never => throw new \LogicException('Projects was not requested.'));

        self::assertCount(2, $instances);
        self::assertNull($resources->find(type: 'missing'));
        self::assertSame($first, $resources->find(type: 'notes'));
        self::assertSame($second, $resources->find(type: 'notes'));
    }

    public function testRejectsADuplicateType(): void
    {
        $resources = new SearchResources();
        $resource = $this->createStub(SearchResource::class);
        $factory = static fn (): SearchResource => $resource;
        $resources->register(type: 'notes', factory: $factory);

        $this->expectException(\LogicException::class);

        $resources->register(type: 'notes', factory: $factory);
    }
}
