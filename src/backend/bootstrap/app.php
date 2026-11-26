<?php

use Illuminate\Foundation\Application;

if (!defined('ARTISAN_BINARY')) {
    define('ARTISAN_BINARY', 'bin/artisan');
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting()
    ->withMiddleware()
    ->withExceptions()
    ->create();
