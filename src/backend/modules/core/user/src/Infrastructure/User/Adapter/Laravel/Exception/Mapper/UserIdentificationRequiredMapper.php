<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Exception\Mapper;

use Orbito\Core\User\Application\User\Exception\UserIdentificationRequired;
use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiHttpException;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;

/**
 * @implements ExceptionMapper<UserIdentificationRequired>
 */
final readonly class UserIdentificationRequiredMapper implements ExceptionMapper
{
    public function mapping(): \Closure
    {
        return static fn (UserIdentificationRequired $exception): ApiHttpException => new ApiHttpException(
            statusCode: 401,
            errorCode: 'unauthenticated',
            message: $exception->getMessage(),
            previous: $exception,
        );
    }
}
