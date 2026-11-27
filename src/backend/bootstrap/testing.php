<?php

declare(strict_types=1);

use Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

// Load test settings before Laravel boots so they override the container's application environment.
Dotenv::createMutable(dirname(__DIR__), '.env.testing')->load();

foreach (['DB_HOST', 'DB_PORT', 'DB_USERNAME', 'DB_PASSWORD'] as $name) {
    $value = getenv('TEST_'.$name);

    if ($value !== false) {
        $_SERVER[$name] = $_ENV[$name] = $value;
    }
}
