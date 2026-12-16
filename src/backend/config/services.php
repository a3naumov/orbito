<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'services' => [
        'App\\' => [
            'resource' => '../src/',

            // Keep domain objects out of automatic service discovery across all modules.
            'exclude' => '../src/*/*/Domain/',
        ],
    ],
]);
