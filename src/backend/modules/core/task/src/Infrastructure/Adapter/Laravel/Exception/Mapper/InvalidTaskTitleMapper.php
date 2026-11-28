<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Infrastructure\Adapter\Laravel\Exception\Mapper;

use Orbito\Core\Task\Domain\Task\Exception\InvalidTaskTitle;
use Orbito\Shared\ApiKit\Infrastructure\Adapter\Laravel\Exception\ApiValidationException;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Exception\Contract\ExceptionMapper;

/**
 * @implements ExceptionMapper<InvalidTaskTitle>
 */
final readonly class InvalidTaskTitleMapper implements ExceptionMapper
{
    public function mapping(): \Closure
    {
        return static fn (InvalidTaskTitle $exception): ApiValidationException => ApiValidationException::withMessages(messages: [
            'title' => $exception->getMessage(),
        ]);
    }
}
