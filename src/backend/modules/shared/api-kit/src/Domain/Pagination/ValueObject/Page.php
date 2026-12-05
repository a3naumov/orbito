<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Domain\Pagination\ValueObject;

/**
 * @template T
 */
final readonly class Page
{
    /**
     * @param list<T> $items
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public array $items,
        public PageParameters $parameters,
        public int $total,
    ) {
        if ($total < 0) {
            throw new \InvalidArgumentException('The total number of items cannot be negative.');
        }
    }

    public function lastPage(): int
    {
        return 1 + intdiv(max(0, $this->total - 1), $this->parameters->perPage);
    }
}
