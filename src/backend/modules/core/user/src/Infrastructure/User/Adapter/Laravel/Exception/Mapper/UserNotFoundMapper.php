<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Exception\Mapper;

use Orbito\Core\User\Domain\User\Exception\UserNotFound;
use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiHttpException;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;

/**
 * @implements ExceptionMapper<UserNotFound>
 */
final readonly class UserNotFoundMapper implements ExceptionMapper
{
    public function mapping(): \Closure
    {
        return static fn (UserNotFound $exception): ApiHttpException => new ApiHttpException(
            statusCode: 404,
            errorCode: 'user_not_found',
            message: $exception->getMessage(),
            previous: $exception,
        );
    }
}
