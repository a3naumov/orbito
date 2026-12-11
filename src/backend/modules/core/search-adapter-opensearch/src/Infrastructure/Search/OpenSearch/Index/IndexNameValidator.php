<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\OpenSearch\Index;

use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;

final readonly class IndexNameValidator
{
    /**
     * @throws OperationFailed
     */
    public function validate(string $name, string $kind): void
    {
        // The SDK treats empty strings and "0" as omitted endpoint parameters.
        if (!$name || '' === trim($name) || '_all' === $name || false !== strpbrk($name, '*,?/:\\%<>') || str_starts_with($name, '-')) {
            throw new OperationFailed(message: 'Expected an exact OpenSearch '.$kind.' name, got '.var_export($name, true).'.');
        }
    }
}
