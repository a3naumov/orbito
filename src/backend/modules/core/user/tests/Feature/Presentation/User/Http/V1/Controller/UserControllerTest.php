<?php

declare(strict_types=1);

namespace Orbito\Core\User\Tests\Feature\Presentation\User\Http\V1\Controller;

use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use LogicException;

final class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private const string USERS = '/api/v1/users';
    private const string ME = self::USERS.'/me';
    private const string USER_ID = '00000000-0000-4000-8000-000000000001';

    public function testCreatesUserWithNormalizedEmailAndUuidV7(): void
    {
        $timestamp = '2026-01-01 10:00:00';
        $this->travelTo(new DateTimeImmutable($timestamp.' UTC'));

        $response = $this->postJson(self::USERS, ['email' => '  Alice@Example.COM  ']);
        $response->assertCreated();

        $id = $response->json('data.id');
        self::assertIsString($id);
        self::assertMatchesRegularExpression('/\A[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $id);

        $user = ['id' => $id, 'email' => 'alice@example.com'];
        $response->assertExactJson(['data' => $user]);
        $this->assertDatabaseHas('users', [
            ...$user,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
            'deleted_at' => null,
        ]);
        $this->getJson(self::ME, ['X-User-Id' => $id])->assertOk()->assertExactJson(['data' => $user]);
    }

    public function testRejectsDuplicateEmailRegardlessOfCase(): void
    {
        $created = $this->postJson(self::USERS, ['email' => 'alice@example.com'])->assertCreated();

        $this->postJson(self::USERS, ['email' => '  Alice@Example.COM  '])
            ->assertStatus(409)
            ->assertExactJson(['error' => [
                'code' => 'email_already_exists',
                'message' => 'A user with this email already exists.',
            ]]);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['id' => $created->json('data.id'), 'email' => 'alice@example.com']);
    }

    public function testRejectsMissingAndMalformedEmail(): void
    {
        $this->postJson(self::USERS)
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.details.email.0', 'The email field is required.');

        $this->postJson(self::USERS, ['email' => 'invalid-email'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.details.email.0', 'The email must be a valid email address of up to 255 characters.');
        $this->assertDatabaseCount('users', 0);
    }

    public function testReadsTheCurrentUserHeaderForEachRequest(): void
    {
        $first = ['id' => self::USER_ID, 'email' => 'first@example.com'];
        $second = ['id' => '00000000-0000-4000-8000-000000000002', 'email' => 'second@example.com'];
        DB::table('users')->insert([$first, $second]);

        $this->getJson(self::ME, ['X-User-Id' => $first['id']])->assertOk()->assertExactJson(['data' => $first]);
        $this->getJson(self::ME, ['X-User-Id' => $second['id']])->assertOk()->assertExactJson(['data' => $second]);
        $this->getJson(self::ME)
            ->assertUnauthorized()
            ->assertExactJson(['error' => ['code' => 'unauthenticated', 'message' => 'A user identifier is required.']]);
    }

    public function testRejectsMalformedUserHeader(): void
    {
        $this->getJson(self::ME, ['X-User-Id' => 'invalid-uuid'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.details.user_id.0', 'The X-User-Id header must be a valid UUID.');
    }

    public function testReturnsNotFoundForUnknownUser(): void
    {
        $this->getJson(self::ME, ['X-User-Id' => self::USER_ID])
            ->assertNotFound()
            ->assertExactJson(['error' => ['code' => 'user_not_found', 'message' => 'User not found.']]);
    }

    public function testReturnsNotFoundForSoftDeletedUser(): void
    {
        DB::table('users')->insert([
            'id' => self::USER_ID,
            'email' => 'alice@example.com',
            'deleted_at' => '2026-01-01 10:00:00',
        ]);

        $this->getJson(self::ME, ['X-User-Id' => self::USER_ID])
            ->assertNotFound()
            ->assertExactJson(['error' => ['code' => 'user_not_found', 'message' => 'User not found.']]);
    }

    public function testReadsTheConfiguredUserHeader(): void
    {
        config(['user.id_header' => 'X-Current-User']);
        $user = ['id' => self::USER_ID, 'email' => 'alice@example.com'];
        DB::table('users')->insert($user);

        $this->getJson(self::ME, ['X-Current-User' => self::USER_ID])
            ->assertOk()
            ->assertExactJson(['data' => $user]);
    }

    protected function beforeRefreshingDatabase(): void
    {
        $connection = DB::connection();

        if ($this->app->environment('testing') !== true
            || $connection->getDriverName() !== 'pgsql'
            || $connection->getDatabaseName() !== 'orbito_test'
        ) {
            throw new LogicException('User tests require the orbito_test PostgreSQL database in the testing environment.');
        }
    }
}
