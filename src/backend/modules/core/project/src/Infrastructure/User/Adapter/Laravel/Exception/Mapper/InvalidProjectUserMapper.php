<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\User\Adapter\Laravel\Exception\Mapper;

use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectUser;
use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiValidationException;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;

/**
 * @implements ExceptionMapper<InvalidProjectUser>
 */
final readonly class InvalidProjectUserMapper implements ExceptionMapper
{
    public function mapping(): \Closure
    {
        return static fn (InvalidProjectUser $exception): ApiValidationException => ApiValidationException::withMessages(messages: [
            'user_id' => $exception->getMessage(),
        ]);
    }
}
