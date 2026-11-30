<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\Adapter\Laravel\Exception\Mapper;

use Orbito\Core\User\Application\User\Exception\InvalidUserIdentifier;
use Orbito\Shared\ApiKit\Infrastructure\Adapter\Laravel\Exception\ApiValidationException;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Exception\Contract\ExceptionMapper;

/**
 * @implements ExceptionMapper<InvalidUserIdentifier>
 */
final readonly class InvalidUserIdentifierMapper implements ExceptionMapper
{
    public function mapping(): \Closure
    {
        return static fn (InvalidUserIdentifier $exception): ApiValidationException => ApiValidationException::withMessages(messages: [
            'user_id' => $exception->getMessage(),
        ]);
    }
}
