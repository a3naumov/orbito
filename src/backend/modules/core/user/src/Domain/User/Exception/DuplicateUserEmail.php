<?php

declare(strict_types=1);

namespace Orbito\Core\User\Domain\User\Exception;

final class DuplicateUserEmail extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('A user with this email already exists.');
    }
}
