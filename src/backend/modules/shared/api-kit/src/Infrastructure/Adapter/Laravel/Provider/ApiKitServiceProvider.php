<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Infrastructure\Adapter\Laravel\Provider;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Orbito\Shared\ApiKit\Infrastructure\Error\Adapter\Laravel\Exception\ApiExceptionRenderer;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;

final class ApiKitServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        $this->callAfterResolving(ExceptionHandler::class, static function (Handler $handler): void {
            $handler->shouldRenderJsonWhen(
                static fn (Request $request): bool => $request->is('api', 'api/*') || $request->expectsJson(),
            );

            $renderer = new ApiExceptionRenderer();
            $handler->respondUsing($renderer->render(...));
        });
    }
}
