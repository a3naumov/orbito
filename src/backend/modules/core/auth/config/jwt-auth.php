<?php

declare(strict_types=1);

use A3Naumov\JwtAuth\Laravel\Enum\RefreshTransport;

return [
    'refresh' => [
        'enabled' => true,

        'transport' => RefreshTransport::Cookie->value,

        'cookie' => [
            'path' => '/api/v1/auth',
            'secure' => env('JWT_AUTH_COOKIE_SECURE', true),
        ],
    ],

    'routes' => [
        'login' => [
            'enabled' => true,
            'path' => '/api/v1/auth/login',
            'name' => 'api.v1.auth.login',
        ],

        'refresh' => [
            'enabled' => true,
            'path' => '/api/v1/auth/refresh',
            'name' => 'api.v1.auth.refresh',
        ],

        'logout' => [
            'enabled' => true,
            'path' => '/api/v1/auth/logout',
            'name' => 'api.v1.auth.logout',
        ],
    ],
];
