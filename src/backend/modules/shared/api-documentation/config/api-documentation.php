<?php

declare(strict_types=1);

use Dedoc\Scramble\OpenApiVersion;

return [
    'api_path' => 'api',
    'openapi_version' => OpenApiVersion::V3_2,
    'renderer' => 'scalar',

    'renderers' => [
        'scalar' => [
            'cdn' => 'https://cdn.jsdelivr.net/npm/@scalar/api-reference@1.87.1',
            'proxyUrl' => '',
        ],
    ],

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
