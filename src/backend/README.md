# Orbito Backend

The backend API for Orbito.

Laravel 13.44.1

## Architecture

Orbito Backend is a modular monolith. A single Laravel application runs modules installed as Composer packages.

- `modules/core/` contains business modules that own domain rules and application use cases.
- `modules/shared/` contains reusable capabilities such as UUID generation, API error formatting, and Laravel module integration.
- `modules/integration/` contains ports and adapters that connect Core modules through their application interfaces.

Core modules depend on Shared packages through Composer. Each Integration package is named after its Core module and can consume ports from other Integration packages.

[Module catalog and conventions](MODULES.md)
