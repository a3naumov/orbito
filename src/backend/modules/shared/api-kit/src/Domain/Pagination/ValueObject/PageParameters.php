<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Domain\Pagination\ValueObject;

final readonly class PageParameters
{
    public const int DEFAULT_PAGE = 1;
    public const int DEFAULT_PER_PAGE = 20;
    public const int MAX_PER_PAGE = 100;

    /**
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public int $page = self::DEFAULT_PAGE,
        public int $perPage = self::DEFAULT_PER_PAGE,
    ) {
        if ($page < 1 || $page > self::maximumPage() || $perPage < 1 || $perPage > self::MAX_PER_PAGE) {
            throw new \InvalidArgumentException('Invalid pagination parameters.');
        }
    }

    public static function maximumPage(): int
    {
        return min(2_147_483_647, intdiv(\PHP_INT_MAX, self::MAX_PER_PAGE));
    }
}
