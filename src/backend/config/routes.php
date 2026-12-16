<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\Routes;

return Routes::config([
    // Discover #[Route] attributes across modules without listing controller directories.
    'controllers' => [
        'resource' => 'routing.controllers',
    ],
]);
