---
name: laravel-modules
description: Build and integrate modules as Laravel packages. Use for package discovery, service providers, container bindings, module routes, HTTP classes, Eloquent, migrations, or local package integration with Composer and Docker.
---

# Laravel modules

Follow the package development guide for the Laravel version installed in the application. [Laravel 13 package development](https://laravel.com/framework/docs/13.x/packages)

Apply the layer and subdomain layout from [modular-backend](../modular-backend/SKILL.md) when locating module classes.

## Package and service provider

- Keep `composer.json` at the package root and map the package's PSR-4 namespace to `src/`. Follow the application's PHP namespace conventions.
- Use the application's Composer vendor prefix. For scoped module directories, name packages `<vendor>/<scope>-<module>` using the scope and module directory names, such as `acme/core-project` and `acme/shared-api-kit`.
- Give each Laravel module one provider as its composition root. Place Core and Shared providers at `src/Infrastructure/Laravel/Provider/<ModuleName>ServiceProvider.php` and Integration providers at `src/Adapter/Laravel/Provider/<ModuleName>ServiceProvider.php`. Declare the provider in the package manifest under `extra.laravel.providers` for discovery. Register bindings and resources from all subdomains through that provider.
- The shared `ModuleServiceProvider` resolves the root from both standard provider locations at the same depth. Override `getModulePath()` for a provider outside these locations when its directory depth differs. When moving a provider, update Composer discovery metadata and path-based analysis configuration, and verify that Laravel still finds the module configuration, routes, and migrations.
- When the application provides a shared `ModuleServiceProvider`, require its Composer package from each module and extend that class. It loads defaults in `register()` and other resources in `boot()`. When overriding either method, call the corresponding parent method before module-specific logic.
- Put package defaults in `config/<key>.php` at the module root and list their relative paths in the provider's nullable `$configs` array. The default value `null` disables config loading. The provider merges each listed file under its filename without the extension. Use keys owned by the package. The host application's configuration overrides package defaults.
- If the shared provider exposes `$routes` or `$migrations`, override them for non-default paths or set either property to `null` to disable loading that resource.
- If the shared provider exposes `$exceptionMappers`, declare the mapper classes in that property. Put one `ExceptionMapper` implementation per source exception under `src/Infrastructure/<Subdomain>/Laravel/Exception/Mapper/` for the capability it serves. Declare the source type with `@implements ExceptionMapper<SourceException>`. Have `mapping()` return a closure that accepts the concrete source exception and returns the mapped exception. The shared provider resolves and registers the mappers with Laravel.
- Declare regular interface-to-implementation bindings in the provider's public `$bindings` array. With Module Kit, declare request- or job-scoped bindings in `$scopedBindings` and defaults registered through `bindIf()` in `$fallbackBindings`. Use `register()` for contextual bindings and other registration logic.
- For a module maintained in the same repository, reuse the application's Composer `path` repository when its glob covers the module. Declare the version in the module manifest when packages lack individual version tags or another version source. Add the dependency with `composer require` and keep unrelated package versions fixed.

## Routes and persistence

- Put API routes in `routes/api.php` at the package root. The shared provider loads the file when it exists. In applications without a shared provider, use `loadRoutesFrom()` in the provider's `boot()`. Group routes by shared prefix, name prefix, middleware, and controller when applicable. Follow the host application's prefix, route naming, versioning, and middleware conventions.
- Under `src/Presentation/<Subdomain>/Http/`, put controllers in `Controller/`, form requests in `Request/`, and resources in `Resource/`. Group version-specific classes under the matching version directory, such as `Http/V1/`. Controllers pass validated input to use-case handlers and use resources to shape responses.
- When the application provides an API error responder, catch exceptions in API controllers and return the responder's HTTP response. Keep the error payload and exception mappings in the shared API integration.
- Under `src/Infrastructure/<Subdomain>/Laravel/Persistence/Eloquent/`, put models in `Model/`, repository implementations in `Repository/`, and mappers in `Mapper/`. Repositories use the mapper's `fromDomain()` and `toDomain()` methods to convert between domain entities and Eloquent models.
- Declare `$fillable` on each Eloquent model and list the attributes intended for mass assignment. Assign application-generated identifiers explicitly.
- Put migrations in `database/migrations/` relative to the package root. The shared provider registers the directory when it exists so Artisan discovers the migrations. In applications without a shared provider, register the directory with `loadMigrationsFrom()` in the provider's `boot()`.

## Builds and verification

- When the application uses staged Docker builds, reuse its shared module rules. Make each symlinked path package's manifest available before `composer install` and copy its full source before generating the autoloader. Copy a mirrored package's full source before installation.
- With Compose Watch, reuse the shared rules to sync module sources and reinstall dependencies or rebuild when a module manifest changes.
- Check that Composer installs the package and Laravel discovers its provider. Check routes with `route:list` before and after `route:cache`. Exercise affected HTTP operations, validation, and error responses. For persistence changes, apply and roll back migrations on a disposable database that uses the application's database engine.
- If the project builds separate development and production images, verify both when changing package integration. Exercise source synchronization when changing watch rules.
