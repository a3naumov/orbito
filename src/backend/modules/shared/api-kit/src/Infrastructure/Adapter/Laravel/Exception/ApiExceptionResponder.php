<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Infrastructure\Adapter\Laravel\Exception;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final readonly class ApiExceptionResponder
{
    public function __construct(
        private ExceptionHandler $handler,
        private ApiExceptionRenderer $renderer,
    ) {
    }

    public function respond(Request $request, Throwable $exception): Response
    {
        try {
            $this->handler->report($exception);

            return $this->handler->render($request, $exception);
        } catch (Throwable) {
            return $this->renderer->serverError();
        }
    }
}
