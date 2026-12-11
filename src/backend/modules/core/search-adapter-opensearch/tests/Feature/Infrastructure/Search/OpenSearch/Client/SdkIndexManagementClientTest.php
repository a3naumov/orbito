<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Tests\Feature\Infrastructure\Search\OpenSearch\Client;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\TestCase;
use OpenSearch\Client;
use OpenSearch\Exception\HttpException;
use OpenSearch\GuzzleClientFactory;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexManagementClient;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\FieldType;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexField;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\RequestInterface;

final class SdkIndexManagementClientTest extends TestCase
{
    public function testCreatesThePhysicalIndexWithMappings(): void
    {
        $http = new MockHandler([
            $this->exchange(
                method: 'PUT',
                path: '/examples-v2',
                response: $this->jsonResponse(payload: ['acknowledged' => true, 'shards_acknowledged' => true]),
                body: [
                    'mappings' => [
                        'properties' => [
                            'name' => ['type' => 'text', 'fields' => ['keyword' => ['type' => 'keyword']]],
                        ],
                    ],
                ],
            ),
        ]);

        $this->client(http: $http)->create(index: 'examples-v2', definition: $this->definition());

        self::assertCount(0, $http);
    }

    public function testRejectsCreationWhenShardsAreNotReady(): void
    {
        $http = new MockHandler([
            $this->jsonResponse(payload: ['acknowledged' => true, 'shards_acknowledged' => false]),
        ]);

        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage('OpenSearch did not confirm creation and shard readiness for index examples-v2.');

        $this->client(http: $http)->create(index: 'examples-v2', definition: $this->definition());
    }

    public function testRefreshesThePhysicalIndex(): void
    {
        $http = new MockHandler([
            $this->exchange(
                method: 'POST',
                path: '/examples-v2/_refresh',
                response: $this->jsonResponse(payload: ['_shards' => ['successful' => 1, 'failed' => 0]]),
            ),
        ]);

        $this->client(http: $http)->refresh(index: 'examples-v2');

        self::assertCount(0, $http);
    }

    #[DataProvider('failedRefreshResponses')]
    public function testRejectsAnUnsuccessfulRefresh(array $shards): void
    {
        $http = new MockHandler([$this->jsonResponse(payload: ['_shards' => $shards])]);

        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage('OpenSearch did not confirm a successful refresh for index examples-v2.');

        $this->client(http: $http)->refresh(index: 'examples-v2');
    }

    public static function failedRefreshResponses(): iterable
    {
        yield 'partial refresh' => [['successful' => 1, 'failed' => 1]];
        yield 'no successful shards' => [['successful' => 0, 'failed' => 0]];
        yield 'invalid shard counts' => [['successful' => 1, 'failed' => '0']];
    }

    public function testCreatesTheAliasOnTheFirstRun(): void
    {
        $http = new MockHandler([
            $this->exchange(method: 'GET', path: '/_alias/examples', response: $this->missingAlias()),
            $this->exchange(method: 'HEAD', path: '/examples', response: new Response(404)),
            $this->exchange(
                method: 'POST',
                path: '/_aliases',
                response: $this->jsonResponse(payload: ['acknowledged' => true]),
                body: ['actions' => [['add' => ['index' => 'examples-v2', 'alias' => 'examples']]]],
            ),
        ]);

        $this->client(http: $http)->switchAlias(alias: 'examples', targetIndex: 'examples-v2');

        self::assertCount(0, $http);
    }

    public function testReplacesExistingAliasTargetsInOneRequest(): void
    {
        $http = new MockHandler([
            $this->exchange(
                method: 'GET',
                path: '/_alias/examples',
                response: $this->jsonResponse(payload: [
                    'examples-v0' => ['aliases' => ['examples' => new \stdClass()]],
                    'examples-v1' => ['aliases' => ['examples' => new \stdClass()]],
                ]),
            ),
            $this->exchange(
                method: 'POST',
                path: '/_aliases',
                response: $this->jsonResponse(payload: ['acknowledged' => true]),
                body: [
                    'actions' => [
                        ['remove' => ['index' => 'examples-v0', 'alias' => 'examples', 'must_exist' => true]],
                        ['remove' => ['index' => 'examples-v1', 'alias' => 'examples', 'must_exist' => true]],
                        ['add' => ['index' => 'examples-v2', 'alias' => 'examples']],
                    ],
                ],
            ),
        ]);

        $this->client(http: $http)->switchAlias(alias: 'examples', targetIndex: 'examples-v2');

        self::assertCount(0, $http);
    }

