<?php

declare(strict_types=1);

namespace Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Support\ServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\ModuleConfigurationException;
use Symfony\Component\Console\Command\Command;

abstract class ModuleServiceProvider extends ServiceProvider
{
    /**
     * List concrete classes or map an abstract type to its singleton implementation.
     *
     * @var array<int|class-string, class-string>
     */
    public array $singletons = [];

    /**
     * @var list<string>|null
     */
    protected ?array $configs = null;

    /**
     * Use for services such as request state that need one instance per request or queue job.
     * Laravel clears scoped instances between requests or jobs.
     *
     * @var array<class-string, class-string>
     */
    protected array $scopedBindings = [];

    /**
     * Use for default implementations that an application or integration package can replace.
     * Laravel registers each fallback only if the abstract type is still unbound.
     *
     * @var array<class-string, class-string>
     */
    protected array $fallbackBindings = [];

    /**
     * @var array<string, list<class-string>>
     */
    protected array $tags = [];

    /**
     * Array entries are validated as paths before loading.
     *
     * @var string|array<array-key, mixed>|null
     */
    protected string|array|null $routes = 'routes/api.php';

    protected ?string $migrations = 'database/migrations';

    /**
     * Each class must resolve to an ExceptionMapper through the container.
     *
     * @var list<class-string>
     */
    protected array $exceptionMappers = [];

    /**
     * @var list<class-string<Command>>
     */
    protected array $consoleCommands = [];

    /**
     * @throws ModuleConfigurationException
     */
    public function register(): void
    {
        if (null !== $this->configs) {
            $this->loadModuleConfigs(modulePath: $this->getModulePath());
        }

        foreach ($this->scopedBindings as $abstract => $concrete) {
            $this->app->scoped($abstract, $concrete);
        }

        foreach ($this->fallbackBindings as $abstract => $concrete) {
            $this->app->bindIf($abstract, $concrete);
        }

        foreach ($this->tags as $tag => $abstracts) {
            $this->app->tag($abstracts, $tag);
        }
    }

    /**
     * @throws ModuleConfigurationException
     */
    public function boot(): void
    {
        $this->loadModuleResources();

        if ([] !== $this->consoleCommands && $this->app->runningInConsole()) {
            $this->commands($this->consoleCommands);
        }
    }

    /**
     * @throws ModuleConfigurationException
     */
    protected function loadModuleResources(): void
    {
        $modulePath = $this->getModulePath();

        $this->loadModuleRoutes(modulePath: $modulePath);
        $this->loadModuleMigrations(modulePath: $modulePath);
        $this->loadModuleExceptionMappers();
    }

    /**
     * @throws ModuleConfigurationException
     */
    protected function getModulePath(): string
    {
        $providerPath = new \ReflectionClass($this)->getFileName();

        if (false === $providerPath) {
            throw new ModuleConfigurationException(message: 'Cannot determine the package root for '.static::class.'.');
        }

        // The provider lives under src/Infrastructure/Adapter/Laravel/Provider.
        return dirname($providerPath, 6);
    }

    protected function loadModuleConfigs(string $modulePath): void
    {
        foreach ($this->configs ?? [] as $config) {
            $configPath = $modulePath.'/'.$config;

            if (is_file($configPath)) {
                $this->mergeConfigFrom($configPath, pathinfo($configPath, PATHINFO_FILENAME));
            }
        }
    }

    /**
     * @throws ModuleConfigurationException if a route path is not a string
     */
    protected function loadModuleRoutes(string $modulePath): void
    {
        foreach ((array) $this->routes as $route) {
            if (!is_string($route)) {
                throw new ModuleConfigurationException(message: static::class.'::$routes must contain only string paths.');
            }

            $routesPath = $modulePath.'/'.$route;

            if (is_file($routesPath)) {
                $this->loadRoutesFrom($routesPath);
            }
        }
    }

    protected function loadModuleMigrations(string $modulePath): void
    {
        if (null === $this->migrations) {
            return;
        }

        $migrationsPath = $modulePath.'/'.$this->migrations;

        if (is_dir($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }
    }

    /**
     * @throws ModuleConfigurationException
     */
    protected function loadModuleExceptionMappers(): void
    {
        if ([] === $this->exceptionMappers) {
            return;
        }

        $mapperClasses = $this->exceptionMappers;

        $this->callAfterResolving(
            ExceptionHandler::class,
            static function (Handler $handler, Container $app) use ($mapperClasses): void {
                foreach ($mapperClasses as $mapperClass) {
                    try {
                        $mapper = $app->make($mapperClass);

                        if ($mapper instanceof ExceptionMapper) {
                            $handler->map($mapper->mapping());

                            continue;
                        }
                    } catch (\Exception $exception) {
                        throw new ModuleConfigurationException(message: 'Could not register exception mapper '.$mapperClass.'.', previous: $exception);
                    }

                    throw new ModuleConfigurationException(message: $mapperClass.' must implement '.ExceptionMapper::class.'.');
                }
            },
        );
    }
}
