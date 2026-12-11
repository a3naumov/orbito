<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Tests\Feature\Application\Search\Index;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\TestCase;
use OpenSearch\Client;
use OpenSearch\Exception\NotFoundHttpException;
use OpenSearch\GuzzleClientFactory;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexingClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\DocumentIndexer;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDeletionBatch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Psr\Http\Message\RequestInterface;

final class DocumentDeletionTest extends TestCase
{
    private const string INDEX = 'examples';
    private const string ID = '00000000-0000-4000-8000-000000000001';
    private const string OTHER_ID = '00000000-0000-4000-8000-000000000002';

    public function testPassesASingleDocumentIdToTheIndexingClientAsABatch(): void
    {
        $client = $this->createMock(IndexingClient::class);
        $client->expects(self::once())->method('bulkDelete')->with(
            self::equalTo(new IndexDeletionBatch(index: self::INDEX, ids: [self::ID])),
        );
        $this->app->instance(IndexingClient::class, $client);

        $this->app->make(DocumentIndexer::class)->delete(index: self::INDEX, id: self::ID);
    }

    public function testDeletesTheDocumentAndAcceptsANoopOnRepeat(): void
    {
        $response = static function (int $status, string $result): \Closure {
            return static function (RequestInterface $request) use ($status, $result): Response {
                self::assertSame('POST', $request->getMethod());
                self::assertSame('/examples/_bulk', $request->getUri()->getPath());
                self::assertSame('application/x-ndjson', $request->getHeaderLine('Content-Type'));
                self::assertSame('{"delete":{"_id":"'.self::ID.'"}}'."\n", (string) $request->getBody());

                return self::jsonResponse(payload: [
                    'errors' => false,
                    'items' => [self::deleteItem(id: self::ID, status: $status, result: $result)],
                ]);
            };
        };
        $http = new MockHandler([$response(200, 'deleted'), $response(404, 'not_found')]);
        $this->mockTransport(http: $http);

        $indexer = $this->app->make(DocumentIndexer::class);
        $indexer->delete(index: self::INDEX, id: self::ID);
        $indexer->delete(index: self::INDEX, id: self::ID);

        self::assertCount(0, $http);
    }

    public function testDeletesMultipleDocumentsInOneRequest(): void
    {
        $http = new MockHandler([
            static function (RequestInterface $request): Response {
                self::assertSame('POST', $request->getMethod());
                self::assertSame('/examples/_bulk', $request->getUri()->getPath());
                self::assertSame('application/x-ndjson', $request->getHeaderLine('Content-Type'));
                self::assertSame(
                    '{"delete":{"_id":"'.self::ID.'"}}'."\n".'{"delete":{"_id":"'.self::OTHER_ID.'"}}'."\n",
                    (string) $request->getBody(),
                );

                return self::jsonResponse(payload: [
                    'errors' => false,
                    'items' => [
                        self::deleteItem(id: self::ID, status: 200, result: 'deleted'),
                        self::deleteItem(id: self::OTHER_ID, status: 404, result: 'not_found'),
                    ],
                ]);
            },
        ]);
        $this->mockTransport(http: $http);

        $this->app->make(DocumentIndexer::class)->bulkDelete(batch: new IndexDeletionBatch(
            index: self::INDEX,
            ids: [self::ID, self::OTHER_ID],
        ));

        self::assertCount(0, $http);
    }

    public function testReportsTheFailedDocumentFromAPartialBulkDeletion(): void
    {
        $this->mockTransport(http: new MockHandler([self::jsonResponse(payload: [
            'errors' => true,
            'items' => [
                self::deleteItem(id: self::ID, status: 200, result: 'deleted'),
                ['delete' => [
                    '_id' => self::OTHER_ID,
                    'status' => 429,
                    'error' => ['type' => 'rejected_execution_exception'],
                ]],
            ],
        ])]));

        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage('OpenSearch bulk deletion failed for examples (document '.self::OTHER_ID.') with status 429.');

        $this->app->make(DocumentIndexer::class)->bulkDelete(batch: new IndexDeletionBatch(
            index: self::INDEX,
            ids: [self::ID, self::OTHER_ID],
        ));
    }

    public function testSkipsAnEmptyDeletionBatch(): void
    {
        $client = $this->createMock(IndexingClient::class);
        $client->expects(self::never())->method('bulkDelete');
        $this->app->instance(IndexingClient::class, $client);

        $this->app->make(DocumentIndexer::class)->bulkDelete(batch: new IndexDeletionBatch(index: self::INDEX, ids: []));
    }

