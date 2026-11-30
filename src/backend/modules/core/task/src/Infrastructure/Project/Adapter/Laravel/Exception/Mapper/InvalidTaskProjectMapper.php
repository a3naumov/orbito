<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Infrastructure\Project\Adapter\Laravel\Exception\Mapper;

use Orbito\Core\Task\Domain\Task\Exception\InvalidTaskProject;
use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiValidationException;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;

/**
 * @implements ExceptionMapper<InvalidTaskProject>
 */
final readonly class InvalidTaskProjectMapper implements ExceptionMapper
{
    public function mapping(): \Closure
    {
        return static fn (InvalidTaskProject $exception): ApiValidationException => ApiValidationException::withMessages(messages: [
            'project_id' => $exception->getMessage(),
        ]);
    }
}
