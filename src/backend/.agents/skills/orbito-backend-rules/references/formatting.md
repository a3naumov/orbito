# Formatting

## Enum cases and class constants

Use PascalCase for PHP enum cases, including abbreviations such as `Api`,
`Uuid`, and `Id`. Capitalize each word in names such as `InProgress`,
`DateTime`, and `OnHold`. Keep ordinary class constants in `UPPER_SNAKE_CASE`.

When renaming a case, update all references in code and tests. Preserve
backing values used by the API, as in `case InProgress = 'in_progress';`.

## Method PHPDoc

Always format method PHPDoc as a multiline block, even for a single tag.
Put `/**` and `*/` on separate lines and prefix each content line with ` *`.

```php
/**
 * @return list<string>
 */
```

This rule applies whenever a method has PHPDoc. It does not require adding
a docblock to every method.
