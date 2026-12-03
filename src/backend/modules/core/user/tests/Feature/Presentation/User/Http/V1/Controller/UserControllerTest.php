<?php

declare(strict_types=1);

namespace Orbito\Core\User\Tests\Feature\Presentation\User\Http\V1\Controller;

use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Orbito\Core\User\Application\User\Contract\PasswordHasher;
use Orbito\Core\User\Application\User\Exception\PasswordHashingFailed;

final class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private const string REGISTER = '/api/v1/users/register';
    private const string PASSWORD = '  correct horse battery staple  ';

    public function testRegistersUserWithNormalizedEmailUuidV7AndPasswordHash(): void
    {
        $timestamp = '2026-01-01 10:00:00';
        $this->travelTo(new DateTimeImmutable($timestamp.' UTC'));

        $response = $this->postJson(self::REGISTER, ['email' => '  Alice@Example.COM  ', 'password' => self::PASSWORD]);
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

        $hash = DB::table('users')->where('id', $id)->value('password');
        self::assertIsString($hash);
        self::assertNotSame(self::PASSWORD, $hash);
        self::assertTrue(Hash::check(self::PASSWORD, $hash));
    }

    public function testRejectsDuplicateEmailRegardlessOfCase(): void
    {
        $created = $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => self::PASSWORD])->assertCreated();

        $this->postJson(self::REGISTER, ['email' => '  Alice@Example.COM  ', 'password' => 'different password'])
            ->assertStatus(409)
            ->assertExactJson(['error' => [
                'code' => 'email_already_exists',
                'message' => 'A user with this email already exists.',
            ]]);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['id' => $created->json('data.id'), 'email' => 'alice@example.com']);
        $hash = DB::table('users')->where('id', $created->json('data.id'))->value('password');
        self::assertIsString($hash);
        self::assertTrue(Hash::check(self::PASSWORD, $hash));
    }

    public function testRejectsMissingAndMalformedEmail(): void
    {
        $this->postJson(self::REGISTER)
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.details.email.0', 'The email field is required.');

        $this->postJson(self::REGISTER, ['email' => 'invalid-email', 'password' => self::PASSWORD])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.details.email.0', 'The email must be a valid email address of up to 255 characters.');
        $this->assertDatabaseCount('users', 0);
    }

    public function testRejectsMissingShortOversizedAndNullBytePasswords(): void
    {
        $this->postJson(self::REGISTER, ['email' => 'alice@example.com'])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.password.0', 'The password field is required.');

        foreach (['short', str_repeat('é', 37), "valid\0password"] as $password) {
            $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => $password])
                ->assertUnprocessable()
                ->assertJsonStructure(['error' => ['details' => ['password']]]);
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function testDoesNotCreateUserWhenPasswordHashingFails(): void
    {
        $this->mock(PasswordHasher::class)
            ->shouldReceive('hash')
            ->once()
            ->andThrow(new PasswordHashingFailed(message: 'Test password hashing failure.'));

        $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => self::PASSWORD])
            ->assertInternalServerError();

        $this->assertDatabaseCount('users', 0);
    }

    public function testOldRegistrationRoutesAreUnavailable(): void
    {
        $payload = ['email' => 'alice@example.com', 'password' => self::PASSWORD];

        $this->postJson('/api/v1/users', $payload)->assertNotFound();
        $this->postJson('/api/v1/auth/register', $payload)->assertNotFound();
        $this->assertDatabaseCount('users', 0);
    }
}
