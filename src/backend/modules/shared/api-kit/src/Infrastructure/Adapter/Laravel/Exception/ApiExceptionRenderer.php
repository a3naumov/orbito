<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Infrastructure\Adapter\Laravel\Exception;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final readonly class ApiExceptionRenderer
{
    /**
     * @throws ApiResponseEncodingFailed
     */
    public function render(Response $response, Throwable $exception, Request $request): Response
    {
        if (!$request->is('api', 'api/*') || (!$response->isClientError() && !$response->isServerError())) {
            return $response;
        }

        $status = $response->getStatusCode();
        $headers = $response->headers->all();

        unset($headers['content-type'], $headers['content-length'], $headers['content-encoding'], $headers['etag']);

        if ($response->isServerError()) {
            return $this->serverError(status: $status, headers: $headers);
        }

        $error = match (true) {
            $exception instanceof ValidationException => [
                'code' => 'validation_failed',
                'message' => $exception->getMessage(),
                'details' => (object) $exception->errors(),
            ],
            $exception instanceof ApiHttpException => [
                'code' => $exception->errorCode,
                'message' => $exception->getMessage(),
            ],
            default => [
                'code' => match ($status) {
                    400 => 'bad_request',
                    401 => 'unauthenticated',
                    403 => 'forbidden',
                    404 => 'not_found',
                    405 => 'method_not_allowed',
                    429 => 'too_many_requests',
                    default => 'http_error',
                },
                'message' => Response::$statusTexts[$status] ?? 'Request failed.',
            ],
        };

        try {
            return new JsonResponse(['error' => $error], $status, $headers);
        } catch (InvalidArgumentException $exception) {
            throw new ApiResponseEncodingFailed(message: 'Could not encode the API error response.', previous: $exception);
        }
    }

    /**
     * @param array<string, list<string|null>> $headers
     */
    public function serverError(int $status = Response::HTTP_INTERNAL_SERVER_ERROR, array $headers = []): JsonResponse
    {
        return JsonResponse::fromJsonString(
            '{"error":{"code":"internal_error","message":"Server Error"}}',
            $status,
            $headers,
        );
    }
}
