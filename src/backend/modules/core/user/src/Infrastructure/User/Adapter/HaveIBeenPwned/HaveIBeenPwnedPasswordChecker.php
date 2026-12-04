<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\User\Adapter\HaveIBeenPwned;

use Illuminate\Http\Client\Factory;
use Illuminate\Validation\NotPwnedVerifier;
use Orbito\Core\User\Application\User\Contract\CompromisedPasswordChecker;

final readonly class HaveIBeenPwnedPasswordChecker implements CompromisedPasswordChecker
{
    public function __construct(
        private Factory $http,
    ) {
    }

    public function isCompromised(#[\SensitiveParameter] string $password): bool
    {
        $verifier = new NotPwnedVerifier($this->http, timeout: 2);

        return !$verifier->verify(['value' => $password, 'threshold' => 0]);
    }
}
