<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Tests\Feature\Adapter\OpenSearch\UseCase\SyncProjectIndex;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use OpenSearch\Client;
use OpenSearch\GuzzleClientFactory;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexingClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Reindex\IndexReindexLock;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Integration\Project\Adapter\OpenSearch\UseCase\SyncProjectIndex\SyncProjectIndexCommand;
use Orbito\Integration\Project\Adapter\OpenSearch\UseCase\SyncProjectIndex\SyncProjectIndexHandler;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;
use PHPUnit\Framework\Attributes\TestWith;
use Psr\Http\Message\RequestInterface;

final class SyncProjectIndexHandlerTest extends TestCase
{
    use RefreshDatabase;

    private const string PROJECT_ID = '00000000-0000-4000-8000-000000000001';
    private const string OWNER_ID = '00000000-0000-4000-8000-000000000002';

    public function testCreatesAndReplacesTheDocumentUsingTheLatestProjectData(): void
    {
        $this->insertProject();
        $http = new MockHandler([
            $this->indexRequest(name: 'Atlas', status: 201),
            $this->indexRequest(name: 'Nova', status: 200),
        ]);
        $this->mockTransport(http: $http);

        $this->sync();
        DB::table('projects')->where('id', self::PROJECT_ID)->update(['name' => 'Nova']);
        $this->sync();

        self::assertCount(0, $http);
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testDeletesAnAbsentOrSoftDeletedProjectAndAllowsARetry(bool $softDeleted): void
    {
        if ($softDeleted) {
            $this->insertProject(deletedAt: '2026-01-01 00:00:00');
        }

        $http = new MockHandler([
            $this->aliasProbe(status: 200),
            $this->deleteRequest(status: 200, result: 'deleted'),
            $this->aliasProbe(status: 200),
            $this->deleteRequest(status: 404, result: 'not_found'),
        ]);
        $this->mockTransport(http: $http);

        $this->sync();
        $this->sync();

        self::assertCount(0, $http);
    }

    public function testDoesNotDeleteWhenTheAliasIsMissing(): void
    {
        $http = new MockHandler([$this->aliasProbe(status: 404)]);
        $this->mockTransport(http: $http);

        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage('OpenSearch alias projects is required for bulk deletion.');

        $this->sync();
    }

    public function testDoesNotWriteWhenTheProjectCannotBeRead(): void
    {
        $this->insertProject(name: ' ');
        $client = $this->createMock(IndexingClient::class);
        $client->expects(self::never())->method('bulkIndex');
        $client->expects(self::never())->method('bulkDelete');
        $this->app->instance(IndexingClient::class, $client);

        try {
            $this->sync();
            self::fail('Expected synchronization to fail when reading invalid stored data.');
        } catch (OperationFailed $exception) {
            self::assertStringContainsString(self::PROJECT_ID, $exception->getMessage());
            self::assertInstanceOf(InvalidStoredProject::class, $exception->getPrevious());
        }
    }

    public function testDoesNotWriteWhileTheAliasIsLockedForReindexing(): void
    {
        $client = $this->createMock(IndexingClient::class);
        $client->expects(self::never())->method('bulkIndex');
        $client->expects(self::never())->method('bulkDelete');
        $this->app->instance(IndexingClient::class, $client);

        $this->expectException(OperationFailed::class);
        $this->expectExceptionMessage('Reindexing is already in progress for OpenSearch alias projects.');

        $this->app->make(IndexReindexLock::class)->run(alias: 'projects', operation: function (): void {
            $this->sync();
        });
    }

    private function sync(): void
    {
        $this->app->make(SyncProjectIndexHandler::class)->handle(command: new SyncProjectIndexCommand(
            projectId: Uuid::fromString(value: self::PROJECT_ID),
        ));
    }

    private function insertProject(string $name = 'Atlas', ?string $deletedAt = null): void
    {
        DB::table('projects')->insert([
            'id' => self::PROJECT_ID,
            'user_id' => self::OWNER_ID,
            'name' => $name,
            'key' => 'EXAMPLE',
            'description' => null,
            'deleted_at' => $deletedAt,
        ]);
    }

    private function mockTransport(MockHandler $http): void
    {
        $this->app->instance(Client::class, new GuzzleClientFactory()->create([
            'base_uri' => 'http://opensearch.example.test',
            'middleware' => static fn (): MockHandler => $http,
        ]));
    }

    private function indexRequest(string $name, int $status): \Closure
    {
        return static function (RequestInterface $request) use ($name, $status): Response {
            self::assertSame('POST', $request->getMethod());
            self::assertSame('/projects/_bulk', $request->getUri()->getPath());
            self::assertSame('require_alias=true', $request->getUri()->getQuery());
            self::assertSame(
                '{"index":{"_id":"'.self::PROJECT_ID.'"}}'."\n".json_encode([
                    'name' => $name,
                    'key' => 'EXAMPLE',
                    'description' => null,
                    'user_id' => self::OWNER_ID,
                ], \JSON_THROW_ON_ERROR)."\n",
                (string) $request->getBody(),
            );

            return self::bulkResponse(item: ['index' => ['_id' => self::PROJECT_ID, 'status' => $status]]);
        };
    }

    private function aliasProbe(int $status): \Closure
    {
        return static function (RequestInterface $request) use ($status): Response {
            self::assertSame('HEAD', $request->getMethod());
            self::assertSame('/_alias/projects', $request->getUri()->getPath());

            return new Response($status);
        };
    }

    private function deleteRequest(int $status, string $result): \Closure
    {
        return static function (RequestInterface $request) use ($status, $result): Response {
            self::assertSame('POST', $request->getMethod());
            self::assertSame('/projects/_bulk', $request->getUri()->getPath());
            self::assertSame('{"delete":{"_id":"'.self::PROJECT_ID.'"}}'."\n", (string) $request->getBody());

            return self::bulkResponse(item: ['delete' => [
                '_id' => self::PROJECT_ID,
                'status' => $status,
                'result' => $result,
                '_shards' => ['total' => 1, 'successful' => 1, 'failed' => 0],
            ]]);
        };
    }

    private static function bulkResponse(array $item): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'errors' => false,
            'items' => [$item],
        ], \JSON_THROW_ON_ERROR));
    }
}
