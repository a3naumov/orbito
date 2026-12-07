<?php

declare(strict_types=1);

return [
    'connections' => [
        'outbox' => [
            'driver' => 'outbox',
            'publish_to' => env('QUEUE_OUTBOX_CONNECTION'),
        ],
    ],
];
