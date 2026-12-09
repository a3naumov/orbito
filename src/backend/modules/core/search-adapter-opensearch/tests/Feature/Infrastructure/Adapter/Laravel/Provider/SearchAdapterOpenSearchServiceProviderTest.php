<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Tests\Feature\Infrastructure\Adapter\Laravel\Provider;

use Illuminate\Foundation\Testing\TestCase;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Engine\OpensearchSearchEngine;
use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;

final class SearchAdapterOpenSearchServiceProviderTest extends TestCase
{
    public function testBindsTheOpenSearchEngine(): void
    {
        self::assertInstanceOf(OpensearchSearchEngine::class, $this->app->make(SearchEngine::class));
    }
}
