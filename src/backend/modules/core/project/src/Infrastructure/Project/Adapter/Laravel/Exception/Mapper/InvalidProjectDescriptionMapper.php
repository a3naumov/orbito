<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Exception\Mapper;

use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectDescription;
use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiValidationException;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;

/**
 * @implements ExceptionMapper<InvalidProjectDescription>
 */
final readonly class InvalidProjectDescriptionMapper implements ExceptionMapper
{
    public function mapping(): \Closure
    {
        return static fn (InvalidProjectDescription $exception): ApiValidationException => ApiValidationException::withMessages(messages: [
            'description' => $exception->getMessage(),
        ]);
    }
}
