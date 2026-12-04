<?php

declare(strict_types=1);

namespace Orbito\Core\User\Domain\User\Exception;

final class InvalidPassword extends \InvalidArgumentException
{
    /**
     * @param non-empty-list<string> $violations
     */
    public function __construct(
        public readonly array $violations,
    ) {
        parent::__construct($violations[0]);
    }
}
