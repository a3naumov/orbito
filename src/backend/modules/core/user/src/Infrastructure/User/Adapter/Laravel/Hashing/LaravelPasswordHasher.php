<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Hashing;

use Illuminate\Contracts\Hashing\Hasher;
use Orbito\Core\User\Application\User\Contract\PasswordHasher;
use Orbito\Core\User\Application\User\Exception\PasswordHashingFailed;

final readonly class LaravelPasswordHasher implements PasswordHasher
{
    public function __construct(
        private Hasher $hasher,
    ) {
    }

    public function hash(#[\SensitiveParameter] string $password): string
    {
        try {
            return $this->hasher->make($password);
        } catch (\Throwable $exception) { // @phpstan-ignore catch.neverThrown (Laravel's hashers can throw at runtime, including on hashing failure.)
            throw new PasswordHashingFailed(message: 'Could not hash the password.', previous: $exception);
        }
    }

    public function verify(#[\SensitiveParameter] string $password, #[\SensitiveParameter] string $hash): bool
    {
        try {
            return $this->hasher->check($password, $hash);
        } catch (\Throwable $exception) { // @phpstan-ignore catch.neverThrown (Laravel's hashers can reject hashes made with a different algorithm.)
            throw new PasswordHashingFailed(message: 'Could not verify the password.', previous: $exception);
        }
    }
}
