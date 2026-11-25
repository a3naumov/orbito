<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;

if (!defined('ARTISAN_BINARY')) {
    define('ARTISAN_BINARY', 'bin/artisan');
}

return Application::configure(basePath: dirname(__DIR__))
    ->withMiddleware()
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson(),
        );
    })->create();
