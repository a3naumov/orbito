<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\Adapter\Laravel\Exception\Mapper;

use Orbito\Core\User\Domain\User\Exception\DuplicateUserEmail;
use Orbito\Shared\ApiKit\Infrastructure\Adapter\Laravel\Exception\ApiHttpException;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Exception\Contract\ExceptionMapper;

/**
 * @implements ExceptionMapper<DuplicateUserEmail>
 */
final readonly class DuplicateUserEmailMapper implements ExceptionMapper
{
    public function mapping(): \Closure
    {
        return static fn (DuplicateUserEmail $exception): ApiHttpException => new ApiHttpException(
            statusCode: 409,
            errorCode: 'email_already_exists',
            message: $exception->getMessage(),
            previous: $exception,
        );
    }
}
