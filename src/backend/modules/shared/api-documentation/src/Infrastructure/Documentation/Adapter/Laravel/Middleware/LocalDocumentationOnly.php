<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiDocumentation\Infrastructure\Documentation\Adapter\Laravel\Middleware;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class LocalDocumentationOnly
{
    public function __construct(
        private Application $app,
    ) {
    }

    /**
     * @param \Closure(Request): Response $next
     *
     * @throws \InvalidArgumentException
     */
    public function handle(Request $request, \Closure $next): Response
    {
        if (!$this->app->environment('local')) {
            return new Response(status: Response::HTTP_NOT_FOUND);
        }

        return $next($request);
    }
}
