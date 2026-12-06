<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\User\Adapter\Laravel\Exception\Mapper;

use Orbito\Core\Project\Application\User\Exception\ProjectAuthenticationRequired;
use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiHttpException;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;

/**
 * @implements ExceptionMapper<ProjectAuthenticationRequired>
 */
final readonly class ProjectAuthenticationRequiredMapper implements ExceptionMapper
{
    public function mapping(): \Closure
    {
        return static fn (ProjectAuthenticationRequired $exception): ApiHttpException => new ApiHttpException(
            statusCode: 401,
            errorCode: 'unauthenticated',
            message: $exception->getMessage(),
            previous: $exception,
        );
    }
}
