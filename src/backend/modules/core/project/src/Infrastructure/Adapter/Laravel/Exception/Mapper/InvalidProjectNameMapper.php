<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\Adapter\Laravel\Exception\Mapper;

use Closure;
use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectName;
use Orbito\Shared\ApiKit\Infrastructure\Adapter\Laravel\Exception\ApiValidationException;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Exception\Contract\ExceptionMapper;

/**
 * @implements ExceptionMapper<InvalidProjectName>
 */
final readonly class InvalidProjectNameMapper implements ExceptionMapper
{
    public function mapping(): Closure
    {
        return static fn (InvalidProjectName $exception): ApiValidationException => ApiValidationException::withMessages(messages: [
            'name' => $exception->getMessage(),
        ]);
    }
}