    public function testSkipsTheUpdateWhenTheAliasAlreadyPointsOnlyToTheTarget(): void
    {
        $http = new MockHandler([
            $this->jsonResponse(payload: ['examples-v2' => ['aliases' => ['examples' => new \stdClass()]]]),
        ]);

        $this->client(http: $http)->switchAlias(alias: 'examples', targetIndex: 'examples-v2');

        self::assertCount(0, $http);
    }

    public function testRejectsAnAliasNameThatIsAlreadyAnIndex(): void
    {
        $http = new MockHandler([
            $this->exchange(method: 'GET', path: '/_alias/examples', response: $this->missingAlias()),
            $this->exchange(method: 'HEAD', path: '/examples', response: new Response(200)),
        ]);

        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage('Cannot assign OpenSearch alias examples because that name is already in use.');

        $this->client(http: $http)->switchAlias(alias: 'examples', targetIndex: 'examples-v2');
    }

    public function testStopsWhenReadingTheAliasFails(): void
    {
        $http = new MockHandler([
            $this->exchange(
                method: 'GET',
                path: '/_alias/examples',
                response: $this->jsonResponse(payload: ['error' => 'forbidden', 'status' => 403], status: 403),
            ),
        ]);

        try {
            $this->client(http: $http)->switchAlias(alias: 'examples', targetIndex: 'examples-v2');
            self::fail('Expected the alias lookup to fail.');
        } catch (OperationFailed $exception) {
            self::assertSame('Could not read OpenSearch alias examples.', $exception->getMessage());
            $previous = $exception->getPrevious();
            self::assertInstanceOf(HttpException::class, $previous);
            self::assertSame(403, $previous->getStatusCode());
        }

        self::assertCount(0, $http);
    }

    public function testRejectsAnUnacknowledgedAliasUpdate(): void
    {
        $http = new MockHandler([
            $this->jsonResponse(payload: ['examples-v1' => ['aliases' => ['examples' => new \stdClass()]]]),
            $this->jsonResponse(payload: ['acknowledged' => false]),
        ]);

        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage('OpenSearch did not confirm switching alias examples to index examples-v2.');

        $this->client(http: $http)->switchAlias(alias: 'examples', targetIndex: 'examples-v2');
    }

    #[DataProvider('indexSelectors')]
    public function testRejectsIndexSelectorsBeforeCallingRefresh(string $index): void
    {
        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage('Expected an exact OpenSearch index name');

        $this->client(http: new MockHandler())->refresh(index: $index);
    }

    public static function indexSelectors(): iterable
    {
        yield 'empty' => [''];
        yield 'omitted by the SDK' => ['0'];
        yield 'all indices' => ['_all'];
        yield 'pattern' => ['examples-*'];
        yield 'list' => ['examples-v1,examples-v2'];
    }

    private function client(MockHandler $http): IndexManagementClient
    {
        $this->app->instance(Client::class, new GuzzleClientFactory()->create([
            'base_uri' => 'http://opensearch.example.test',
            'middleware' => static fn (): MockHandler => $http,
        ]));

        return $this->app->make(IndexManagementClient::class);
    }

    private function definition(): IndexDefinition
    {
        return new IndexDefinition(
            index: 'examples',
            fields: [new IndexField(name: 'name', type: FieldType::Text, searchable: true, sortKey: 'name')],
        );
    }

    private function missingAlias(): Response
    {
        return $this->jsonResponse(payload: ['error' => 'alias [examples] missing', 'status' => 404], status: 404);
    }

    private function jsonResponse(array $payload, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($payload, \JSON_THROW_ON_ERROR));
    }

    private function exchange(string $method, string $path, Response $response, ?array $body = null): \Closure
    {
        return static function (RequestInterface $request) use ($method, $path, $response, $body): Response {
            self::assertSame($method, $request->getMethod());
            self::assertSame($path, $request->getUri()->getPath());

            if (null !== $body) {
                self::assertSame($body, json_decode((string) $request->getBody(), true, flags: \JSON_THROW_ON_ERROR));
            }

            return $response;
        };
    }
}
