<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'router' => [
        // Use the public base URL when generating links outside an HTTP request.
        'default_uri' => '%env(DEFAULT_URI)%',
    ],
]);
