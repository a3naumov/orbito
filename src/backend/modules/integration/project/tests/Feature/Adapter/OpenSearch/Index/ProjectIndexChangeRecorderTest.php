<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Tests\Feature\Adapter\OpenSearch\Index;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

final class ProjectIndexChangeRecorderTest extends TestCase
{
    use RefreshDatabase;

    private const string ENDPOINT = '/api/projects';
    private const string REQUESTS = 'opensearch_reindex_requests';
    private const string PROJECT_ID = '00000000-0000-4000-8000-000000000001';
    private const string OWNER_ID = '00000000-0000-4000-8000-000000000002';
    private const string OTHER_USER_ID = '00000000-0000-4000-8000-000000000003';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(Authenticate::class);
        $this->mock(UserState::class)->shouldReceive('userId')->andReturn(Uuid::fromString(value: self::OWNER_ID));
    }

    public function testKeepsOnePendingRequestForMultipleChangesToTheSameProject(): void
    {
        $id = $this->postJson(self::ENDPOINT, ['name' => 'Atlas', 'key' => 'AT'])->assertCreated()->json('data.id');
        self::assertIsString($id);
        $this->assertDatabaseCount(self::REQUESTS, 1);

        $path = self::ENDPOINT.'/'.$id;
        $this->putJson($path, ['name' => 'Nova', 'key' => 'NV'])->assertOk();
        $this->assertDatabaseCount(self::REQUESTS, 1);

        $this->deleteJson($path)->assertNoContent();
        $this->deleteJson($path)->assertNoContent();
        $this->assertDatabaseCount(self::REQUESTS, 1);
        $this->assertDatabaseHas(self::REQUESTS, ['resource' => 'projects', 'document_id' => $id]);
    }

    public function testSkipsRejectedChangesAndDeletesThatMatchedNoProject(): void
    {
        $this->deleteJson(self::ENDPOINT.'/'.self::PROJECT_ID)->assertNoContent();
        $this->insertProject(ownerId: self::OTHER_USER_ID);
        $this->deleteJson(self::ENDPOINT.'/'.self::PROJECT_ID)->assertNoContent();

        $this->postJson(self::ENDPOINT, ['name' => 'Atlas', 'key' => 'AT'])->assertCreated();
        $id = $this->postJson(self::ENDPOINT, ['name' => 'Nova', 'key' => 'NV'])->assertCreated()->json('data.id');
        self::assertIsString($id);

        $this->postJson(self::ENDPOINT, ['name' => 'Duplicate', 'key' => 'AT'])->assertUnprocessable();
        $this->putJson(self::ENDPOINT.'/'.$id, ['name' => 'Duplicate', 'key' => 'AT'])->assertUnprocessable();

        $this->assertDatabaseCount(self::REQUESTS, 2);
        $this->assertDatabaseMissing(self::REQUESTS, ['document_id' => self::PROJECT_ID]);
    }

    public function testRollsBackAllProjectWritesWhenTheRequestInsertFails(): void
    {
        $this->insertProject(ownerId: self::OWNER_ID);
        DB::statement("ALTER TABLE opensearch_reindex_requests ADD CONSTRAINT reject_project_requests CHECK (resource <> 'projects')");

        $this->postJson(self::ENDPOINT, ['name' => 'Nova', 'key' => 'NV'])->assertInternalServerError();
        $this->assertDatabaseCount('projects', 1);

        $path = self::ENDPOINT.'/'.self::PROJECT_ID;
        $this->putJson($path, ['name' => 'Nova', 'key' => 'NV'])->assertInternalServerError();
        $this->assertDatabaseHas('projects', ['id' => self::PROJECT_ID, 'name' => 'Atlas', 'key' => 'AT']);

        $this->deleteJson($path)->assertInternalServerError();
        $this->assertDatabaseHas('projects', ['id' => self::PROJECT_ID, 'deleted_at' => null]);
        $this->assertDatabaseCount(self::REQUESTS, 0);
    }

    private function insertProject(string $ownerId): void
    {
        DB::table('projects')->insert([
            'id' => self::PROJECT_ID,
            'name' => 'Atlas',
            'key' => 'AT',
            'user_id' => $ownerId,
        ]);
    }
}
