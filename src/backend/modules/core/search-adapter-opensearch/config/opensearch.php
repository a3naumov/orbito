<?php

declare(strict_types=1);

return [
    'url' => env('OPENSEARCH_URL', 'http://opensearch:9200'),
    'connect_timeout' => 2.0,
    'timeout' => 5.0,
];
