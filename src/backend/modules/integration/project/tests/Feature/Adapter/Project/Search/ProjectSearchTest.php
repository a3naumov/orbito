<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Tests\Feature\Adapter\Project\Search;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use OpenSearch\Client;
use OpenSearch\GuzzleClientFactory;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Domain\Project\Repository\ProjectRepository;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;
use Orbito\Shared\Queue\Infrastructure\Queue\Adapter\Laravel\HandleQueuedMessage;
use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexScheduler;
use Orbito\Shared\Search\Application\Indexing\Contract\SearchIndexingProvider;
use Orbito\Shared\Search\Application\Indexing\UseCase\IndexSearchDocument\IndexSearchDocumentMessage;
use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;
use Orbito\Shared\Search\Application\Search\Contract\SearchIndexDefinition;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;
use Orbito\Shared\Search\Application\Search\Contract\SearchResourceDataMapper;
use Orbito\Shared\Search\Application\Search\Contract\SearchResourceProvider;
use Orbito\Shared\Search\Application\Search\SearchProviders;
use Orbito\Shared\Search\Application\Search\SearchResourceCollection;
use Orbito\Shared\Search\Application\Search\SearchResourceRegistration;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\Field\TextField;
use Orbito\Shared\Search\Domain\Search\ValueObject\MatchMode;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchCriteria;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchIndex;
use Orbito\Shared\Search\Domain\Search\ValueObject\TextMatch;
use Orbito\Shared\Search\Presentation\Search\Http\Presenter\SearchResourcePresenters;

final class ProjectSearchTest extends TestCase
{
    use RefreshDatabase;

    private const string PROJECTS = '/api/projects';
    private const string SEARCH = '/api/search';
    private const string OWNER = '00000000-0000-4000-8000-000000000010';
    private const string OTHER = '00000000-0000-4000-8000-000000000011';
    private const string EXISTING = '00000000-0000-4000-8000-000000000001';

    public function testRequiresBearerAuthentication(): void
    {
        $this->mock(GuzzleClientFactory::class)->shouldNotReceive('create');

        $this->json('QUERY', self::SEARCH, ['type' => 'projects', 'q' => 'atlas'])->assertUnauthorized();
    }

