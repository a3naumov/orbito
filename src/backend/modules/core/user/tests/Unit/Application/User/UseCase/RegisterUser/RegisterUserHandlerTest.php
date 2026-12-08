<?php

declare(strict_types=1);

namespace Orbito\Core\User\Tests\Unit\Application\User\UseCase\RegisterUser;

use Orbito\Core\User\Application\User\Contract\CompromisedPasswordChecker;
use Orbito\Core\User\Application\User\Contract\PasswordHasher;
use Orbito\Core\User\Application\User\Data\Mapper\UserDataMapper;
use Orbito\Core\User\Application\User\Password\Rule\NotCompromisedPassword;
use Orbito\Core\User\Application\User\UseCase\RegisterUser\RegisterUserCommand;
use Orbito\Core\User\Application\User\UseCase\RegisterUser\RegisterUserHandler;
use Orbito\Core\User\Domain\User\Exception\InvalidPassword;
use Orbito\Core\User\Domain\User\Password\PasswordPolicy;
use Orbito\Core\User\Domain\User\Password\Rule\MinimumPasswordLength;
use Orbito\Core\User\Domain\User\Password\Rule\RequiredPassword;
use Orbito\Core\User\Domain\User\Repository\UserRepository;
use Orbito\Shared\Identity\Application\Identifier\Contract\UuidGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RegisterUserHandlerTest extends TestCase
{
    #[DataProvider('invalidPasswords')]
    public function testRejectsInvalidPasswordsBeforeHashingOrSaving(string $password, string $message, bool $checkBreach): void
    {
        $users = $this->createMock(UserRepository::class);
        $users->expects(self::never())->method('add');

        $ids = $this->createMock(UuidGenerator::class);
        $ids->expects(self::never())->method('generate');

        $hasher = $this->createMock(PasswordHasher::class);
        $hasher->expects(self::never())->method('hash');

        $checker = $this->createMock(CompromisedPasswordChecker::class);
        $checker->expects($checkBreach ? self::once() : self::never())
            ->method('isCompromised')
            ->with($password)
            ->willReturn(true);

        $policy = new PasswordPolicy(groups: [
            [new RequiredPassword()],
            [new MinimumPasswordLength()],
            [new NotCompromisedPassword(checker: $checker)],
        ]);
        $handler = new RegisterUserHandler(
            users: $users,
            uuidGenerator: $ids,
            passwords: $hasher,
            passwordPolicy: $policy,
            mapper: new UserDataMapper(),
        );

        $this->expectException(InvalidPassword::class);
        $this->expectExceptionMessage($message);

        $handler->handle(command: new RegisterUserCommand(email: 'alice@example.com', password: $password));
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function invalidPasswords(): array
    {
        return [
            'blank' => [str_repeat(' ', 8), 'The password field is required.', false],
            'too short' => ['1234567', 'The password field must be at least 8 characters.', false],
            'compromised' => ['123456789', 'The given password has appeared in a data leak.', true],
        ];
    }
}
