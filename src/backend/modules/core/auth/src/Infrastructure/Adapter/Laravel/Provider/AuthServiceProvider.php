<?php

declare(strict_types=1);

namespace Orbito\Core\Auth\Infrastructure\Adapter\Laravel\Provider;

use A3Naumov\JwtAuth\Laravel\AuthenticatableProvider;
use A3Naumov\JwtAuth\Laravel\Http\Controller\LoginController;
use A3Naumov\JwtAuth\Laravel\Http\Controller\LogoutController;
use A3Naumov\JwtAuth\Laravel\Http\Controller\RefreshController;
use Composer\InstalledVersions;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Routing\Router;
use Orbito\Core\Auth\Application\Account\Contract\CurrentAccount;
use Orbito\Core\Auth\Infrastructure\Account\Adapter\JwtAuth\JwtAuthenticatableProvider;
use Orbito\Core\Auth\Infrastructure\Account\Adapter\JwtAuth\JwtCurrentAccount;
use Orbito\Core\Auth\Infrastructure\Adapter\Laravel\Middleware\AuthenticateApiRequests;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\ModuleConfigurationException;

final class AuthServiceProvider extends ModuleServiceProvider
{
    private const array PUBLIC_JWT_CONTROLLERS = [
        LoginController::class,
        RefreshController::class,
        LogoutController::class,
    ];

    public array $bindings = [
        Authenticate::class => AuthenticateApiRequests::class,
        AuthenticatableProvider::class => JwtAuthenticatableProvider::class,
        CurrentAccount::class => JwtCurrentAccount::class,
    ];

    protected string|array|null $routes = null;

    protected ?string $migrations = null;

    /**
     * @throws ModuleConfigurationException
     */
    public function register(): void
    {
        parent::register();
        $this->loadAuthConfiguration();
    }

    /**
     * @throws ModuleConfigurationException
     */
    public function boot(): void
    {
        parent::boot();
        $this->loadRefreshSessionMigrations();

        if (!$this->app->routesAreCached()) {
            $this->app->booted(function (): void {
                $this->protectApiRoutes(router: $this->app->make(Router::class));
            });
        }
    }

    /**
     * @throws ModuleConfigurationException
     */
    private function loadAuthConfiguration(): void
    {
        if ($this->app->configurationIsCached()) {
            return;
        }

        $config = $this->app->make(Repository::class);
        $directory = $this->getModulePath().'/config';

        foreach (['auth', 'jwt-auth'] as $key) {
            $config->set($key, array_replace_recursive(
                $config->get($key, []),
                require $directory.'/'.$key.'.php',
            ));
        }
    }

    /**
     * @throws ModuleConfigurationException
     */
    private function loadRefreshSessionMigrations(): void
    {
        $packagePath = InstalledVersions::getInstallPath('a3naumov/laravel-jwt');

        if (null === $packagePath || !is_dir($packagePath.'/database/migrations')) {
            throw new ModuleConfigurationException(message: 'Cannot find the JWT refresh session migrations.');
        }

        $this->loadMigrationsFrom($packagePath.'/database/migrations');
    }

    private function protectApiRoutes(Router $router): void
    {
        foreach ($router->getRoutes() as $route) {
            $uri = $route->uri();

            if ('api' !== $uri && !str_starts_with($uri, 'api/')) {
                continue;
            }

            $route->middleware('auth:jwt');

            if (in_array($route->getControllerClass(), self::PUBLIC_JWT_CONTROLLERS, true)) {
                $route->withoutMiddleware('auth:jwt');
            }
        }
    }
}
