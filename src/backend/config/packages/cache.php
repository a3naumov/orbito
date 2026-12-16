<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'cache' => [
        // Isolate cache keys when applications or environments share Redis.
        'prefix_seed' => 'orbito/%kernel.environment%',

        'app' => 'cache.adapter.redis',
        'default_redis_provider' => '%env(REDIS_URL)%',
    ],
]);
