<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Exception\Mapper;

use Orbito\Core\User\Domain\User\Exception\InvalidUserEmail;
use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiValidationException;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;

/**
 * @implements ExceptionMapper<InvalidUserEmail>
 */
final readonly class InvalidUserEmailMapper implements ExceptionMapper
{
    public function mapping(): \Closure
    {
        return static fn (InvalidUserEmail $exception): ApiValidationException => ApiValidationException::withMessages(messages: [
            'email' => $exception->getMessage(),
        ]);
    }
}
