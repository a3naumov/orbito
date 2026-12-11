<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Tests\Unit\Infrastructure\Search\Laravel\Config;

use Illuminate\Config\Repository;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Laravel\Config\ClientConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ClientConfigTest extends TestCase
{
    public function testReadsTheUrlAndNormalizesTimeoutsToFloats(): void
    {
        $config = new ClientConfig(config: new Repository([
            'opensearch' => [
                'url' => 'https://search.example',
                'connect_timeout' => 0,
                'timeout' => '3.25',
            ],
        ]));

        self::assertSame('https://search.example', $config->url());
        self::assertSame(0.0, $config->connectTimeout());
        self::assertSame(3.25, $config->timeout());
    }

    #[DataProvider('invalidTimeouts')]
    public function testRejectsInvalidTimeouts(mixed $value): void
    {
        $config = new ClientConfig(config: new Repository([
            'opensearch' => ['timeout' => $value],
        ]));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The opensearch.timeout config value must be a finite, non-negative number of seconds.');

        $config->timeout();
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidTimeouts(): iterable
    {
        yield 'missing value' => [null];
        yield 'boolean' => [false];
        yield 'non-numeric string' => ['five'];
        yield 'negative number' => [-1.0];
        yield 'infinity' => [\INF];
    }
}
