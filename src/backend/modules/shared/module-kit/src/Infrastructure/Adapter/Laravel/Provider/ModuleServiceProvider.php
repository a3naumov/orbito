<?php

declare(strict_types=1);

namespace Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Support\ServiceProvider;
use LogicException;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Exception\Contract\ExceptionMapper;
use ReflectionClass;

abstract class ModuleServiceProvider extends ServiceProvider
{
    /**
     * @var string|array<array-key, string>|null
     */
    protected string|array|null $routes = 'routes/api.php';

    protected ?string $migrations = 'database/migrations';

    /**
     * @var list<class-string<ExceptionMapper<*>>>
     */
    protected array $exceptionMappers = [];

    public function boot(): void
    {
        $this->loadModuleResources();
    }

    protected function loadModuleResources(): void
    {
        $modulePath = $this->getModulePath();

        $this->loadModuleRoutes(modulePath: $modulePath);
        $this->loadModuleMigrations(modulePath: $modulePath);
        $this->loadModuleExceptionMappers();
    }

    protected function getModulePath(): string
    {
        $providerPath = new ReflectionClass($this)->getFileName();

        if ($providerPath === false) {
            throw new LogicException('Cannot determine the package root for '.static::class.'.');
        }

        // The provider lives under src/Infrastructure/Adapter/Laravel/Provider.
        return dirname($providerPath, 6);
    }

    protected function loadModuleRoutes(string $modulePath): void
    {
        foreach ((array) $this->routes as $route) {
            if (!is_string($route)) {
                throw new LogicException(static::class.'::$routes must contain only string paths.');
            }

            $routesPath = $modulePath.'/'.$route;

            if (is_file($routesPath)) {
                $this->loadRoutesFrom($routesPath);
            }
        }
    }

    protected function loadModuleMigrations(string $modulePath): void
    {
        if ($this->migrations === null) {
            return;
        }

        $migrationsPath = $modulePath.'/'.$this->migrations;

        if (is_dir($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }
    }

    protected function loadModuleExceptionMappers(): void
    {
        if ($this->exceptionMappers === []) {
            return;
        }

        $mapperClasses = $this->exceptionMappers;

        $this->callAfterResolving(
            ExceptionHandler::class,
            static function (Handler $handler, Container $app) use ($mapperClasses): void {
                foreach ($mapperClasses as $mapperClass) {
                    $mapper = $app->make($mapperClass);

                    if (!$mapper instanceof ExceptionMapper) {
                        throw new LogicException($mapperClass.' must implement '.ExceptionMapper::class.'.');
                    }

                    $handler->map($mapper->mapping());
                }
            },
        );
    }
}
