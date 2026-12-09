<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Unit\Application\Search\Registry;

use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\Exception\DuplicateSearchResource;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;
use PHPUnit\Framework\TestCase;

final class SearchResourceRegistryTest extends TestCase
{
    public function testReturnsNullForAnUnregisteredType(): void
    {
        self::assertNull(new SearchResourceRegistry()->find(type: 'unknown'));
    }

    public function testRejectsDuplicateRegistrationAndKeepsTheOriginalResource(): void
    {
        $registry = new SearchResourceRegistry();
        $original = new class implements SearchResource {
            public function type(): string
            {
                return 'example';
            }
        };
        $registry->register(resource: $original);

        $this->expectException(DuplicateSearchResource::class);

        try {
            $registry->register(resource: clone $original);
        } finally {
            self::assertSame($original, $registry->find(type: 'example'));
        }
    }
}
