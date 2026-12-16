<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'monolog' => [
        // Route deprecations separately in production.
        'channels' => ['deprecation'],
    ],

    'when@dev' => [
        'monolog' => [
            'handlers' => [
                // Keep a local log in var/log/dev.log for debugging.
                'main' => [
                    'type' => 'stream',
                    'channels' => '!event',
                ],

                // Reduce noise in Symfony CLI output.
                'console' => [
                    'type' => 'console',
                    'process_psr_3_messages' => ['enabled' => false],
                    'channels' => ['!event', '!doctrine', '!console'],
                ],

                // Mirror the file log to the container's stderr.
                'stderr' => [
                    'type' => 'stream',
                    'path' => 'php://stderr',
                    'channels' => '!event',
                ],
            ],
        ],
    ],


    'when@test' => [
        'monolog' => [
            'handlers' => [
                // Flush buffered logs on errors, except for HTTP 404 and 405.
                'main' => [
                    'type' => 'fingers_crossed',
                    'action_level' => 'error',
                    'handler' => 'nested',
                    'excluded_http_codes' => [404, 405],
                    'channels' => '!event',
                ],

                'nested' => [
                    'type' => 'stream',
                ],
            ],
        ],
    ],

    'when@prod' => [
        'monolog' => [
            'handlers' => [
                'main' => [
                    'type' => 'fingers_crossed',
                    'action_level' => 'error',
                    'handler' => 'nested',
                    'excluded_http_codes' => [404, 405],
                    'channels' => '!deprecation',

                    // Keep only the latest 50 records while waiting for an error.
                    'buffer_size' => 50,
                ],

                // Send structured logs to the container's stderr.
                'nested' => [
                    'type' => 'stream',
                    'path' => 'php://stderr',
                    'formatter' => 'monolog.formatter.json',
                ],

                'console' => [
                    'type' => 'console',
                    'process_psr_3_messages' => ['enabled' => false],
                    'channels' => ['!event', '!doctrine'],
                ],

                // Log deprecations immediately, even when no error occurs.
                'deprecation' => [
                    'type' => 'stream',
                    'channels' => 'deprecation',
                    'path' => 'php://stderr',
                    'formatter' => 'monolog.formatter.json',
                ],
            ],
        ],
    ],
]);
