<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Tests\Feature\Presentation\Project\Http\V1\Controller;

use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use LogicException;

final class ProjectControllerTest extends TestCase
{
    use RefreshDatabase;

    private const string ENDPOINT = '/api/v1/projects';
    private const string PROJECT_ID = '00000000-0000-4000-8000-000000000001';

    public function testCreatesAndReadsProject(): void
    {
        $timestamp = '2026-01-01 10:00:00';
        $this->travelTo(new DateTimeImmutable($timestamp.' UTC'));

        $response = $this->postJson(self::ENDPOINT, ['name' => '  New project  ']);
        $response->assertCreated();

        $id = $response->json('data.id');
        self::assertIsString($id);
        self::assertMatchesRegularExpression('/\A[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $id);

        $project = ['id' => $id, 'name' => 'New project'];
        $response->assertExactJson(['data' => $project]);
        $this->assertDatabaseHas('projects', [
            ...$project,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
            'deleted_at' => null,
        ]);

        $this->getJson(self::ENDPOINT.'/'.$id)->assertOk()->assertExactJson(['data' => $project]);
    }

    public function testListsProjectsInIdentifierOrder(): void
    {
        $first = ['id' => self::PROJECT_ID, 'name' => 'First project'];
        $second = ['id' => '00000000-0000-4000-8000-000000000002', 'name' => 'Second project'];
        DB::table('projects')->insert([$second, $first]);

        $this->getJson(self::ENDPOINT)->assertOk()->assertExactJson(['data' => [$first, $second]]);
    }

    public function testUpdatesNameAndUpdateTimestamp(): void
    {
        $createdAt = '2026-01-01 10:00:00';
        $updatedAt = '2026-01-01 11:00:00';
        DB::table('projects')->insert([
            'id' => self::PROJECT_ID,
            'name' => 'Old name',
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        $this->travelTo(new DateTimeImmutable($updatedAt.' UTC'));

        $this->putJson(self::ENDPOINT.'/'.self::PROJECT_ID, ['name' => '  Updated name  '])
            ->assertOk()
            ->assertExactJson(['data' => ['id' => self::PROJECT_ID, 'name' => 'Updated name']]);
        $this->assertDatabaseHas('projects', [
            'id' => self::PROJECT_ID,
            'name' => 'Updated name',
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
            'deleted_at' => null,
        ]);
    }

    public function testSoftDeletesProjectIdempotently(): void
    {
        DB::table('projects')->insert(['id' => self::PROJECT_ID, 'name' => 'Project to delete']);

        $deletedAt = '2026-01-01 10:00:00';
        $this->travelTo(new DateTimeImmutable($deletedAt.' UTC'));
        $this->deleteJson(self::ENDPOINT.'/'.self::PROJECT_ID)->assertNoContent();
        $this->assertSoftDeleted('projects', ['id' => self::PROJECT_ID]);

        $this->travelTo(new DateTimeImmutable('2026-01-01 11:00:00 UTC'));
        $this->deleteJson(self::ENDPOINT.'/'.self::PROJECT_ID)->assertNoContent();
        $this->assertDatabaseHas('projects', ['id' => self::PROJECT_ID, 'deleted_at' => $deletedAt]);

        $this->getJson(self::ENDPOINT)->assertOk()->assertExactJson(['data' => []]);
        $this->getJson(self::ENDPOINT.'/'.self::PROJECT_ID)->assertNotFound();
    }

    public function testReturnsNoContentWhenDeletingUnknownProject(): void
    {
        $this->deleteJson(self::ENDPOINT.'/'.self::PROJECT_ID)->assertNoContent();
        $this->assertDatabaseCount('projects', 0);
    }

    public function testRejectsMissingName(): void
    {
        $this->postJson(self::ENDPOINT)->assertUnprocessable()->assertExactJson([
            'error' => [
                'code' => 'validation_failed',
                'message' => 'The name field is required.',
                'details' => ['name' => ['The name field is required.']],
            ],
        ]);
        $this->assertDatabaseCount('projects', 0);
    }

    public function testRejectsNameLongerThan255Characters(): void
    {
        $message = 'Project name must contain 1 to 255 UTF-8 characters and no null bytes.';

        $this->postJson(self::ENDPOINT, ['name' => str_repeat('я', 256)])
            ->assertUnprocessable()
            ->assertExactJson([
                'error' => [
                    'code' => 'validation_failed',
                    'message' => $message,
                    'details' => ['name' => [$message]],
                ],
            ]);
        $this->assertDatabaseCount('projects', 0);
    }

    public function testReturnsNotFoundForUnknownProject(): void
    {
        $this->getJson(self::ENDPOINT.'/'.self::PROJECT_ID)
            ->assertNotFound()
            ->assertExactJson(['error' => ['code' => 'project_not_found', 'message' => 'Project not found.']]);
    }

    public function testReturnsInternalErrorForCorruptedProject(): void
    {
        DB::table('projects')->insert(['id' => self::PROJECT_ID, 'name' => '  ']);

        $this->getJson(self::ENDPOINT.'/'.self::PROJECT_ID)
            ->assertInternalServerError()
            ->assertExactJson(['error' => ['code' => 'internal_error', 'message' => 'Server Error']]);
    }

    protected function beforeRefreshingDatabase(): void
    {
        $connection = DB::connection();

        if ($this->app->environment('testing') !== true
            || $connection->getDriverName() !== 'pgsql'
            || $connection->getDatabaseName() !== 'orbito_test'
        ) {
            throw new LogicException('Project tests require the orbito_test PostgreSQL database in the testing environment.');
        }
    }
}
