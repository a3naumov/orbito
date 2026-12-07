<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Infrastructure\Search\Adapter\Laravel\Exception\Mapper;

use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiHttpException;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;
use Orbito\Shared\Search\Domain\Search\Exception\SearchAuthenticationRequired;
use Symfony\Component\HttpFoundation\Response;

/**
 * @implements ExceptionMapper<SearchAuthenticationRequired>
 */
final readonly class SearchAuthenticationRequiredMapper implements ExceptionMapper
{
    public function mapping(): \Closure
    {
        return static fn (SearchAuthenticationRequired $exception): ApiHttpException => new ApiHttpException(
            statusCode: Response::HTTP_UNAUTHORIZED,
            errorCode: 'unauthenticated',
            message: 'Authentication is required.',
            previous: $exception,
        );
    }
}
