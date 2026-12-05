<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Tests\Feature\Adapter\Project;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use LogicException;

final class ProjectUserAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private const string PROJECTS = '/api/projects';
    private const string REGISTER = '/api/users/register';
    private const string UNKNOWN_USER_ID = '00000000-0000-4000-8000-000000000001';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests()->fake(['https://api.pwnedpasswords.com/range/*' => Http::response()]);
        $this->withoutMiddleware(Authenticate::class);
    }

    public function testCreatesAndReadsProjectAssignedToAnActiveUser(): void
    {
        $userId = $this->createUser(email: 'alice@example.com');
        $response = $this->postJson(self::PROJECTS, ['name' => 'Project'], ['X-User-Id' => $userId]);
        $response->assertCreated();

        $projectId = $response->json('data.id');
        self::assertIsString($projectId);
        $project = ['id' => $projectId, 'name' => 'Project', 'user_id' => $userId];

        $response->assertExactJson(['data' => $project]);
        $this->assertDatabaseHas('projects', $project);
        $this->getJson(self::PROJECTS.'/'.$projectId)->assertOk()->assertExactJson(['data' => $project]);
        $this->getJson(self::PROJECTS)->assertOk()->assertExactJson([
            'data' => [$project],
            'meta' => ['current_page' => 1, 'per_page' => 20, 'total' => 1, 'last_page' => 1],
        ]);
    }

    public function testReadsConfiguredUserHeaderAndIgnoresUserIdInBody(): void
    {
        $header = 'X-Project-User';
        config(['project.user_header' => $header]);

        $first = $this->createUser(email: 'alice@example.com');
        $second = $this->createUser(email: 'bob@example.com');

        $this->postJson(self::PROJECTS, ['name' => 'First project'], [$header => $first])
            ->assertCreated()
            ->assertJsonPath('data.user_id', $first);
        $this->postJson(self::PROJECTS, ['name' => 'Second project', 'user_id' => $first], [$header => $second])
            ->assertCreated()
            ->assertJsonPath('data.user_id', $second);
        $this->postJson(self::PROJECTS, ['name' => 'Project without a user', 'user_id' => $first], ['X-User-Id' => $first])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.details.user_id.0', 'A user identifier is required.');

        $this->postJson(self::PROJECTS, ['name' => 'Invalid project'], [$header => 'invalid-uuid'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.details.user_id.0', 'The X-Project-User header must be a valid UUID.');
        $this->assertDatabaseCount('projects', 2);
    }

    public function testRejectsAssignmentToAnUnknownUser(): void
    {
        $message = 'The selected user does not exist.';

        $this->postJson(self::PROJECTS, ['name' => 'Project'], ['X-User-Id' => self::UNKNOWN_USER_ID])
            ->assertUnprocessable()
            ->assertExactJson([
                'error' => [
                    'code' => 'validation_failed',
                    'message' => $message,
                    'details' => ['user_id' => [$message]],
                ],
            ]);
        $this->assertDatabaseCount('projects', 0);
    }

    public function testPreservesAssignmentAfterUserIsDeleted(): void
    {
        $userId = $this->createUser(email: 'alice@example.com');
        $otherUserId = $this->createUser(email: 'bob@example.com');
        $projectId = $this->postJson(self::PROJECTS, ['name' => 'Project'], ['X-User-Id' => $userId])
            ->assertCreated()
            ->json('data.id');
        self::assertIsString($projectId);
        $url = self::PROJECTS.'/'.$projectId;

        DB::table('users')->where('id', $userId)->delete();

        $this->getJson($url)->assertOk()->assertJsonPath('data.user_id', $userId);
        $this->putJson($url, ['name' => 'Renamed project', 'user_id' => $otherUserId], ['X-User-Id' => $otherUserId])
            ->assertOk()
            ->assertExactJson(['data' => ['id' => $projectId, 'name' => 'Renamed project', 'user_id' => $userId]]);
        $this->putJson($url, ['name' => 'Final name'], ['X-User-Id' => 'invalid-uuid'])
            ->assertOk()
            ->assertJsonPath('data.user_id', $userId);

        $this->postJson(self::PROJECTS, ['name' => 'Another project'], ['X-User-Id' => $userId])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.user_id.0', 'The selected user does not exist.');

        $this->assertDatabaseHas('projects', ['id' => $projectId, 'name' => 'Final name', 'user_id' => $userId]);
        $this->assertDatabaseCount('projects', 1);
    }

    public function testReportsUserLookupFailureAsServerError(): void
    {
        DB::table('users')->insert([
            'id' => self::UNKNOWN_USER_ID,
            'email' => 'invalid-email',
            'password' => Hash::make('fixture password', ['rounds' => 4]),
        ]);

        $this->postJson(self::PROJECTS, ['name' => 'Project'], ['X-User-Id' => self::UNKNOWN_USER_ID])
            ->assertInternalServerError()
            ->assertExactJson(['error' => ['code' => 'internal_error', 'message' => 'Server Error']]);
        $this->assertDatabaseCount('projects', 0);
    }

    private function createUser(string $email): string
    {
        $id = $this->postJson(self::REGISTER, ['email' => $email, 'password' => 'fixture password'])
            ->assertCreated()
            ->json('data.id');
        self::assertIsString($id);

        return $id;
    }
}
