<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Tests\Feature\Presentation\Project\Http\Controller;

use DateTimeImmutable;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Orbito\Core\Project\Application\User\Contract\ProjectUserValidator;
use Orbito\Core\Project\Application\User\Validator\UnavailableProjectUserValidator;

final class ProjectControllerTest extends TestCase
{
    use RefreshDatabase;

    private const string ENDPOINT = '/api/projects';
    private const string PROJECT_ID = '00000000-0000-4000-8000-000000000001';
    private const string USER_ID = '00000000-0000-4000-8000-000000000003';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(Authenticate::class);
    }

    public function testCreatesAndReadsProject(): void
    {
        $timestamp = '2026-01-01 10:00:00';
        $this->travelTo(new DateTimeImmutable($timestamp.' UTC'));

        DB::table('users')->insert([
            'id' => self::USER_ID,
            'email' => 'alice@example.com',
            'password' => Hash::make('fixture password', ['rounds' => 4]),
        ]);
        $response = $this->postJson(self::ENDPOINT, ['name' => '  New project  '], ['X-User-Id' => self::USER_ID]);
        $response->assertCreated();

        $id = $response->json('data.id');
        self::assertIsString($id);
        self::assertMatchesRegularExpression('/\A[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $id);

        $project = ['id' => $id, 'name' => 'New project', 'user_id' => self::USER_ID];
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
        $first = ['id' => self::PROJECT_ID, 'name' => 'First project', 'user_id' => self::USER_ID];
        $second = ['id' => '00000000-0000-4000-8000-000000000002', 'name' => 'Second project', 'user_id' => self::USER_ID];
        DB::table('projects')->insert([$second, $first]);

        $this->getJson(self::ENDPOINT)->assertOk()->assertExactJson([
            'data' => [$first, $second],
            'meta' => ['current_page' => 1, 'per_page' => 20, 'total' => 2, 'last_page' => 1],
        ]);
    }

    public function testPaginatesProjectsWithoutCountingSoftDeletedRows(): void
    {
        $first = ['id' => self::PROJECT_ID, 'name' => 'First project', 'user_id' => self::USER_ID];
        $deleted = ['id' => '00000000-0000-4000-8000-000000000002', 'name' => 'Deleted project', 'user_id' => self::USER_ID];
        $last = ['id' => '00000000-0000-4000-8000-000000000003', 'name' => 'Last project', 'user_id' => self::USER_ID];
        DB::table('projects')->insert([$last, $deleted, $first]);
        $this->deleteJson(self::ENDPOINT.'/'.$deleted['id'])->assertNoContent();

        $this->getJson(self::ENDPOINT.'?page=2&per_page=1')->assertOk()->assertExactJson([
            'data' => [$last],
            'meta' => ['current_page' => 2, 'per_page' => 1, 'total' => 2, 'last_page' => 2],
        ]);
        $this->getJson(self::ENDPOINT.'?page=3&per_page=1')->assertOk()->assertExactJson([
            'data' => [],
            'meta' => ['current_page' => 3, 'per_page' => 1, 'total' => 2, 'last_page' => 2],
        ]);
    }

    public function testRejectsInvalidPaginationParameters(): void
    {
        foreach (['page=0&per_page=101', 'page[]=1&per_page=abc', 'page=9223372036854775807&per_page='] as $query) {
            $this->getJson(self::ENDPOINT.'?'.$query)
                ->assertUnprocessable()
                ->assertJsonPath('error.code', 'validation_failed')
                ->assertJsonStructure(['error' => ['details' => ['page', 'per_page']]]);
        }
    }

    public function testUpdatesNameAndUpdateTimestamp(): void
    {
        $createdAt = '2026-01-01 10:00:00';
        $updatedAt = '2026-01-01 11:00:00';
        DB::table('projects')->insert([
            'id' => self::PROJECT_ID,
            'name' => 'Old name',
            'user_id' => self::USER_ID,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        $this->travelTo(new DateTimeImmutable($updatedAt.' UTC'));

        $this->putJson(self::ENDPOINT.'/'.self::PROJECT_ID, ['name' => '  Updated name  '])
            ->assertOk()
            ->assertExactJson(['data' => ['id' => self::PROJECT_ID, 'name' => 'Updated name', 'user_id' => self::USER_ID]]);
        $this->assertDatabaseHas('projects', [
            'id' => self::PROJECT_ID,
            'name' => 'Updated name',
            'user_id' => self::USER_ID,
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
            'deleted_at' => null,
        ]);
    }

    public function testSoftDeletesProjectIdempotently(): void
    {
        DB::table('projects')->insert(['id' => self::PROJECT_ID, 'name' => 'Project to delete', 'user_id' => self::USER_ID]);

        $deletedAt = '2026-01-01 10:00:00';
        $this->travelTo(new DateTimeImmutable($deletedAt.' UTC'));
        $this->deleteJson(self::ENDPOINT.'/'.self::PROJECT_ID)->assertNoContent();
        $this->assertSoftDeleted('projects', ['id' => self::PROJECT_ID]);

        $this->travelTo(new DateTimeImmutable('2026-01-01 11:00:00 UTC'));
        $this->deleteJson(self::ENDPOINT.'/'.self::PROJECT_ID)->assertNoContent();
        $this->assertDatabaseHas('projects', ['id' => self::PROJECT_ID, 'deleted_at' => $deletedAt]);

        $this->getJson(self::ENDPOINT)->assertOk()->assertExactJson([
            'data' => [],
            'meta' => ['current_page' => 1, 'per_page' => 20, 'total' => 0, 'last_page' => 1],
        ]);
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

    public function testRejectsCreationWithoutUserIntegration(): void
    {
        $this->app->bind(ProjectUserValidator::class, UnavailableProjectUserValidator::class);

        $this->postJson(self::ENDPOINT, ['name' => 'Project'], ['X-User-Id' => self::USER_ID])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.user_id.0', 'User assignment is unavailable. Install the orbito/integration-project Composer package.');
        $this->assertDatabaseCount('projects', 0);
    }

    public function testReturnsInternalErrorForCorruptedProject(): void
    {
        DB::table('projects')->insert(['id' => self::PROJECT_ID, 'name' => '  ', 'user_id' => self::USER_ID]);

        $this->getJson(self::ENDPOINT.'/'.self::PROJECT_ID)
            ->assertInternalServerError()
            ->assertExactJson(['error' => ['code' => 'internal_error', 'message' => 'Server Error']]);
    }
}
