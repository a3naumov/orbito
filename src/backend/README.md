# Orbito Backend

The backend API for Orbito.

Laravel 13.44.1

## Architecture

Orbito Backend is a modular monolith. A single Laravel application runs modules installed as Composer packages.

- `modules/core/` contains business modules that own domain rules and application use cases.
- `modules/shared/` contains reusable capabilities such as UUID generation, API error formatting, and Laravel module integration.

Core modules can depend on shared packages through Composer.

[Module catalog and conventions](MODULES.md)
