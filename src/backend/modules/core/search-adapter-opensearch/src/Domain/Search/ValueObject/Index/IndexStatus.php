<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index;

enum IndexStatus: string
{
    case NotCreated = 'not_created';
    case Ready = 'ready';

    public function label(): string
    {
        return match ($this) {
            self::NotCreated => 'Not created',
            self::Ready => 'Ready',
        };
    }
}
