<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Tests\Feature\Adapter\OpenSearch\DocumentSource;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Orbito\Core\Project\Domain\Project\Exception\InvalidStoredProject;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDocumentSourceMapper;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\Attribute\OpenSearchResource;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDocument;
use Orbito\Integration\Project\Adapter\OpenSearch\DocumentSource\ProjectIndexDocumentSource;
use Orbito\Integration\Project\Adapter\OpenSearch\Index\ProjectIndex;
use Orbito\Integration\Project\Adapter\OpenSearch\Resource\ProjectSearchResource;
use Orbito\Shared\Search\Application\Search\Registry\SearchResourceRegistry;

final class ProjectIndexDocumentSourceTest extends TestCase
{
    use RefreshDatabase;

    private const string PROJECT_ID = '00000000-0000-4000-8000-000000000001';
    private const string OTHER_PROJECT_ID = '00000000-0000-4000-8000-000000000002';
    private const string OWNER_ID = '00000000-0000-4000-8000-000000000003';
    private const string OTHER_OWNER_ID = '00000000-0000-4000-8000-000000000004';

    public function testBuildsIndexDocumentsUsingTheSourceDeclaredByTheResource(): void
    {
        DB::table('projects')->insert([
            ['id' => self::PROJECT_ID, 'user_id' => self::OWNER_ID, 'name' => 'Atlas', 'key' => 'ATLAS', 'description' => null],
            ['id' => self::OTHER_PROJECT_ID, 'user_id' => self::OTHER_OWNER_ID, 'name' => 'Nova', 'key' => 'NOVA', 'description' => 'A project'],
        ]);

        $documents = iterator_to_array($this->source()->documents(), preserve_keys: false);

        self::assertEquals([
            new IndexDocument(id: self::PROJECT_ID, source: new ProjectIndex(name: 'Atlas', key: 'ATLAS', description: null, userId: self::OWNER_ID)),
            new IndexDocument(id: self::OTHER_PROJECT_ID, source: new ProjectIndex(name: 'Nova', key: 'NOVA', description: 'A project', userId: self::OTHER_OWNER_ID)),
        ], $documents);

        $mapper = $this->app->make(IndexDocumentSourceMapper::class);
        self::assertSame(self::OWNER_ID, $mapper->map(document: $documents[0], index: 'projects')['user_id']);
        self::assertSame(self::OTHER_OWNER_ID, $mapper->map(document: $documents[1], index: 'projects')['user_id']);
    }

    public function testPreservesTheCauseWhenStreamingInvalidStoredData(): void
    {
        DB::table('projects')->insert([
            'id' => self::PROJECT_ID,
            'user_id' => self::OWNER_ID,
            'name' => ' ',
            'key' => 'ATLAS',
        ]);

        try {
            iterator_to_array($this->source()->documents(), preserve_keys: false);
            self::fail('Expected the document source to reject invalid project data.');
        } catch (OperationFailed $exception) {
            self::assertInstanceOf(InvalidStoredProject::class, $exception->getPrevious());
        }
    }

    private function source(): ProjectIndexDocumentSource
    {
        $resource = $this->app->make(SearchResourceRegistry::class)->find(type: ProjectSearchResource::TYPE);
        self::assertInstanceOf(ProjectSearchResource::class, $resource);

        $attributes = new \ReflectionClass($resource)->getAttributes(OpenSearchResource::class);
        self::assertCount(1, $attributes);
        $configuration = $attributes[0]->newInstance();
        self::assertSame(ProjectIndexDocumentSource::class, $configuration->documentSource);

        return $this->app->make($configuration->documentSource);
    }
}
