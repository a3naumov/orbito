<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Infrastructure\Search\Adapter\Laravel\Exception\Mapper;

use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiHttpException;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Symfony\Component\HttpFoundation\Response;

/**
 * @implements ExceptionMapper<SearchFailed>
 */
final readonly class SearchFailedMapper implements ExceptionMapper
{
    public function mapping(): \Closure
    {
        return static fn (SearchFailed $exception): ApiHttpException => new ApiHttpException(
            statusCode: Response::HTTP_SERVICE_UNAVAILABLE,
            errorCode: 'internal_error',
            message: 'Search is unavailable.',
            previous: $exception,
        );
    }
}
