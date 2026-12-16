<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'doctrine_migrations' => [
        // Keep one migration history for all modules sharing the same database.
        'migrations_paths' => [
            'App\\Migrations' => '%kernel.project_dir%/src/Migrations',
        ],
    ],
]);
