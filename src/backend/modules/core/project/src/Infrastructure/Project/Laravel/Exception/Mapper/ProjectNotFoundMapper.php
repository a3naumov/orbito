<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\Project\Laravel\Exception\Mapper;

use Orbito\Core\Project\Domain\Project\Exception\ProjectNotFound;
use Orbito\Shared\ApiKit\Infrastructure\Error\Laravel\Exception\ApiHttpException;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Laravel\Exception\Contract\ExceptionMapper;

/**
 * @implements ExceptionMapper<ProjectNotFound>
 */
final readonly class ProjectNotFoundMapper implements ExceptionMapper
{
    public function mapping(): \Closure
    {
        return static fn (ProjectNotFound $exception): ApiHttpException => new ApiHttpException(
            statusCode: 404,
            errorCode: 'project_not_found',
            message: $exception->getMessage(),
            previous: $exception,
        );
    }
}
