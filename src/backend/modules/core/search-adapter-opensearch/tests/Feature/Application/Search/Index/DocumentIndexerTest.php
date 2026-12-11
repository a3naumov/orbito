<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Tests\Feature\Application\Search\Index;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\TestCase;
use OpenSearch\Client;
use OpenSearch\GuzzleClientFactory;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexingClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Field;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Index;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\DocumentIndexer;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\FieldType;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexBatch;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDocument;
use Psr\Http\Message\RequestInterface;

final class DocumentIndexerTest extends TestCase
{
    public function testPassesTheIndexBatchToTheIndexingClient(): void
    {
        $batch = $this->batch();
        $client = $this->createMock(IndexingClient::class);
        $client->expects(self::once())->method('bulkIndex')->with(self::identicalTo($batch));
        $this->app->instance(IndexingClient::class, $client);

        $this->app->make(DocumentIndexer::class)->index(batch: $batch);
    }

    public function testWritesMappedFieldsAndDocumentIdsInOneBulkRequest(): void
    {
        $requests = 0;
        $http = new MockHandler([
            static function (RequestInterface $request) use (&$requests): Response {
                ++$requests;
                self::assertSame('POST', $request->getMethod());
                self::assertSame('/examples-v2/_bulk', $request->getUri()->getPath());
                self::assertSame('', $request->getUri()->getQuery());
                self::assertSame('application/x-ndjson', $request->getHeaderLine('Content-Type'));
                self::assertSame(implode("\n", [
                    '{"index":{"_id":"one"}}',
                    '{"name":"Atlas","key":"atlas","summary_text":null}',
                    '{"index":{"_id":"two"}}',
                    '{"name":"Nova","key":"nova","summary_text":"A project"}',
                    '',
                ]), (string) $request->getBody());

                return new Response(200, ['Content-Type' => 'application/json'], json_encode([
                    'errors' => false,
                    'items' => [
                        ['index' => ['_id' => 'one', 'status' => 201]],
                        ['index' => ['_id' => 'two', 'status' => 200]],
                    ],
                ], \JSON_THROW_ON_ERROR));
            },
        ]);

        $this->app->instance(Client::class, new GuzzleClientFactory()->create([
            'base_uri' => 'http://opensearch.example.test',
            'middleware' => static fn (): MockHandler => $http,
        ]));

        $this->app->make(DocumentIndexer::class)->index(batch: $this->batch());

        self::assertSame(1, $requests);
    }

    public function testSkipsAnEmptyBatch(): void
    {
        $sdk = $this->createMock(Client::class);
        $sdk->expects(self::never())->method('bulk');
        $this->app->instance(Client::class, $sdk);

        $this->app->make(DocumentIndexer::class)->index(batch: new IndexBatch(index: 'examples-v2', documents: []));
    }

    public function testRejectsAnEmptyDocumentIdBeforeSendingTheBatch(): void
    {
        $sdk = $this->createMock(Client::class);
        $sdk->expects(self::never())->method('bulk');
        $this->app->instance(Client::class, $sdk);

        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage('A document in OpenSearch index examples-v2 is missing its ID.');

        $this->app->make(DocumentIndexer::class)->index(batch: new IndexBatch(index: 'examples-v2', documents: [
            ...$this->batch()->documents,
            new IndexDocument(id: '', source: new IndexableExample(name: 'Invalid', key: 'invalid', description: null)),
        ]));
    }

    public function testRejectsAnUninitializedMappedFieldBeforeSendingTheBatch(): void
    {
        $sdk = $this->createMock(Client::class);
        $sdk->expects(self::never())->method('bulk');
        $this->app->instance(Client::class, $sdk);

        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage('Document one for OpenSearch index examples-v2 is missing field name.');

        $this->app->make(DocumentIndexer::class)->index(batch: new IndexBatch(index: 'examples-v2', documents: [
            new IndexDocument(id: 'one', source: new IncompleteIndexableExample()),
        ]));
    }

    public function testRejectsAnInvalidIndexDefinitionBeforeSendingTheBatch(): void
    {
        $sdk = $this->createMock(Client::class);
        $sdk->expects(self::never())->method('bulk');
        $this->app->instance(Client::class, $sdk);

        $this->expectException(InvalidIndexDefinition::class);
        $this->expectExceptionMessage('Missing Index attribute on '.\stdClass::class.'.');

        $this->app->make(DocumentIndexer::class)->index(batch: new IndexBatch(index: 'examples-v2', documents: [
            new IndexDocument(id: 'one', source: new \stdClass()),
        ]));
    }

    public function testReportsTheFailedDocumentInAPartialBulkResponse(): void
    {
        $sdk = $this->createMock(Client::class);
        $sdk->expects(self::once())->method('bulk')->willReturn([
            'errors' => true,
            'items' => [
                ['index' => ['_id' => 'one', 'status' => 201]],
                ['index' => ['_id' => 'two', 'status' => 400, 'error' => ['type' => 'mapper_parsing_exception']]],
            ],
        ]);
        $this->app->instance(Client::class, $sdk);

        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage('OpenSearch bulk indexing failed for examples-v2 (document two) with status 400.');

        $this->app->make(DocumentIndexer::class)->index(batch: $this->batch());
    }

    public function testRejectsAResponseMissingAnItem(): void
    {
        $sdk = $this->createStub(Client::class);
        $sdk->method('bulk')->willReturn([
            'errors' => false,
            'items' => [['index' => ['_id' => 'one', 'status' => 201]]],
        ]);
        $this->app->instance(Client::class, $sdk);

        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage('Invalid OpenSearch bulk response for examples-v2.');

        $this->app->make(DocumentIndexer::class)->index(batch: $this->batch());
    }

    public function testPreservesTheCauseOfATransportFailure(): void
    {
        $cause = new \RuntimeException('Connection lost.');
        $sdk = $this->createStub(Client::class);
        $sdk->method('bulk')->willThrowException($cause);
        $this->app->instance(Client::class, $sdk);

        try {
            $this->app->make(DocumentIndexer::class)->index(batch: $this->batch());
            self::fail('Expected bulk indexing to fail.');
        } catch (OperationFailed $exception) {
            self::assertSame($cause, $exception->getPrevious());
            self::assertSame('OpenSearch bulk indexing failed for examples-v2.', $exception->getMessage());
        }
    }

    /**
     * @return IndexBatch<IndexableExample>
     */
    private function batch(): IndexBatch
    {
        return new IndexBatch(index: 'examples-v2', documents: [
            new IndexDocument(id: 'one', source: new IndexableExample(name: 'Atlas', key: 'atlas', description: null)),
            new IndexDocument(id: 'two', source: new IndexableExample(name: 'Nova', key: 'nova', description: 'A project')),
        ]);
    }
}

#[Index(name: 'examples')]
final readonly class IndexableExample
{
    public function __construct(
        #[Field(name: 'name', type: FieldType::Text)]
        public string $name,
        #[Field(name: 'key', type: FieldType::Keyword)]
        public string $key,
        #[Field(name: 'summary_text', type: FieldType::Text)]
        public ?string $description,
        public string $internal = 'ignored',
    ) {
    }
}

#[Index(name: 'examples')]
final readonly class IncompleteIndexableExample
{
    #[Field(name: 'name', type: FieldType::Text)]
    public string $name;
}
