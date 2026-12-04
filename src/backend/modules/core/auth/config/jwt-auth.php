<?php

declare(strict_types=1);

use A3Naumov\JwtAuth\Laravel\Enum\RefreshTransport;

return [
    'refresh' => [
        'enabled' => true,

        'transport' => RefreshTransport::Cookie->value,

        'cookie' => [
            'path' => '/api/auth',
            'secure' => env('JWT_AUTH_COOKIE_SECURE', true),
        ],
    ],

    'routes' => [
        'login' => [
            'enabled' => true,
            'path' => '/api/auth/login',
            'name' => 'api.auth.login',
        ],

        'refresh' => [
            'enabled' => true,
            'path' => '/api/auth/refresh',
            'name' => 'api.auth.refresh',
        ],

        'logout' => [
            'enabled' => true,
            'path' => '/api/auth/logout',
            'name' => 'api.auth.logout',
        ],
    ],
];
