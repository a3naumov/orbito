<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Tests\Feature\Adapter\Project;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Orbito\Integration\User\Port\Auth\AuthenticatedUser;
use Orbito\Integration\User\Port\Auth\Exception\AuthenticatedUserLookupFailed;

final class ProjectUserAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private const string PROJECTS = '/api/projects';
    private const string REGISTER = '/api/users/register';
    private const string ME = '/api/users/me';
    private const string LOGIN = '/api/auth/login';
    private const string ORIGIN = 'https://orbito.test';
    private const string PASSWORD = 'fixture password';
    private const string ALICE = 'alice@example.com';
    private const string BOB = 'bob@example.com';

    private string $keyDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests()->fake(['https://api.pwnedpasswords.com/range/*' => Http::response()]);
        $this->keyDirectory = sys_get_temp_dir().'/orbito-project-auth-'.bin2hex(random_bytes(8));

        config([
            'app.url' => self::ORIGIN,
            'jwt-auth.access.algorithm' => 'RS256',
            'jwt-auth.access.private_key' => $this->keyDirectory.'/private.pem',
            'jwt-auth.access.public_key' => $this->keyDirectory.'/public.pem',
            'jwt-auth.access.passphrase' => null,
        ]);
        $this->artisan('jwt-auth:generate-keypair')->assertSuccessful();
    }

    protected function tearDown(): void
    {
        try {
            parent::tearDown();
        } finally {
            if (isset($this->keyDirectory)) {
                new Filesystem()->deleteDirectory($this->keyDirectory);
            }
        }
    }

    public function testCreatesAndReadsProjectAssignedToTheAuthenticatedUser(): void
    {
        $userId = $this->createUser(email: self::ALICE);
        $this->withToken($this->login(email: self::ALICE));

        $this->getJson(self::ME)
            ->assertOk()
            ->assertExactJson(['data' => ['id' => $userId, 'email' => self::ALICE, 'first_name' => null, 'last_name' => null]]);

        $response = $this->postJson(self::PROJECTS, ['name' => 'Project', 'key' => 'PR']);
        $response->assertCreated();

        $projectId = $response->json('data.id');
        self::assertIsString($projectId);
        $project = ['id' => $projectId, 'name' => 'Project', 'key' => 'PR', 'description' => null];

        $response->assertExactJson(['data' => $project]);
        $this->assertDatabaseHas('projects', [...$project, 'user_id' => $userId]);
        $this->getJson(self::PROJECTS.'/'.$projectId)->assertOk()->assertExactJson(['data' => $project]);
        $this->getJson(self::PROJECTS)->assertOk()->assertExactJson([
            'data' => [$project],
            'meta' => ['current_page' => 1, 'per_page' => 20, 'total' => 1, 'last_page' => 1],
        ]);
    }

    public function testUsesTheTokenIdentityDespiteAnInjectedUserId(): void
    {
        $aliceId = $this->createUser(email: self::ALICE);
        $bobId = $this->createUser(email: self::BOB);
        $this->withToken($this->login(email: self::ALICE));

        $this->postJson(self::PROJECTS, ['name' => 'Project', 'key' => 'PR', 'user_id' => $bobId], ['X-User-Id' => $bobId])
            ->assertCreated()
            ->assertJsonMissingPath('data.user_id');
        $this->assertDatabaseHas('projects', ['name' => 'Project', 'user_id' => $aliceId]);
    }

    public function testListsProjectsForTheTokenIdentityAndAllowsDifferentOwnersToReuseKeys(): void
    {
        $aliceId = $this->createUser(email: self::ALICE);
        $bobId = $this->createUser(email: self::BOB);
        $aliceToken = $this->login(email: self::ALICE);
        $bobToken = $this->login(email: self::BOB);

        $aliceProjectId = $this->withToken($aliceToken)->postJson(self::PROJECTS, ['name' => 'Alice project', 'key' => 'PR'])
            ->assertCreated()->json('data.id');

        $this->withToken($bobToken)->getJson(self::PROJECTS)->assertOk()->assertExactJson([
            'data' => [],
            'meta' => ['current_page' => 1, 'per_page' => 20, 'total' => 0, 'last_page' => 1],
        ]);
        $bobProjectId = $this->postJson(self::PROJECTS, ['name' => 'Bob project', 'key' => 'pr'])
            ->assertCreated()
            ->assertJsonPath('data.key', 'PR')
            ->json('data.id');
        $this->assertDatabaseHas('projects', ['id' => $aliceProjectId, 'user_id' => $aliceId]);
        $this->assertDatabaseHas('projects', ['id' => $bobProjectId, 'user_id' => $bobId]);

        $this->getJson(self::PROJECTS.'?user_id='.$aliceId, ['X-User-Id' => $aliceId])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $bobProjectId)
            ->assertJsonPath('meta.total', 1);
        $this->withToken($aliceToken)->getJson(self::PROJECTS)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $aliceProjectId)
            ->assertJsonPath('meta.total', 1);
    }

    public function testRejectsProjectCreationWithoutAValidToken(): void
    {
        $userId = $this->createUser(email: self::ALICE);

        $this->postJson(self::PROJECTS, ['name' => 'Project', 'key' => 'PR'], ['X-User-Id' => $userId])->assertUnauthorized();
        $this->withToken('invalid.token.signature')->postJson(self::PROJECTS, ['name' => 'Project', 'key' => 'PR'])->assertUnauthorized();
        $this->assertDatabaseCount('projects', 0);
    }

    public function testPreservesAssignmentAfterUserIsDeleted(): void
    {
        $userId = $this->createUser(email: self::ALICE);
        $this->createUser(email: self::BOB);
        $aliceToken = $this->login(email: self::ALICE);
        $bobToken = $this->login(email: self::BOB);

        $this->withToken($aliceToken);
        $projectId = $this->postJson(self::PROJECTS, ['name' => 'Project', 'key' => 'PR'])
            ->assertCreated()
            ->json('data.id');
        self::assertIsString($projectId);
        $url = self::PROJECTS.'/'.$projectId;

        DB::table('users')->where('id', $userId)->delete();

        $this->postJson(self::PROJECTS, ['name' => 'Another project', 'key' => 'AP'])->assertUnauthorized();

        $this->withToken($bobToken);
        $this->getJson($url)->assertNotFound();
        $this->putJson($url, ['name' => 'Renamed project', 'key' => 'PR'])->assertNotFound();
        $this->deleteJson($url)->assertNoContent();

        $this->assertDatabaseHas('projects', [
            'id' => $projectId,
            'name' => 'Project',
            'user_id' => $userId,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseCount('projects', 1);
    }

    public function testReportsAuthenticatedUserLookupFailureAsServerError(): void
    {
        $this->createUser(email: self::ALICE);
        $this->withToken($this->login(email: self::ALICE));
        $this->mock(AuthenticatedUser::class)->shouldReceive('userId')->twice()->andThrow(new AuthenticatedUserLookupFailed());

        $this->getJson(self::ME)
            ->assertInternalServerError()
            ->assertExactJson(['error' => ['code' => 'internal_error', 'message' => 'Server Error']]);
        $this->postJson(self::PROJECTS, ['name' => 'Project', 'key' => 'PR'])
            ->assertInternalServerError()
            ->assertExactJson(['error' => ['code' => 'internal_error', 'message' => 'Server Error']]);
        $this->assertDatabaseCount('projects', 0);
    }

    private function createUser(string $email): string
    {
        $id = $this->postJson(self::REGISTER, ['email' => $email, 'password' => self::PASSWORD])
            ->assertCreated()
            ->json('data.id');
        self::assertIsString($id);

        return $id;
    }

    private function login(string $email): string
    {
        $token = $this->postJson(self::LOGIN, ['email' => $email, 'password' => self::PASSWORD], ['Origin' => self::ORIGIN])
            ->assertOk()
            ->json('access_token');
        self::assertIsString($token);

        return $token;
    }
}
