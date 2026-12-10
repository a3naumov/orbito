# Module Kit

## Purpose

`orbito/shared-module-kit` provides a base service provider for Laravel modules. It merges configuration and registers bindings during `register()` and loads routes, migrations, and exception mappers during `boot()`.

## Capabilities

- Merge the PHP files listed in `$configs` under their filenames without the extension. The default value `null` disables config loading.
- Register class-to-class mappings from `$scopedBindings` with Laravel's `scoped()` and those from `$fallbackBindings` with `bindIf()`. Both maps default to empty.
- Register container tags from `$tags`, a map of tag names to lists of service classes. The map is empty by default.
- Load `routes/api.php` by default. Set `$routes` to one file, an array of files loaded in order, or `null` to disable route loading.
- Register `database/migrations/` by default. Set `$migrations` to a different directory or `null` to disable migration registration.
- Register exception mappers listed in `$exceptionMappers`. The list is empty by default.

## Setup

1. Add `"orbito/shared-module-kit": "^0.1.0"` to the module's Composer `require` section. Install or update the module through the host application's Composer project.
2. Create the module's provider at `src/Infrastructure/Adapter/Laravel/Provider/<ModuleName>ServiceProvider.php` and extend `ModuleServiceProvider`.
3. Add the concrete provider's class to `extra.laravel.providers` in the module's `composer.json`.

## Usage

This provider merges two config files, loads API and web routes, disables migration registration, and registers a mapper for an invalid name.

```php
<?php

declare(strict_types=1);

namespace Example\Module\Infrastructure\Adapter\Laravel\Provider;

use Example\Module\Infrastructure\Name\Adapter\Laravel\Exception\Mapper\InvalidNameMapper;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;

final class ExampleServiceProvider extends ModuleServiceProvider
{
    /**
     * @var list<string>|null
     */
    protected ?array $configs = [
        'config/example.php',
        'config/example-feature.php',
    ];

    /**
     * @var string|array<array-key, string>|null
     */
    protected string|array|null $routes = [
        'routes/api.php',
        'routes/web.php',
    ];

    protected ?string $migrations = null;

    /**
     * @var list<class-string<ExceptionMapper<*>>>
     */
    protected array $exceptionMappers = [
        InvalidNameMapper::class,
    ];
}
```

Configuration, route, and migration paths are relative to the module root. The provider skips paths that are absent. For example, `config/example.php` supplies the defaults for `config('example')`. Laravel merges the host application's configuration over the package defaults.

Create one `ExceptionMapper` implementation per source exception under `src/Infrastructure/<Subdomain>/Adapter/Laravel/Exception/Mapper/`. Declare the source type with `@implements ExceptionMapper<InvalidName>`. Have `mapping()` return a closure that accepts the concrete source exception and returns the mapped `Throwable`. The provider resolves the mapper through Laravel's container, and Laravel uses the closure's parameter type to select the mapping.

Use the module's `$bindings` property for regular interface bindings. For singletons, list concrete classes in `$singletons` or map an interface to its implementation in the same property. Use `$scopedBindings` for services shared within a request or job and `$fallbackBindings` for defaults that apply when an interface has no binding. When overriding `register()` or `boot()`, call the corresponding parent method before module-specific logic.

Override `loadModuleConfigs()`, `loadModuleRoutes()`, `loadModuleMigrations()`, or `loadModuleExceptionMappers()` for custom registration logic. Override `loadModuleResources()` to customize resource loading during `boot()`.
