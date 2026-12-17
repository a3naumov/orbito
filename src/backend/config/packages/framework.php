<?php

declare(strict_types=1);

use App\Shared\ErrorHandling\Presentation\Error\Http\Api\Controller\ErrorController;
use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'framework' => [
        // Keep the signing secret stable across deployments.
        'secret' => '%env(APP_SECRET)%',

        // Return API errors in the RFC 9457 Problem Details format.
        'error_controller' => ErrorController::class,
    ],

    'when@test' => [
        'framework' => [
            // Enable the HTTP client used by WebTestCase.
            'test' => true,
        ],
    ],
]);
