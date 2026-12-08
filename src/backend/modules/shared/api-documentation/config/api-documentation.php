<?php

declare(strict_types=1);

use Dedoc\Scramble\OpenApiVersion;

return [
    'api_path' => 'api',
    'openapi_version' => OpenApiVersion::V3_2,

    'info' => [
        'version' => 'dev',
        'description' => 'Internal Orbito API for authentication, users, projects and tasks.',
    ],

    'ui' => [
        'title' => 'Orbito API',
    ],

    'dev_tools' => [
        'enabled' => false,
    ],
];
