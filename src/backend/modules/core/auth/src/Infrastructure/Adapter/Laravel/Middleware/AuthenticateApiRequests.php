<?php

declare(strict_types=1);

namespace Orbito\Core\Auth\Infrastructure\Adapter\Laravel\Middleware;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;

final class AuthenticateApiRequests extends Authenticate
{
    protected function redirectTo(Request $request): ?string
    {
        return $request->is('api', 'api/*') ? null : parent::redirectTo($request);
    }
}
