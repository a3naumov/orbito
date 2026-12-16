<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'doctrine' => [
        'dbal' => [
            'driver' => 'pdo_pgsql',
            'host' => '%env(POSTGRES_HOST)%',
            'port' => '%env(int:POSTGRES_PORT)%',
            'server_version' => '%env(POSTGRES_SERVER_VERSION)%',
            'dbname' => '%env(POSTGRES_DB)%',
            'user' => '%env(POSTGRES_USER)%',
            'password' => '%env(POSTGRES_PASSWORD)%',
        ],

        'orm' => [
            // Convert entity and property names to snake_case for database tables and columns.
            'naming_strategy' => 'doctrine.orm.naming_strategy.underscore',

            // Use the DBAL schema editor to build the expected database schema from ORM mappings.
            // Doctrine compares it with the actual schema to validate it and generate migrations.
            'use_schema_editor_api' => true,
        ],
    ],

    'when@test' => [
        'doctrine' => [
            'dbal' => [
                // Give each parallel test worker its own database.
                'dbname_suffix' => '_test%env(default::TEST_TOKEN)%',
            ],
        ],
    ],

    'when@prod' => [
        'doctrine' => [
            'orm' => [
                // Cache parsed DQL queries locally to avoid repeated compilation
                'query_cache_driver' => ['pool' => 'doctrine.system_cache_pool'],

                // Share query results across application instances via Redis when result caching is enabled.
                'result_cache_driver' => ['pool' => 'doctrine.result_cache_pool'],
            ],
        ],

        'cache' => [
            'pools' => [
                // Keep parsed queries local and share cached results via Redis.
                'doctrine.system_cache_pool' => ['adapter' => 'cache.system'],
                'doctrine.result_cache_pool' => null,
            ],
        ],
    ],
]);