    #[DataProvider('failedDeleteResponses')]
    public function testRejectsABulkResponseThatDoesNotConfirmDeletion(array $payload, string $message): void
    {
        $this->mockTransport(http: new MockHandler([self::jsonResponse(payload: $payload)]));

        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage($message);
        $this->app->make(DocumentIndexer::class)->delete(index: self::INDEX, id: self::ID);
    }

    public static function failedDeleteResponses(): iterable
    {
        yield 'missing index' => [
            [
                'errors' => true,
                'items' => [['delete' => [
                    '_id' => self::ID,
                    'status' => 404,
                    'error' => ['type' => 'index_not_found_exception', 'reason' => 'no such index'],
                ]]],
            ],
            'OpenSearch bulk deletion failed for examples (document '.self::ID.') with status 404.',
        ];
        yield 'failed shard' => [
            [
                'errors' => false,
                'items' => [['delete' => [
                    '_id' => self::ID,
                    'status' => 200,
                    'result' => 'deleted',
                    '_shards' => ['total' => 2, 'successful' => 1, 'failed' => 1],
                ]]],
            ],
            'OpenSearch did not confirm successful deletion on the shards for examples (document '.self::ID.').',
        ];
        yield 'malformed response' => [
            ['errors' => false, 'items' => []],
            'Invalid OpenSearch bulk delete response for examples (document '.self::ID.').',
        ];
        yield 'wrong document' => [
            [
                'errors' => false,
                'items' => [['delete' => [
                    '_id' => 'different-document',
                    'status' => 200,
                    'result' => 'deleted',
                    '_shards' => ['total' => 1, 'successful' => 1, 'failed' => 0],
                ]]],
            ],
            'Invalid OpenSearch bulk delete response for examples (document '.self::ID.').',
        ];
    }

    public function testReportsARequestLevel404AsAFailure(): void
    {
        $this->mockTransport(http: new MockHandler([
            self::jsonResponse(payload: ['error' => 'index missing', 'status' => 404], status: 404),
        ]));

        try {
            $this->app->make(DocumentIndexer::class)->delete(index: self::INDEX, id: self::ID);
            self::fail('Expected the bulk request to fail.');
        } catch (OperationFailed $exception) {
            self::assertSame('OpenSearch bulk deletion failed for examples (document '.self::ID.').', $exception->getMessage());
            self::assertInstanceOf(NotFoundHttpException::class, $exception->getPrevious());
        }
    }

    #[TestWith(['examples', ' ', 'A document in OpenSearch index examples is missing its ID.'])]
    #[TestWith(['examples-*', self::ID, 'Expected an exact OpenSearch index name'])]
    public function testRejectsInvalidInputBeforeSendingTheRequest(string $index, string $id, string $message): void
    {
        $sdk = $this->createMock(Client::class);
        $sdk->expects(self::never())->method('bulk');
        $this->app->instance(Client::class, $sdk);

        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage($message);
        $this->app->make(DocumentIndexer::class)->delete(index: $index, id: $id);
    }

    public function testRejectsAnInvalidIdBeforeSendingAnyOperationsInTheBatch(): void
    {
        $client = $this->createMock(IndexingClient::class);
        $client->expects(self::never())->method('bulkDelete');
        $this->app->instance(IndexingClient::class, $client);

        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage('A document in OpenSearch index examples is missing its ID.');

        $this->app->make(DocumentIndexer::class)->bulkDelete(batch: new IndexDeletionBatch(
            index: self::INDEX,
            ids: [self::ID, ''],
        ));
    }

    private function mockTransport(MockHandler $http): void
    {
        $this->app->instance(Client::class, new GuzzleClientFactory()->create([
            'base_uri' => 'http://opensearch.example.test',
            'middleware' => static fn (): MockHandler => $http,
        ]));
    }

    private static function jsonResponse(array $payload, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($payload, \JSON_THROW_ON_ERROR));
    }

    private static function deleteItem(string $id, int $status, string $result): array
    {
        return ['delete' => [
            '_index' => 'examples-v1',
            '_id' => $id,
            'status' => $status,
            'result' => $result,
            '_shards' => ['total' => 1, 'successful' => 1, 'failed' => 0],
        ]];
    }
}
