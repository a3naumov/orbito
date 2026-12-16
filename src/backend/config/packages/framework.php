<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'framework' => [
        // Keep the signing secret stable across deployments.
        'secret' => '%env(APP_SECRET)%',
    ],

    'when@test' => [
        'framework' => [
            // Enable the HTTP client used by WebTestCase.
            'test' => true,
        ],
    ],
]);
