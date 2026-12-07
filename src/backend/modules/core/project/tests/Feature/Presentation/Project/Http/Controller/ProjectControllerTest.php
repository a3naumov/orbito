<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Tests\Feature\Presentation\Project\Http\Controller;

use DateTimeImmutable;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Orbito\Core\Project\Application\User\Contract\UserState;
use Orbito\Core\Project\Application\User\State\UnavailableUserState;
use Orbito\Shared\Identity\Domain\Identifier\ValueObject\Uuid;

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
        $this->mock(UserState::class)->shouldReceive('userId')->andReturn(Uuid::fromString(value: self::USER_ID));
    }

    public function testCreatesAndReadsProject(): void
    {
        $timestamp = '2026-01-01 10:00:00';
        $this->travelTo(new DateTimeImmutable($timestamp.' UTC'));

        $response = $this->postJson(self::ENDPOINT, [
            'name' => '  New project  ',
            'key' => '  np1  ',
            'description' => "  First line\nSecond line  ",
        ]);
        $response->assertCreated();

        $id = $response->json('data.id');
        self::assertIsString($id);
        self::assertMatchesRegularExpression('/\A[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $id);

        $project = [
            'id' => $id,
            'name' => 'New project',
            'key' => 'NP1',
            'description' => "First line\nSecond line",
        ];
        $response->assertExactJson(['data' => $project]);
        $this->assertDatabaseHas('projects', [
            ...$project,
            'user_id' => self::USER_ID,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
            'deleted_at' => null,
        ]);

        $this->getJson(self::ENDPOINT.'/'.$id)->assertOk()->assertExactJson(['data' => $project]);
    }

    public function testListsProjectsInIdentifierOrder(): void
    {
        $first = ['id' => self::PROJECT_ID, 'name' => 'First project', 'key' => 'FP', 'description' => null];
        $second = ['id' => '00000000-0000-4000-8000-000000000002', 'name' => 'Second project', 'key' => 'SP', 'description' => 'A project'];
        DB::table('projects')->insert([
            ['user_id' => self::USER_ID, ...$second],
            ['user_id' => self::USER_ID, ...$first],
        ]);

        $this->getJson(self::ENDPOINT)->assertOk()->assertExactJson([
            'data' => [$first, $second],
            'meta' => ['current_page' => 1, 'per_page' => 20, 'total' => 2, 'last_page' => 1],
        ]);
    }

    public function testPaginatesOnlyActiveProjectsOwnedByTheCurrentUser(): void
    {
        $first = ['id' => self::PROJECT_ID, 'name' => 'First project', 'key' => 'FP', 'description' => null, 'user_id' => self::USER_ID];
        $deleted = ['id' => '00000000-0000-4000-8000-000000000002', 'name' => 'Deleted project', 'key' => 'DP', 'description' => null, 'user_id' => self::USER_ID];
        $other = [
            'id' => '00000000-0000-4000-8000-000000000003',
            'name' => 'Another user project',
            'key' => 'FP',
            'description' => null,
            'user_id' => '00000000-0000-4000-8000-000000000004',
        ];
        $last = ['id' => '00000000-0000-4000-8000-000000000004', 'name' => 'Last project', 'key' => 'LP', 'description' => null];
        DB::table('projects')->insert([['user_id' => self::USER_ID, ...$last], $other, $deleted, $first]);
        $this->deleteJson(self::ENDPOINT.'/'.$deleted['id'])->assertNoContent();

        $this->getJson(self::ENDPOINT.'?page=2&per_page=1')->assertOk()->assertExactJson([
            'data' => [$last],
            'meta' => ['current_page' => 2, 'per_page' => 1, 'total' => 2, 'last_page' => 2],
        ]);
        $this->getJson(self::ENDPOINT.'?page=3&per_page=1')->assertOk()->assertExactJson([
            'data' => [],
            'meta' => ['current_page' => 3, 'per_page' => 1, 'total' => 2, 'last_page' => 2],
        ]);
        $this->getJson(self::ENDPOINT.'?sort=-name&per_page=1')->assertOk()->assertExactJson([
            'data' => [$last],
            'meta' => ['current_page' => 1, 'per_page' => 1, 'total' => 2, 'last_page' => 2],
        ]);
    }

    public function testSortsProjectsBeforePaginationAndBreaksTiesByIdentifier(): void
    {
        $first = ['id' => self::PROJECT_ID, 'name' => 'Alpha', 'key' => 'AA', 'user_id' => self::USER_ID];
        $second = ['id' => '00000000-0000-4000-8000-000000000002', 'name' => 'Alpha', 'key' => 'ZZ', 'user_id' => self::USER_ID];
        $third = ['id' => '00000000-0000-4000-8000-000000000003', 'name' => 'Beta', 'key' => 'MM', 'user_id' => self::USER_ID];
        DB::table('projects')->insert([$third, $second, $first]);

        $this->getJson(self::ENDPOINT.'?sort=name,-key&per_page=2')
            ->assertOk()
            ->assertJsonPath('data.0.id', $second['id'])
            ->assertJsonPath('data.1.id', $first['id'])
            ->assertJsonPath('meta.total', 3);
        $this->getJson(self::ENDPOINT.'?sort=key')
            ->assertOk()
            ->assertJsonPath('data.1.id', $third['id']);
        $this->getJson(self::ENDPOINT.'?sort=name&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.id', $first['id']);
        $this->getJson(self::ENDPOINT.'?sort=name&per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('data.0.id', $second['id']);
    }

    public function testRejectsInvalidSortParameters(): void
    {
        foreach (['sort=', 'sort[]=name', 'sort=user_id', 'sort=name,-name', 'sort=name,', 'sort=--key'] as $query) {
            $this->getJson(self::ENDPOINT.'?'.$query)
                ->assertUnprocessable()
                ->assertJsonPath('error.code', 'validation_failed')
                ->assertJsonStructure(['error' => ['details' => ['sort']]]);
        }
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

    public function testUpdatesDetailsAndUpdateTimestamp(): void
    {
        $createdAt = '2026-01-01 10:00:00';
        $updatedAt = '2026-01-01 11:00:00';
        DB::table('projects')->insert([
            'id' => self::PROJECT_ID,
            'name' => 'Old name',
            'key' => 'OLD',
            'description' => 'An old description',
            'user_id' => self::USER_ID,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        $this->travelTo(new DateTimeImmutable($updatedAt.' UTC'));

        $project = [
            'id' => self::PROJECT_ID,
            'name' => 'Updated name',
            'key' => 'NEW1234567',
            'description' => null,
        ];

        $this->putJson(self::ENDPOINT.'/'.self::PROJECT_ID, [
            'name' => '  Updated name  ',
            'key' => 'new1234567',
            'description' => " \n ",
        ])
            ->assertOk()
            ->assertExactJson(['data' => $project]);
        $this->assertDatabaseHas('projects', [
            ...$project,
            'user_id' => self::USER_ID,
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
            'deleted_at' => null,
        ]);
    }

    public function testSoftDeletesProjectIdempotently(): void
    {
        DB::table('projects')->insert(['id' => self::PROJECT_ID, 'name' => 'Project to delete', 'key' => 'PD', 'user_id' => self::USER_ID]);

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

    public function testProtectsAnotherUsersProjectWhenAccessedById(): void
    {
        $project = [
            'id' => self::PROJECT_ID,
            'name' => 'Another user project',
            'key' => 'AP',
            'user_id' => '00000000-0000-4000-8000-000000000004',
        ];
        DB::table('projects')->insert($project);
        $path = self::ENDPOINT.'/'.self::PROJECT_ID;

        $this->getJson($path)->assertNotFound()->assertJsonPath('error.code', 'project_not_found');
        $this->putJson($path, ['name' => 'Renamed', 'key' => 'RP'])->assertNotFound()->assertJsonPath('error.code', 'project_not_found');
        $this->deleteJson($path)->assertNoContent();

        $this->assertDatabaseHas('projects', [...$project, 'deleted_at' => null]);
    }

    public function testRejectsMissingName(): void
    {
        $this->postJson(self::ENDPOINT, ['key' => 'NP'])->assertUnprocessable()->assertExactJson([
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

        $this->postJson(self::ENDPOINT, ['name' => str_repeat('я', 256), 'key' => 'NP'])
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

    public function testRequiresAValidKeyAndLimitsDescriptionLength(): void
    {
        $this->postJson(self::ENDPOINT, ['name' => 'Project'])
            ->assertUnprocessable()
            ->assertJsonStructure(['error' => ['details' => ['key']]]);

        foreach (['A', '1A', 'A-B', 'АБ', 'A1234567890'] as $key) {
            $this->postJson(self::ENDPOINT, ['name' => 'Project', 'key' => $key])
                ->assertUnprocessable()
                ->assertJsonPath('error.details.key.0', 'Project key must use 2 to 10 letters and digits and start with a letter.');
        }

        $this->postJson(self::ENDPOINT, ['name' => 'Project', 'key' => 'NP', 'description' => str_repeat('я', 2001)])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.description.0', 'Project description must use 2000 characters or fewer.');
        $this->assertDatabaseCount('projects', 0);

        $description = str_repeat('я', 2000);
        $this->postJson(self::ENDPOINT, ['name' => 'Project', 'key' => 'A123456789', 'description' => $description])
            ->assertCreated()
            ->assertJsonPath('data.key', 'A123456789')
            ->assertJsonPath('data.description', $description);
    }

    public function testRejectsDuplicateKeysOnCreateAndUpdateEvenAfterArchiving(): void
    {
        $this->postJson(self::ENDPOINT, ['name' => 'First project', 'key' => 'AT'])
            ->assertCreated()
            ->assertJsonPath('data.description', null);
        $this->postJson(self::ENDPOINT, ['name' => 'Duplicate', 'key' => 'at'])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.key.0', 'This project key is already in use.');

        DB::table('projects')->insert([
            'id' => self::PROJECT_ID,
            'name' => 'Archived project',
            'key' => 'AP',
            'user_id' => self::USER_ID,
        ]);
        $this->deleteJson(self::ENDPOINT.'/'.self::PROJECT_ID)->assertNoContent();
        $this->postJson(self::ENDPOINT, ['name' => 'Duplicate', 'key' => 'ap'])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.key.0', 'This project key is already in use.');

        $id = $this->postJson(self::ENDPOINT, ['name' => 'Second project', 'key' => 'SP'])
            ->assertCreated()
            ->json('data.id');
        self::assertIsString($id);

        $this->putJson(self::ENDPOINT.'/'.$id, ['name' => 'Renamed', 'key' => 'at'])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.key.0', 'This project key is already in use.');
        $this->getJson(self::ENDPOINT.'/'.$id)
            ->assertOk()
            ->assertJsonPath('data.name', 'Second project')
            ->assertJsonPath('data.key', 'SP');
        $this->putJson(self::ENDPOINT.'/'.$id, ['name' => 'Renamed', 'key' => 'sp'])
            ->assertOk()
            ->assertJsonPath('data.key', 'SP');
    }

    public function testReturnsNotFoundForUnknownProject(): void
    {
        $this->getJson(self::ENDPOINT.'/'.self::PROJECT_ID)
            ->assertNotFound()
            ->assertExactJson(['error' => ['code' => 'project_not_found', 'message' => 'Project not found.']]);
    }

    public function testRejectsProjectRequestsWithoutAnAuthenticatedUser(): void
    {
        $this->app->bind(UserState::class, UnavailableUserState::class);

        $this->getJson(self::ENDPOINT)
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'unauthenticated');
        $this->postJson(self::ENDPOINT, ['name' => 'Project', 'key' => 'PR'])
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'unauthenticated');
        $path = self::ENDPOINT.'/'.self::PROJECT_ID;
        $this->getJson($path)->assertUnauthorized();
        $this->putJson($path, ['name' => 'Project', 'key' => 'PR'])->assertUnauthorized();
        $this->deleteJson($path)->assertUnauthorized();
        $this->assertDatabaseCount('projects', 0);
    }

    public function testReturnsInternalErrorForCorruptedProject(): void
    {
        DB::table('projects')->insert(['id' => self::PROJECT_ID, 'name' => '  ', 'key' => 'PR', 'user_id' => self::USER_ID]);

        $this->getJson(self::ENDPOINT.'/'.self::PROJECT_ID)
            ->assertInternalServerError()
            ->assertExactJson(['error' => ['code' => 'internal_error', 'message' => 'Server Error']]);
    }
}
