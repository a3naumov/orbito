<?php

declare(strict_types=1);

use Orbito\Core\User\Domain\User\Password\Rule\MinimumPasswordLength;

return [
    'password' => [
        'min_length' => MinimumPasswordLength::DEFAULT_LENGTH,
        'mixed_case' => false,
        'numbers' => false,
        'symbols' => false,
        'uncompromised' => true,
    ],
];
