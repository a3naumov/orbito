<?php

declare(strict_types=1);

namespace Orbito\Core\User\Tests\Feature\Presentation\User\Http\Controller;

use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Orbito\Core\User\Application\User\Contract\PasswordHasher;
use Orbito\Core\User\Application\User\Exception\PasswordHashingFailed;
use Orbito\Core\User\Domain\User\Password\Contract\PasswordRule;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Persistence\Eloquent\Model\UserModel;

final class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private const string REGISTER = '/api/users/register';
    private const string PASSWORD = '  correct horse battery staple  ';
    private const string PWNED_RANGE_URL = 'https://api.pwnedpasswords.com/range/';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    public function testRegistersUserWithNormalizedEmailUuidV7AndPasswordHash(): void
    {
        $digest = strtoupper(sha1(self::PASSWORD));
        $this->fakePwnedPasswords(body: substr($digest, 5).':0');
        $timestamp = '2026-01-01 10:00:00';
        $this->travelTo(new DateTimeImmutable($timestamp.' UTC'));

        $response = $this->postJson(self::REGISTER, ['email' => '  Alice@Example.COM  ', 'password' => self::PASSWORD]);
        $response->assertCreated();

        $id = $response->json('data.id');
        self::assertIsString($id);
        self::assertMatchesRegularExpression('/\A[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $id);

        $user = ['id' => $id, 'email' => 'alice@example.com', 'first_name' => null, 'last_name' => null];
        $response->assertExactJson(['data' => $user]);
        $this->assertDatabaseHas('users', [
            ...$user,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        $hash = DB::table('users')->where('id', $id)->value('password');
        self::assertIsString($hash);
        self::assertNotSame(self::PASSWORD, $hash);
        self::assertTrue(Hash::check(self::PASSWORD, $hash));

        Http::assertSentCount(1);
        Http::assertSent(static fn (Request $request): bool => 'GET' === $request->method()
            && self::PWNED_RANGE_URL.substr($digest, 0, 5) === $request->url()
            && $request->hasHeader('Add-Padding', 'true')
            && '' === $request->body());
    }

    public function testRejectsDuplicateEmailRegardlessOfCaseBeforeCheckingThePassword(): void
    {
        $compromisedPassword = '123456789';
        $this->fakePwnedPasswords(body: substr(strtoupper(sha1($compromisedPassword)), 5).':1');
        $created = $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => self::PASSWORD])->assertCreated();

        foreach (['short', $compromisedPassword] as $password) {
            $this->postJson(self::REGISTER, ['email' => '  Alice@Example.COM  ', 'password' => $password])
                ->assertStatus(409)
                ->assertExactJson(['error' => [
                    'code' => 'email_already_exists',
                    'message' => 'A user with this email already exists.',
                ]]);
        }

        Http::assertSentCount(1);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['id' => $created->json('data.id'), 'email' => 'alice@example.com']);
        $hash = DB::table('users')->where('id', $created->json('data.id'))->value('password');
        self::assertIsString($hash);
        self::assertTrue(Hash::check(self::PASSWORD, $hash));
    }

    public function testAllowsReusingEmailAfterUserIsDeleted(): void
    {
        $this->fakePwnedPasswords();
        $created = $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => self::PASSWORD])->assertCreated();
        $id = $created->json('data.id');
        UserModel::query()->whereKey($id)->delete();

        $registered = $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => self::PASSWORD])->assertCreated();

        self::assertNotSame($id, $registered->json('data.id'));
        $this->assertDatabaseCount('users', 1);
    }

    public function testRejectsMissingAndMalformedEmail(): void
    {
        $this->fakePwnedPasswords();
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
        $this->fakePwnedPasswords();
        $this->postJson(self::REGISTER, ['email' => 'alice@example.com'])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.password.0', 'The password field is required.');

        foreach (['1234567', str_repeat('é', 7)] as $password) {
            $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => $password])
                ->assertUnprocessable()
                ->assertJsonPath('error.details.password.0', 'The password field must be at least 8 characters.');
        }

        foreach ([str_repeat('é', 37), "a long password with a\0 byte"] as $password) {
            $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => $password])
                ->assertUnprocessable()
                ->assertJsonPath('error.details.password.0', 'The password must be at most 72 bytes and cannot contain a null byte.');
        }

        Http::assertNothingSent();
        $this->assertDatabaseCount('users', 0);
    }

    public function testAcceptsUnicodePasswordAtTheBcryptByteLimit(): void
    {
        $this->fakePwnedPasswords();

        $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => str_repeat('é', 36)])
            ->assertCreated();

        Http::assertSentCount(1);
    }

    public function testAcceptsAnUncompromisedPasswordOfExactlyEightCharacters(): void
    {
        $this->fakePwnedPasswords();

        $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => 'éØq3zK9u'])
            ->assertCreated();

        Http::assertSentCount(1);
    }

    public function testRejectsACompromisedPasswordBeforeCreatingTheUser(): void
    {
        $password = '123456789';
        $this->fakePwnedPasswords(body: substr(strtoupper(sha1($password)), 5).':1');

        $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => $password])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.details.password.0', 'The given password has appeared in a data leak. Please choose a different password.');

        Http::assertSentCount(1);
        $this->assertDatabaseCount('users', 0);
    }

    public function testRegistersWhenTheBreachCheckTimesOut(): void
    {
        Http::fake([self::PWNED_RANGE_URL.'*' => Http::failedConnection('Request timed out.')]);

        $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => self::PASSWORD])
            ->assertCreated();

        Http::assertSentCount(1);
    }

    public function testRegistersWhenTheBreachCheckReturnsAnHttpError(): void
    {
        $this->fakePwnedPasswords(status: 503);

        $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => self::PASSWORD])
            ->assertCreated();

        Http::assertSentCount(1);
    }

    public function testUsesTheConfiguredPasswordRules(): void
    {
        config([
            'user.password.min_length' => 10,
            'user.password.mixed_case' => true,
            'user.password.numbers' => true,
            'user.password.symbols' => true,
            'user.password.uncompromised' => false,
        ]);
        $this->fakePwnedPasswords();

        $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => 'allletters'])
            ->assertUnprocessable()
            ->assertJsonCount(3, 'error.details.password');

        $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => 'Str0ng#Key'])
            ->assertCreated();

        Http::assertNothingSent();
    }

    public function testAppliesATaggedPasswordRuleBeforeCheckingForBreaches(): void
    {
        $this->fakePwnedPasswords();
        $message = 'The password failed a custom strength check.';
        $rule = $this->createMock(PasswordRule::class);
        $rule->expects(self::once())->method('violation')->with(self::PASSWORD)->willReturn($message);
        $this->app->instance(PasswordRule::class, $rule);
        $this->app->tag(PasswordRule::class, 'user.password.rules.strength');

        $this->postJson(self::REGISTER, ['email' => 'alice@example.com', 'password' => self::PASSWORD])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.password.0', $message);

        Http::assertNothingSent();
        $this->assertDatabaseCount('users', 0);
    }

    public function testDoesNotCreateUserWhenPasswordHashingFails(): void
    {
        $this->fakePwnedPasswords();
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

        $this->postJson('/api/users', $payload)->assertNotFound();
        $this->postJson('/api/auth/register', $payload)->assertNotFound();
        $this->assertDatabaseCount('users', 0);
    }

    private function fakePwnedPasswords(string $body = '', int $status = 200): void
    {
        Http::fake([self::PWNED_RANGE_URL.'*' => Http::response($body, $status)]);
    }
}