    public function testValidatesTheQueryBodyBeforeSearching(): void
    {
        $this->signIn();
        $this->mock(GuzzleClientFactory::class)->shouldNotReceive('create');

        $this->call('QUERY', self::SEARCH, server: ['CONTENT_TYPE' => ''], content: '{"q":"atlas"}')->assertBadRequest();
        $this->call('QUERY', self::SEARCH, server: ['CONTENT_TYPE' => 'text/plain'], content: 'atlas')
            ->assertStatus(415)->assertHeader('Accept-Query', 'application/json');
        $this->call('QUERY', self::SEARCH, server: ['CONTENT_TYPE' => 'application/json'], content: '{')
            ->assertBadRequest();

        $this->json('QUERY', self::SEARCH.'?q=atlas', ['type' => 'projects', 'page' => 1])
            ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['q']]]);
        $this->json('QUERY', self::SEARCH, ['type' => 'projects', 'q' => ' ', 'sort' => 'id', 'per_page' => 0])
            ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['q', 'sort', 'per_page']]]);
        $this->json('QUERY', self::SEARCH, ['type' => 'projects', 'q' => 'atlas', 'sort' => 'name.keyword'])
            ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['sort']]]);
        $this->json('QUERY', self::SEARCH, ['type' => 'projects', 'q' => 'atlas', 'page' => 101, 'per_page' => 100])
            ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['page']]]);
        $this->json('QUERY', self::SEARCH, ['q' => 'atlas'])
            ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['type']]]);
        $this->json('QUERY', self::SEARCH, ['type' => 'missing', 'q' => 'atlas'])
            ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['type']]]);
        $this->json('QUERY', self::PROJECTS, ['q' => 'atlas'])->assertMethodNotAllowed();
        $this->getJson(self::PROJECTS)->assertOk();
    }

    public function testRollingBackAProjectWriteAlsoRollsBackItsIndexJob(): void
    {
        $this->signIn();
        DB::beginTransaction();
        try {
            $id = $this->postJson(self::PROJECTS, ['name' => 'Atlas', 'key' => 'AT'])->assertCreated()->json('data.id');
            $messages = $this->outboxMessages();
            self::assertCount(1, $messages);
            self::assertSame('projects', $messages[0]->resource);
            self::assertSame($id, $messages[0]->id);
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseMissing('projects', ['id' => $id]);
        $this->assertDatabaseCount('queue_outbox', 0);
    }

    public function testReturnsServiceUnavailableWhenOpenSearchCannotBeReached(): void
    {
        $this->signIn();
        $this->app['config']->set([
            'search.engines.opensearch.url' => 'http://opensearch:9200/proxy/search/',
            'project.search.engines.opensearch.index' => 'projects-test',
        ]);
        $handler = $this->fakeOpenSearch(responses: [new ConnectException('Connection refused.', new Request('POST', 'http://opensearch:9200'))]);

        $this->json('QUERY', self::SEARCH, ['type' => 'projects', 'q' => 'atlas'])
            ->assertServiceUnavailable()
            ->assertJsonPath('error.code', 'internal_error');
        self::assertSame('/proxy/search/projects-test/_search', $handler->getLastRequest()?->getUri()->getPath());
    }

    public function testReturnsServiceUnavailableForAnInvalidOpenSearchResponse(): void
    {
        $this->signIn();
        $this->fakeOpenSearch(responses: [new Response(200, ['Content-Type' => 'text/plain'], 'Unexpected response')]);

        $this->json('QUERY', self::SEARCH, ['type' => 'projects', 'q' => 'atlas'])
            ->assertServiceUnavailable()
            ->assertJsonPath('error.code', 'internal_error');
    }

    public function testRetainsCommittedJobInTheOutboxWhenKafkaIsUnavailable(): void
    {
        $this->signIn();
        $id = $this->postJson(self::PROJECTS, ['name' => 'Atlas', 'key' => 'AT'])->assertCreated()->json('data.id');
        $this->app['config']->set([
            'queue.connections.outbox.publish_to' => 'kafka',
            'queue.connections.kafka.brokers' => '127.0.0.1:1',
        ]);
        $this->artisan('queue:publish-outbox', ['--once' => true])->assertSuccessful();
        $this->assertDatabaseHas('queue_outbox', ['queue' => 'search-index', 'attempts' => 1]);
        self::assertSame($id, $this->outboxMessages()[0]->id);
        $this->assertDatabaseHas('projects', ['id' => $id]);
    }

    public function testReindexRollsBackOnlyTheFailedOutboxBatch(): void
    {
        $projects = array_map(static fn (int $number): array => [
            'id' => sprintf('00000000-0000-4000-8000-%012d', $number),
            'user_id' => self::OWNER,
            'name' => 'Project '.$number,
            'key' => 'P'.$number,
        ], range(1, 502));
        DB::table('projects')->insert($projects);
        $this->mock(SearchEngine::class)->shouldReceive('ensureIndex')->once();

        $scheduler = $this->app->make(SearchIndexScheduler::class);
        $this->mock(SearchIndexScheduler::class)->shouldReceive('schedule')->times(502)->andReturnUsing(
            static function (string $resource, string $id) use ($scheduler, $projects): void {
                if ($projects[501]['id'] === $id) {
                    throw new SearchFailed(message: 'Could not schedule search indexing.');
                }

                $scheduler->schedule(resource: $resource, id: $id);
            },
        );

        $this->artisan('search:reindex', ['type' => 'projects'])
            ->expectsOutput('Could not schedule search indexing.')
            ->assertExitCode(1);

        self::assertSame(
            array_column(array_slice($projects, 0, 500), 'id'),
            array_map(static fn (IndexSearchDocumentMessage $message): string => $message->id, $this->outboxMessages()),
        );
    }

    public function testSearchAndIndexLifecycleAgainstOpenSearch(): void
    {
        $url = getenv('TEST_OPENSEARCH_URL');
        $brokers = getenv('TEST_KAFKA_BROKERS');
        $prefix = getenv('TEST_KAFKA_TOPIC_PREFIX');

        if (!$url || !$brokers || !$prefix) {
            self::markTestSkipped('Set TEST_OPENSEARCH_URL, TEST_KAFKA_BROKERS and TEST_KAFKA_TOPIC_PREFIX for this integration test.');
        }

        $index = 'orbito-project-test-'.bin2hex(random_bytes(8));
        $this->app['config']->set([
            'search.engines.opensearch.url' => $url,
            'project.search.engines.opensearch.index' => $index,
            'queue.connections.outbox.publish_to' => 'kafka',
            'queue.connections.kafka.brokers' => $brokers,
            'queue.connections.kafka.topic_prefix' => $prefix,
            'queue.connections.kafka.consumer_group' => $prefix.'projects',
        ]);
        $client = new GuzzleClientFactory()->create(['base_uri' => $url, 'connect_timeout' => 1, 'timeout' => 3]);
        $this->signIn();
        $otherIndex = $index.'-notes';
        $this->registerNotesProvider(index: $otherIndex);

        try {
            DB::table('projects')->insert([
                ['id' => self::EXISTING, 'user_id' => self::OWNER, 'name' => 'Atlas release', 'key' => 'AR', 'description' => null],
                ['id' => self::OTHER, 'user_id' => self::OTHER, 'name' => 'Atlas secret', 'key' => 'AS', 'description' => null],
            ]);
            self::assertSame(0, Artisan::call('search:reindex', ['type' => 'projects']));
            self::assertSame(0, Artisan::call('search:reindex', ['type' => 'notes']));
            $messages = array_filter($this->outboxMessages(), static fn (IndexSearchDocumentMessage $message): bool => self::EXISTING === $message->id);
            self::assertSame(['projects', 'notes'], array_values(array_map(static fn (IndexSearchDocumentMessage $message): string => $message->resource, $messages)));
            $id = $this->postJson(self::PROJECTS, ['name' => 'Beacon', 'key' => 'BX', 'description' => 'Atlas planning'])
                ->assertCreated()->json('data.id');
            $this->app['config']->set('queue.connections.kafka.brokers', '127.0.0.1:1');
            $this->artisan('queue:publish-outbox', ['--once' => true])->assertSuccessful();
            $this->assertDatabaseHas('queue_outbox', ['queue' => 'search-index', 'attempts' => 1]);
            $this->app['config']->set('queue.connections.kafka.brokers', $brokers);
            DB::table('queue_outbox')->update(['available_at' => now()->subSecond()]);
            $this->drain(client: $client, index: $index);
            $client->indices()->refresh(['index' => $otherIndex]);
            self::assertEquals([
                'id' => self::EXISTING,
                'active' => true,
                'user_id' => self::OWNER,
                'name' => 'Atlas release',
                'key' => 'AR',
                'description' => null,
            ], $client->get(['index' => $index, 'id' => self::EXISTING])['_source']);
            $this->json('QUERY', self::SEARCH, ['type' => 'notes', 'q' => 'atlas'])->assertOk()
                ->assertJsonPath('data', [['id' => self::EXISTING, 'title' => 'Atlas note']])
                ->assertJsonPath('meta.total', 1);

            $project = [
                'id' => self::EXISTING,
                'name' => 'Atlas release',
                'key' => 'AR',
                'description' => null,
            ];
            $this->getJson(self::PROJECTS.'/'.self::EXISTING)->assertOk()->assertJsonPath('data', $project);
            $this->json('QUERY', self::SEARCH, ['type' => 'projects', 'q' => 'atl'])->assertOk()
                ->assertHeader('Accept-Query', 'application/json')
                ->assertJsonPath('data.0', $project)->assertJsonPath('meta.total', 1);
            $this->json('QUERY', self::SEARCH, ['type' => 'projects', 'q' => 'atlas', 'sort' => 'name,-key', 'per_page' => 1, 'page' => 2])
                ->assertOk()->assertJsonPath('data.0.id', $id)->assertJsonPath('meta.total', 2);
            $this->json('QUERY', self::SEARCH, ['type' => 'projects', 'q' => 'b'])->assertOk()->assertJsonPath('data.0.id', $id);
            $this->json('QUERY', self::SEARCH, ['type' => 'projects', 'q' => 'bx'])->assertOk()->assertJsonPath('data.0.id', $id);
            $this->json('QUERY', self::SEARCH, ['type' => 'projects', 'q' => 'unrelated'])->assertOk()->assertJsonPath('data', [])->assertJsonPath('meta.total', 0);

            $engine = $this->app->make(SearchEngine::class);
            $staleVersion = $engine->documentVersion(index: $index, id: $id);
            $this->putJson(self::PROJECTS.'/'.$id, ['name' => 'Compass', 'key' => 'CX'])->assertOk();
            $this->putJson(self::PROJECTS.'/'.$id, ['name' => 'Compass release', 'key' => 'CX'])->assertOk();
            $this->drain(client: $client, index: $index);
            self::assertNotNull($staleVersion);
            self::assertFalse($engine->put(index: $index, id: $id, version: $staleVersion, fields: ['active' => false]));
            $client->indices()->refresh(['index' => $index]);
            $this->json('QUERY', self::SEARCH, ['type' => 'projects', 'q' => 'com'])->assertOk()->assertJsonPath('data.0.name', 'Compass release');
            $this->json('QUERY', self::SEARCH, ['type' => 'projects', 'q' => 'bx'])->assertOk()->assertJsonPath('data', []);

            $this->deleteJson(self::PROJECTS.'/'.$id)->assertNoContent();
            self::assertContains($id, $this->app->make(ProjectRepository::class)->idsAfter(cursor: null, limit: 500));
            $this->json('QUERY', self::SEARCH, ['type' => 'projects', 'q' => 'com'])->assertOk()->assertJsonPath('data', []);
            $this->drain(client: $client, index: $index);
            $this->json('QUERY', self::SEARCH, ['type' => 'projects', 'q' => 'com'])->assertOk()->assertJsonPath('meta.total', 0);
        } finally {
            foreach ([$index, $otherIndex] as $name) {
                if ($client->indices()->exists(['index' => $name])) {
                    $client->indices()->delete(['index' => $name]);
                }
            }
        }
    }

    private function registerNotesProvider(string $index): void
    {
        $definition = self::createConfiguredStub(SearchIndexDefinition::class, [
            'index' => new SearchIndex(name: $index, fields: [new TextField(name: 'title')], sortFields: []),
        ]);
        $result = self::createConfiguredStub(SearchResource::class, ['toIndexResource' => ['title' => 'Atlas note']]);
        $dataMapper = self::createConfiguredStub(SearchResourceDataMapper::class, [
            'map' => (object) ['id' => self::EXISTING, 'title' => 'Atlas note'],
        ]);
        $search = $this->createStub(SearchResourceProvider::class);
        $search->method('criteria')->willReturn(new SearchCriteria(
            matches: [new TextMatch(field: 'title', text: 'atlas', mode: MatchMode::Words)],
            filters: [],
        ));
        $search->method('results')->willReturnCallback(
            static fn (array $ids): SearchResourceCollection => new SearchResourceCollection(
                resources: in_array(self::EXISTING, $ids, true) ? [self::EXISTING => $result] : [],
            ),
        );
        $indexing = $this->createStub(SearchIndexingProvider::class);
        $indexing->method('resource')->willReturnCallback(static fn (string $id): ?SearchResource => self::EXISTING === $id ? $result : null);
        $indexing->method('idsAfter')->willReturnCallback(static fn (?string $cursor): array => null === $cursor ? [self::EXISTING] : []);

        $this->app->make(SearchProviders::class)->register(
            resource: 'notes',
            registration: new SearchResourceRegistration(
                index: static fn (): SearchIndexDefinition => $definition,
                search: static fn (): SearchResourceProvider => $search,
                indexing: static fn (): SearchIndexingProvider => $indexing,
                dataMapper: static fn (): SearchResourceDataMapper => $dataMapper,
            ),
        );
        $this->app->make(SearchResourcePresenters::class)->register(
            resource: 'notes',
            dataClass: \stdClass::class,
            present: static fn (\stdClass $data): JsonResource => new JsonResource((array) $data),
        );
    }

    private function drain(Client $client, string $index): void
    {
        $count = DB::table('queue_outbox')->count();
        $deadline = microtime(true) + 15;
        $processed = 0;
        $this->app['events']->listen(\Illuminate\Queue\Events\JobProcessed::class, static function () use (&$processed): void {
            ++$processed;
        });

        for ($entry = 0; $entry < $count; ++$entry) {
            self::assertSame(0, Artisan::call('queue:publish-outbox', ['--once' => true]), Artisan::output());
        }

        $this->assertDatabaseCount('queue_outbox', 0);

        while ($processed < $count && microtime(true) < $deadline) {
            self::assertSame(0, Artisan::call('queue:work', ['connection' => 'kafka', '--queue' => 'search-index', '--once' => true, '--sleep' => 0]), Artisan::output());
        }

        self::assertSame($count, $processed);

        $client->indices()->refresh(['index' => $index]);
    }

    /**
     * @return list<IndexSearchDocumentMessage>
     */
    private function outboxMessages(): array
    {
        return DB::table('queue_outbox')->where('queue', 'search-index')->orderBy('id')->pluck('payload')
            ->map(static function (string $payload): IndexSearchDocumentMessage {
                $job = unserialize(json_decode($payload, true, flags: \JSON_THROW_ON_ERROR)['data']['command'], [
                    'allowed_classes' => [HandleQueuedMessage::class, IndexSearchDocumentMessage::class],
                ]);
                self::assertInstanceOf(HandleQueuedMessage::class, $job);
                self::assertInstanceOf(IndexSearchDocumentMessage::class, $job->message);

                return $job->message;
            })->all();
    }

    /**
     * @param list<Response|\Throwable> $responses
     */
    private function fakeOpenSearch(array $responses): MockHandler
    {
        $handler = new MockHandler($responses);
        $this->mock(GuzzleClientFactory::class)->shouldReceive('create')->once()->andReturnUsing(
            static fn (array $options): Client => new GuzzleClientFactory()->create([
                ...$options,
                'middleware' => [...($options['middleware'] ?? []), static fn (): MockHandler => $handler],
            ]),
        );

        return $handler;
    }

    private function signIn(): void
    {
        $this->withoutMiddleware(Authenticate::class);
        $this->mock(UserState::class)->shouldReceive('userId')->andReturn(Uuid::fromString(value: self::OWNER));
    }
}
