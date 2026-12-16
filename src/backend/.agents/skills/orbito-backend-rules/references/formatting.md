# Formatting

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
