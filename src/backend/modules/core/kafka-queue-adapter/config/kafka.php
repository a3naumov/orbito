<?php

declare(strict_types=1);

return [
    'driver' => 'kafka',
    'after_commit' => true,
    'brokers' => env('KAFKA_BROKERS', 'kafka:9092'),
    'consumer_group' => env('KAFKA_CONSUMER_GROUP', 'orbito-backend'),
    'topic_prefix' => env('KAFKA_TOPIC_PREFIX', 'orbito.queue.'),
    'queues' => ['default', 'search-index'],
];
