<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Tests\Unit\Infrastructure\Search\Adapter\OpenSearch;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Config\Repository;
use OpenSearch\Client;
use OpenSearch\GuzzleClientFactory;
use Orbito\Core\OpenSearchSearchAdapter\Infrastructure\Search\Adapter\OpenSearch\OpenSearchClientFactory;
use Orbito\Core\OpenSearchSearchAdapter\Infrastructure\Search\Adapter\OpenSearch\OpenSearchEngine;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\BooleanField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\KeywordField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\TextField;
use PHPUnit\Framework\TestCase;

final class OpenSearchEngineTest extends TestCase
{
    public function testCreatesAnIndexWithTypedFields(): void
    {
        $handler = new MockHandler([
            new Response(404),
            new Response(200, ['Content-Type' => 'application/json'], '{"acknowledged":true}'),
        ]);
        $factory = $this->createStub(GuzzleClientFactory::class);
        $factory->method('create')->willReturnCallback(
            static fn (array $options): Client => new GuzzleClientFactory()->create([
                ...$options,
                'middleware' => [static fn (): MockHandler => $handler],
            ]),
        );
        $config = new Repository(['search' => ['engines' => ['opensearch' => ['url' => 'http://opensearch:9200']]]]);
        $engine = new OpenSearchEngine(factory: new OpenSearchClientFactory(factory: $factory, config: $config));

        $engine->ensureIndex(index: 'test-index', fields: [
            new KeywordField(name: 'user_id'),
            new BooleanField(name: 'active'),
            new TextField(name: 'name', subfields: [new KeywordField(name: 'keyword')]),
            new TextField(name: 'description'),
        ]);

        $request = $handler->getLastRequest();
        self::assertNotNull($request);
        self::assertSame('PUT', $request->getMethod());
        self::assertSame('/test-index', $request->getUri()->getPath());
        $body = json_decode((string) $request->getBody(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame([
            'dynamic' => 'strict',
            'properties' => [
                'user_id' => ['type' => 'keyword'],
                'active' => ['type' => 'boolean'],
                'name' => ['type' => 'text', 'fields' => ['keyword' => ['type' => 'keyword']]],
                'description' => ['type' => 'text'],
            ],
        ], $body['mappings']);
    }
}
