<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Tests\Unit\Application\Search\Index\Status;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Status\IndexStatusCheck;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Status\IndexStatusResolver;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\OpenSearchResource;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\FieldType;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexField;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexStatus;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use PHPUnit\Framework\TestCase;

final class IndexStatusResolverTest extends TestCase
{
    public function testReturnsReadyWithoutChecks(): void
    {
        self::assertSame(IndexStatus::Ready, new IndexStatusResolver()->resolve(resource: $this->resource()));
    }

    public function testReturnsReadyWhenAllChecksPass(): void
    {
        $resource = $this->resource();
        $first = $this->createMock(IndexStatusCheck::class);
        $first->expects(self::once())->method('check')->with(self::identicalTo($resource))->willReturn(null);
        $second = $this->createMock(IndexStatusCheck::class);
        $second->expects(self::once())->method('check')->with(self::identicalTo($resource))->willReturn(null);

        $resolver = new IndexStatusResolver(checks: [$first, $second]);

        self::assertSame(IndexStatus::Ready, $resolver->resolve(resource: $resource));
    }

    public function testStopsAtTheFirstProblemAfterPassingChecks(): void
    {
        $resource = $this->resource();
        $passing = $this->createMock(IndexStatusCheck::class);
        $passing->expects(self::once())->method('check')->with(self::identicalTo($resource))->willReturn(null);
        $missing = $this->createMock(IndexStatusCheck::class);
        $missing->expects(self::once())->method('check')->with(self::identicalTo($resource))->willReturn(IndexStatus::NotCreated);
        $skipped = $this->createMock(IndexStatusCheck::class);
        $skipped->expects(self::never())->method('check');

        $resolver = new IndexStatusResolver(checks: [$passing, $missing, $skipped]);

        self::assertSame(IndexStatus::NotCreated, $resolver->resolve(resource: $resource));
    }

    private function resource(): OpenSearchResource
    {
        return new OpenSearchResource(
            resource: $this->createStub(SearchResource::class),
            indexDefinition: new IndexDefinition(index: 'examples', fields: [
                new IndexField(name: 'name', type: FieldType::Keyword),
            ]),
        );
    }
}
