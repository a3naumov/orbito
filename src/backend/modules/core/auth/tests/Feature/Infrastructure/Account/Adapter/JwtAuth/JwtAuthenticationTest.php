<?php

declare(strict_types=1);

namespace Orbito\Core\Auth\Tests\Feature\Infrastructure\Account\Adapter\JwtAuth;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Cookie;

final class JwtAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const string LOGIN = '/api/auth/login';
    private const string REGISTER = '/api/users/register';
    private const string LOGOUT = '/api/auth/logout';
    private const string REFRESH = '/api/auth/refresh';
    private const string ME = '/api/users/me';
    private const string EMAIL = 'alice@example.com';
    private const string PASSWORD = '  correct horse battery staple  ';
    private const string ORIGIN = 'https://orbito.test';
    private const string COOKIE = 'jwt_refresh';

    private string $keyDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests()->fake(['https://api.pwnedpasswords.com/range/*' => Http::response()]);

        $this->keyDirectory = sys_get_temp_dir().'/orbito-auth-'.bin2hex(random_bytes(8));

        config([
            'app.url' => self::ORIGIN,
            'jwt-auth.access.algorithm' => 'RS256',
            'jwt-auth.access.private_key' => $this->keyDirectory.'/private.pem',
            'jwt-auth.access.public_key' => $this->keyDirectory.'/public.pem',
            'jwt-auth.access.passphrase' => null,
            'jwt-auth.refresh.cookie.secure' => true,
        ]);
        $this->artisan('jwt-auth:generate-keypair')->assertSuccessful();
        $this->withCredentials();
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

    public function testLoginIssuesAccessTokenAndRestrictedRefreshCookie(): void
    {
        $account = $this->registerAccount();
        $alternate = $this->postJson(self::REGISTER, ['email' => 'other@example.com', 'password' => self::PASSWORD])
            ->assertCreated()
            ->json('data.id');
        self::assertIsString($alternate);

        $this->getJson(self::ME, ['X-User-Id' => $account['id']])->assertUnauthorized();

        $login = $this->login();
        $login->assertJsonPath('token_type', 'Bearer')->assertJsonMissingPath('refresh_token');
        $access = $login->json('access_token');
        self::assertIsString($access);

        $cookie = $this->refreshCookie(response: $login);
        self::assertTrue($cookie->isHttpOnly());
        self::assertTrue($cookie->isSecure());
        self::assertSame(Cookie::SAMESITE_LAX, $cookie->getSameSite());
        self::assertSame('/api/auth', $cookie->getPath());

        $this->getJson(self::ME, ['Authorization' => 'Bearer '.$access, 'X-User-Id' => $alternate])
            ->assertOk()
            ->assertExactJson(['data' => $account]);
    }

    public function testRejectsWrongPasswordsAndUnknownUsers(): void
    {
        $this->registerAccount();

        $this->postJson(self::LOGIN, ['email' => self::EMAIL, 'password' => trim(self::PASSWORD)], ['Origin' => self::ORIGIN])
            ->assertUnauthorized()
            ->assertCookieMissing(self::COOKIE);
        $this->postJson(self::LOGIN, ['email' => 'other@example.com', 'password' => self::PASSWORD], ['Origin' => self::ORIGIN])
            ->assertUnauthorized()
            ->assertCookieMissing(self::COOKIE);
    }

    public function testUpdatesOnlyTheAuthenticatedUsersNames(): void
    {
        $account = $this->registerAccount();
        $alternate = $this->postJson(self::REGISTER, ['email' => 'other@example.com', 'password' => self::PASSWORD])
            ->assertCreated()
            ->json('data.id');
        self::assertIsString($alternate);

        $names = ['first_name' => '  Sofia  ', 'last_name' => '  Érard  '];
        $this->patchJson(self::ME, $names)->assertUnauthorized();

        $token = $this->login()->json('access_token');
        self::assertIsString($token);
        $saved = [...$account, 'first_name' => 'Sofia', 'last_name' => 'Érard'];
        $this->withToken($token)->patchJson(
            self::ME,
            [...$names, 'id' => $alternate, 'email' => 'changed@example.com', 'password' => 'ignored'],
            ['X-User-Id' => $alternate],
        )->assertOk()->assertExactJson(['data' => $saved]);
        $this->getJson(self::ME)->assertOk()->assertExactJson(['data' => $saved]);
        $this->assertDatabaseHas('users', ['id' => $alternate, 'first_name' => null, 'last_name' => null]);
    }

    public function testValidatesBothProfileNamesBeforeWriting(): void
    {
        $account = $this->registerAccount();
        $token = $this->login()->json('access_token');
        self::assertIsString($token);

        $this->withToken($token)->patchJson(self::ME, ['first_name' => '  ', 'last_name' => str_repeat('é', 101)])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonStructure(['error' => ['details' => ['first_name', 'last_name']]]);
        $this->patchJson(self::ME, ['first_name' => "Sof\0ia", 'last_name' => 'Chen'])
            ->assertUnprocessable()
            ->assertJsonStructure(['error' => ['details' => ['first_name']]]);
        $this->getJson(self::ME)->assertOk()->assertExactJson(['data' => $account]);
    }

    public function testAcceptsAnExistingPasswordShorterThanTheRegistrationMinimum(): void
    {
        $password = 'oldpass';
        DB::table('users')->insert([
            'id' => (string) Str::uuid7(),
            'email' => self::EMAIL,
            'password' => Hash::make($password),
        ]);

        $this->postJson(self::LOGIN, ['email' => self::EMAIL, 'password' => $password], ['Origin' => self::ORIGIN])
            ->assertOk()
            ->assertJsonStructure(['access_token']);

        Http::assertNothingSent();
    }

    public function testApiRoutesRequireAValidAccessTokenByDefault(): void
    {
        $this->getJson('/api/projects')->assertUnauthorized();
        $this->getJson('/api/tasks')->assertUnauthorized();
        $this->json('QUERY', '/api/search', ['type' => 'projects'])->assertUnauthorized();

        $this->registerAccount();
        $access = $this->login()->json('access_token');
        self::assertIsString($access);

        $this->withToken($access)->getJson('/api/projects')->assertOk();
        $this->getJson('/api/tasks')->assertOk();
        $this->json('QUERY', '/api/search', ['type' => 'projects'])
            ->assertUnprocessable()
            ->assertJsonStructure(['error' => ['details' => ['q']]]);
    }

    public function testUnauthenticatedApiRequestReturnsJsonWithoutAnAcceptHeader(): void
    {
        $this->get(self::ME)
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'unauthenticated');
    }

    public function testPreservesTheStoredHashWhenTheHashingCostChanges(): void
    {
        config(['hashing.bcrypt.rounds' => 5]);
        $account = $this->registerAccount();
        $storedHash = password_hash(self::PASSWORD, \PASSWORD_BCRYPT, ['cost' => 4]);
        $record = DB::table('users')->where('id', $account['id']);
        $record->update(['password' => $storedHash]);

        $this->login();

        self::assertSame($storedHash, $record->value('password'));
    }

    public function testRejectsAccessAndRefreshTokensAfterUserIsDeleted(): void
    {
        $account = $this->registerAccount();
        $login = $this->login();
        $access = $login->json('access_token');
        self::assertIsString($access);

        DB::table('users')->where('id', $account['id'])->delete();

        $this->getJson(self::ME, ['Authorization' => 'Bearer '.$access])->assertUnauthorized();
        $this->postJson(self::LOGIN, ['email' => self::EMAIL, 'password' => self::PASSWORD], ['Origin' => self::ORIGIN])
            ->assertUnauthorized();
        $this->withUnencryptedCookie(self::COOKIE, $this->refreshCookie(response: $login)->getValue())
            ->postJson(self::REFRESH, [], ['Origin' => self::ORIGIN])
            ->assertUnauthorized()
            ->assertCookieExpired(self::COOKIE);
    }

    public function testRotatesRefreshCookieAndRejectsReplay(): void
    {
        $this->registerAccount();
        $original = $this->refreshCookie(response: $this->login())->getValue();

        $refreshed = $this->withUnencryptedCookie(self::COOKIE, $original)
            ->postJson(self::REFRESH, [], ['Origin' => self::ORIGIN])
            ->assertOk()
            ->assertJsonStructure(['access_token'])
            ->assertJsonMissingPath('refresh_token');
        $rotated = $this->refreshCookie(response: $refreshed)->getValue();
        self::assertNotSame($original, $rotated);

        $this->postJson(self::REFRESH, [], ['Origin' => self::ORIGIN])
            ->assertUnauthorized()
            ->assertCookieExpired(self::COOKIE);
        $this->withUnencryptedCookie(self::COOKIE, $rotated)
            ->postJson(self::REFRESH, [], ['Origin' => self::ORIGIN])
            ->assertUnauthorized();
    }

    public function testRequiresTrustedOriginAndRevokesRefreshCookieAtLogout(): void
    {
        $this->registerAccount();
        $original = $this->refreshCookie(response: $this->login())->getValue();
        $this->withUnencryptedCookie(self::COOKIE, $original);

        $this->postJson(self::REFRESH)->assertForbidden();
        $this->postJson(self::REFRESH, [], ['Origin' => 'https://other.test'])->assertForbidden();
        $this->postJson(self::LOGOUT, [], ['Origin' => 'https://other.test'])->assertForbidden();

        $this->postJson(self::LOGOUT, [], ['Origin' => self::ORIGIN])
            ->assertNoContent()
            ->assertCookieExpired(self::COOKIE);
        $this->postJson(self::REFRESH, [], ['Origin' => self::ORIGIN])->assertUnauthorized();
    }

    /**
     * @return array{id: string, email: string, first_name: null, last_name: null}
     */
    private function registerAccount(): array
    {
        $response = $this->postJson(self::REGISTER, ['email' => self::EMAIL, 'password' => self::PASSWORD])
            ->assertCreated();
        $id = $response->json('data.id');
        self::assertIsString($id);

        return ['id' => $id, 'email' => self::EMAIL, 'first_name' => null, 'last_name' => null];
    }

    private function login(): TestResponse
    {
        return $this->postJson(self::LOGIN, ['email' => ' ALICE@EXAMPLE.COM ', 'password' => self::PASSWORD], ['Origin' => self::ORIGIN])
            ->assertOk();
    }

    private function refreshCookie(TestResponse $response): Cookie
    {
        $cookie = $response->getCookie(self::COOKIE, false);
        self::assertInstanceOf(Cookie::class, $cookie);
        self::assertNotSame('', $cookie->getValue());

        return $cookie;
    }
}
