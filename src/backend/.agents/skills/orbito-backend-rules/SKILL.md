---
name: orbito-backend-rules
description: "Apply Orbito's backend conventions in src/backend. Use when writing, suggesting, or reviewing Symfony HTTP controllers, PHP enums, class constants, multiline conditions, methods and their PHPDoc, or working with Doctrine ORM, DBAL, persistence models, mapping attributes, indexes, schema changes, and migrations."
---

# Orbito Backend Rules

Read only the groups relevant to the task. Apply the same conventions when
suggesting code, editing files, or reviewing changes.

## Rule groups

### Formatting

Follow the [formatting rules](references/formatting.md) for PHP enum cases,
class constants, multiline conditions, and method PHPDoc.

### HTTP controllers

When writing, suggesting, or reviewing Symfony controllers, follow the
[HTTP controller rules](references/http-controllers.md).

### Doctrine

For any Doctrine work, read [Doctrine rules](references/doctrine.md) first.
This includes ORM and DBAL code, persistence models, schema diffs, and
migrations. Check both the mapping and the intended PostgreSQL schema.
