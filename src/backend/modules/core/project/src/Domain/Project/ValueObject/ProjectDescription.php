<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Domain\Project\ValueObject;

use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectDescription;

final readonly class ProjectDescription
{
    private const int MAX_LENGTH = 2000;

    private function __construct(
        private string $value,
    ) {
    }

    /**
     * @throws InvalidProjectDescription
     */
    public static function fromNullableString(?string $value): ?self
    {
        if (null === $value) {
            return null;
        }

        if (str_contains($value, "\0") || !mb_check_encoding($value, 'UTF-8')) {
            throw new InvalidProjectDescription('Project description must be valid UTF-8 and contain no null bytes.');
        }

        $value = mb_trim($value, encoding: 'UTF-8');

        if (mb_strlen($value, 'UTF-8') > self::MAX_LENGTH) {
            throw new InvalidProjectDescription('Project description must use '.self::MAX_LENGTH.' characters or fewer.');
        }

        return '' === $value ? null : new self(value: $value);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
