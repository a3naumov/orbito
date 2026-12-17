<?php

declare(strict_types=1);

namespace App\Shared\ErrorHandling\Presentation\Error\Http\Api\Controller;

use App\Shared\ErrorHandling\Presentation\Error\Http\Api\Response\ProblemDetailsResponse;
use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final readonly class ErrorController
{
    public function __invoke(FlattenException $exception): ProblemDetailsResponse
    {
        /** @var array<string, string|list<string>> $headers */
        $headers = $exception->getHeaders();

        return new ProblemDetailsResponse(
            status: $exception->getStatusCode(),
            headers: $headers,
        );
    }
}
