<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Infrastructure\Task\Adapter\Laravel\Exception\Mapper;

use Orbito\Core\Task\Domain\Task\Exception\TaskNotFound;
use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiHttpException;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;

/**
 * @implements ExceptionMapper<TaskNotFound>
 */
final readonly class TaskNotFoundMapper implements ExceptionMapper
{
    public function mapping(): \Closure
    {
        return static fn (TaskNotFound $exception): ApiHttpException => new ApiHttpException(
            statusCode: 404,
            errorCode: 'task_not_found',
            message: $exception->getMessage(),
            previous: $exception,
        );
    }
}
